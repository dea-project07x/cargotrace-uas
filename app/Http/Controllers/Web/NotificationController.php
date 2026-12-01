<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** In-app notifications (delay alerts, exceptions). A user can only ever see and touch their own. */
class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $notifications = $user->notifications()->paginate(15);

        // Only offer "Open shipment" for shipments that still exist and that this user may view.
        $ids = $notifications->getCollection()
            ->map(fn ($n) => $n->data['shipment_id'] ?? null)
            ->filter()->unique()->values();

        return view('notifications.index', [
            'notifications' => $notifications,
            'openable' => Shipment::query()->visibleTo($user)->whereIn('id', $ids)->pluck('id')->all(),
            'unread' => $user->unreadNotifications()->count(),
        ]);
    }

    /** Marks one notification as read, then opens its shipment (unless "stay" is set). */
    public function read(Request $request, string $notification): RedirectResponse
    {
        $user = $request->user();
        $item = $user->notifications()->whereKey($notification)->firstOrFail();
        $item->markAsRead();

        $shipmentId = $item->data['shipment_id'] ?? null;

        if (! $request->boolean('stay') && $shipmentId
            && Shipment::query()->visibleTo($user)->whereKey($shipmentId)->exists()) {
            return redirect()->route('shipments.show', $shipmentId);
        }

        return back();
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('status', 'All notifications were marked as read.');
    }
}
