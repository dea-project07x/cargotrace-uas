<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LocationController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('manage-reference-data');

        $search = trim((string) $request->query('search', ''));

        $locations = Location::query()
            ->when($search !== '', function ($q) use ($search) {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $q->where(fn ($sub) => $sub
                    ->where('name', 'like', $like)
                    ->orWhere('code', 'like', $like)
                    ->orWhere('city', 'like', $like)
                    ->orWhere('country_code', 'like', $like));
            })
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.locations.index', [
            'locations' => $locations,
            'search' => $search,
        ]);
    }

    public function store(Request $request, AuditService $audit): RedirectResponse
    {
        Gate::authorize('manage-reference-data');

        $data = $this->validated($request);
        $location = Location::create($data);

        $audit->log($request->user(), 'location.created', $location, null, [
            'name' => $location->name,
            'code' => $location->code,
            'city' => $location->city,
            'country_code' => $location->country_code,
        ]);

        return redirect()
            ->route('admin.locations.index')
            ->with('status', "Location {$location->name} ({$location->code}) was created.");
    }

    public function edit(Location $location): View
    {
        Gate::authorize('manage-reference-data');

        return view('admin.locations.edit', ['location' => $location]);
    }

    public function update(Request $request, Location $location, AuditService $audit): RedirectResponse
    {
        Gate::authorize('manage-reference-data');

        $data = $this->validated($request, $location);
        $old = $location->only(['name', 'code', 'city', 'country_code', 'latitude', 'longitude']);

        $location->update($data);

        $audit->log(
            $request->user(),
            'location.updated',
            $location,
            $old,
            $location->only(['name', 'code', 'city', 'country_code', 'latitude', 'longitude'])
        );

        return redirect()
            ->route('admin.locations.index')
            ->with('status', "Location {$location->name} ({$location->code}) was updated.");
    }

    public function destroy(Request $request, Location $location, AuditService $audit): RedirectResponse
    {
        Gate::authorize('manage-reference-data');

        $usedInShipments = Shipment::query()
            ->where('origin_id', $location->id)
            ->orWhere('destination_id', $location->id)
            ->exists();
        $usedInTracking = TrackingEvent::query()->where('location_id', $location->id)->exists();

        if ($usedInShipments || $usedInTracking) {
            return back()->withErrors([
                'location' => "Cannot delete {$location->name} ({$location->code}) because it is referenced by shipments or tracking events.",
            ]);
        }

        $label = "{$location->name} ({$location->code})";
        $audit->log($request->user(), 'location.deleted', $location, ['name' => $location->name, 'code' => $location->code]);
        $location->delete();

        return redirect()
            ->route('admin.locations.index')
            ->with('status', "Location {$label} was deleted.");
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Location $location = null): array
    {
        $request->merge([
            'code' => strtoupper(trim((string) $request->input('code'))),
            'country_code' => strtoupper(trim((string) $request->input('country_code'))),
        ]);

        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:10', Rule::unique('locations', 'code')->ignore($location)],
            'city' => ['required', 'string', 'max:255'],
            'country_code' => ['required', 'string', 'size:2'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);
    }
}
