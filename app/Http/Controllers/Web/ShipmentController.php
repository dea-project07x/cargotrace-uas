<?php

namespace App\Http\Controllers\Web;

use App\Enums\ExceptionType;
use App\Enums\Severity;
use App\Enums\ShipmentStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreShipmentRequest;
use App\Http\Requests\UpdateShipmentRequest;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use App\Services\AuditService;
use App\Services\ShipmentService;
use App\Support\ShipmentSearch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ShipmentController extends Controller
{
    public function index(Request $request, ShipmentSearch $search): View
    {
        Gate::authorize('viewAny', Shipment::class);

        $user = $request->user();
        $filters = $request->validate(ShipmentSearch::rules());

        $shipments = $search->apply(
            Shipment::query()
                ->visibleTo($user)
                ->with(['customer', 'carrier', 'origin', 'destination']),
            $filters
        )->paginate($filters['per_page'] ?? 15)->withQueryString();

        // Filter choices: staff see every carrier/port, a customer only those used by their own shipments.
        $carriers = Carrier::query()
            ->when($user->isCustomer(), fn ($q) => $q->whereIn('id', Shipment::query()->visibleTo($user)->select('carrier_id')))
            ->orderBy('name')->get(['id', 'name']);

        $locations = Location::query()
            ->when($user->isCustomer(), fn ($q) => $q
                ->whereIn('id', Shipment::query()->visibleTo($user)->select('origin_id'))
                ->orWhereIn('id', Shipment::query()->visibleTo($user)->select('destination_id')))
            ->orderBy('name')->get(['id', 'name', 'city']);

        return view('shipments.index', [
            'shipments' => $shipments,
            'filters' => $filters,
            'statuses' => ShipmentStatus::cases(),
            'carriers' => $carriers,
            'locations' => $locations,
        ]);
    }

    public function show(Request $request, Shipment $shipment): View
    {
        Gate::authorize('view', $shipment);

        $shipment->load([
            'customer', 'carrier', 'origin', 'destination', 'items',
            'trackingEvents.location', 'exceptions',
        ]);

        $user = $request->user();
        $isStaff = $user->isStaff();

        return view('shipments.show', [
            'shipment' => $shipment,
            'mapData' => $this->mapData($shipment),
            'canEdit' => $user->can('update', $shipment),
            'canDelete' => $user->can('delete', $shipment),
            'canTrack' => $user->can('addTracking', $shipment) && ! $shipment->status->isTerminal(),
            'canManageExceptions' => $user->can('manageExceptions', $shipment),
            'nextStatuses' => $shipment->status->allowedTransitions(),
            'locations' => $isStaff ? Location::query()->orderBy('name')->get(['id', 'name', 'city', 'code']) : collect(),
            'exceptionTypes' => ExceptionType::cases(),
            'severities' => Severity::cases(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Shipment::class);

        return view('shipments.form', $this->formData(null));
    }

    public function store(StoreShipmentRequest $request, ShipmentService $shipments): RedirectResponse
    {
        $shipment = $shipments->create($request->validated(), $request->user());

        return redirect()
            ->route('shipments.show', $shipment)
            ->with('status', "Shipment {$shipment->shipment_number} was created.");
    }

    public function edit(Shipment $shipment): View
    {
        Gate::authorize('update', $shipment);

        return view('shipments.form', $this->formData($shipment));
    }

    public function update(UpdateShipmentRequest $request, Shipment $shipment, ShipmentService $shipments): RedirectResponse
    {
        $shipments->update($shipment, $request->validated(), $request->user());

        return redirect()
            ->route('shipments.show', $shipment)
            ->with('status', 'Shipment updated.');
    }

    public function destroy(Request $request, Shipment $shipment, AuditService $audit): RedirectResponse
    {
        Gate::authorize('delete', $shipment);

        $number = $shipment->shipment_number;

        $audit->log($request->user(), 'shipment.deleted', $shipment, [
            'shipment_number' => $number,
            'status' => $shipment->status->value,
        ]);

        $shipment->delete();

        return redirect()->route('shipments.index')->with('status', "Shipment {$number} was deleted.");
    }

    /** @return array<string, mixed> */
    private function formData(?Shipment $shipment): array
    {
        return [
            'shipment' => $shipment,
            'customers' => User::query()->where('role', UserRole::Customer->value)->orderBy('name')->get(['id', 'name']),
            'carriers' => Carrier::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'locations' => Location::query()->orderBy('name')->get(['id', 'name', 'city', 'code']),
        ];
    }

    /**
     * Data for the Leaflet map: origin, destination, recorded positions (events that
     * carry coordinates, in chronological order) and the current location.
     * Each point keeps its event id so a timeline entry can focus the map on it.
     *
     * @return array<string, mixed>
     */
    private function mapData(Shipment $shipment): array
    {
        $points = $shipment->trackingEvents
            ->filter(fn ($e) => $e->latitude !== null && $e->longitude !== null)
            ->values()
            ->map(fn ($e) => [
                'id' => $e->id,
                'lat' => $e->latitude,
                'lng' => $e->longitude,
                'title' => ucwords(strtolower(str_replace('_', ' ', $e->event_type))),
                'description' => $e->description,
                'location' => $e->location?->name,
                'time' => $e->occurred_at->format('d M Y, H:i'),
                'exception' => $e->is_exception,
            ])
            ->all();

        $current = $shipment->currentLocationEvent();

        return [
            'origin' => [
                'name' => $shipment->origin->name.', '.$shipment->origin->city,
                'lat' => $shipment->origin->latitude,
                'lng' => $shipment->origin->longitude,
            ],
            'destination' => [
                'name' => $shipment->destination->name.', '.$shipment->destination->city,
                'lat' => $shipment->destination->latitude,
                'lng' => $shipment->destination->longitude,
            ],
            'points' => $points,
            'current' => $current ? [
                'lat' => $current->latitude,
                'lng' => $current->longitude,
                'time' => $current->occurred_at->format('d M Y, H:i'),
            ] : null,
            'delivered' => $shipment->status === ShipmentStatus::Delivered,
        ];
    }
}
