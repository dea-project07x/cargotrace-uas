<?php

namespace App\Http\Controllers\Web;

use App\Enums\ExceptionStatus;
use App\Enums\ExceptionType;
use App\Enums\Severity;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateExceptionRequest;
use App\Models\ShipmentException;
use App\Services\ExceptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ExceptionController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(ExceptionStatus::class)],
            'severity' => ['nullable', Rule::enum(Severity::class)],
            'type' => ['nullable', Rule::enum(ExceptionType::class)],
        ]);

        $visibleScope = fn ($query) => $query->whereHas('shipment', fn ($q) => $q->visibleTo($user));

        $summary = [
            'open' => ShipmentException::query()->tap($visibleScope)->where('status', ExceptionStatus::Open->value)->count(),
            'investigating' => ShipmentException::query()->tap($visibleScope)->where('status', ExceptionStatus::Investigating->value)->count(),
            'resolved' => ShipmentException::query()->tap($visibleScope)->where('status', ExceptionStatus::Resolved->value)->count(),
            'urgent' => ShipmentException::query()
                ->tap($visibleScope)
                ->where('status', '!=', ExceptionStatus::Resolved->value)
                ->where('severity', Severity::High->value)
                ->count(),
        ];

        $exceptions = ShipmentException::query()
            ->tap($visibleScope)
            ->with(['shipment', 'reporter'])
            ->when($filters['search'] ?? null, function ($q, $search) {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $q->where(fn ($w) => $w
                    ->where('description', 'like', $like)
                    ->orWhereHas('shipment', fn ($s) => $s->where('shipment_number', 'like', $like)));
            })
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['severity'] ?? null, fn ($q, $severity) => $q->where('severity', $severity))
            ->when($filters['type'] ?? null, fn ($q, $type) => $q->where('type', $type))
            ->orderByRaw("CASE WHEN status = 'RESOLVED' THEN 1 ELSE 0 END")
            ->orderByDesc('detected_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('exceptions.index', [
            'exceptions' => $exceptions,
            'filters' => $filters,
            'summary' => $summary,
            'statuses' => ExceptionStatus::cases(),
            'severities' => Severity::cases(),
            'types' => ExceptionType::cases(),
            'canManage' => $user->isStaff(),
        ]);
    }

    public function update(UpdateExceptionRequest $request, ShipmentException $exception, ExceptionService $exceptions): RedirectResponse
    {
        $updated = $exceptions->changeStatus(
            $exception,
            ExceptionStatus::from($request->validated('status')),
            $request->validated('resolution_notes'),
            $request->user()
        );

        $target = $request->input('redirect_to') === 'index'
            ? route('exceptions.index')
            : route('shipments.show', $updated->shipment_id);

        return redirect($target)
            ->with('status', 'Exception is now '.strtolower($updated->status->value).'.');
    }
}
