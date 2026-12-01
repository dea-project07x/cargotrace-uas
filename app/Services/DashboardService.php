<?php

namespace App\Services;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Every dashboard number comes from the database and respects visibility:
 * staff see everything, a customer only sees their own shipments.
 */
class DashboardService
{
    private const FINISHED = ['DELIVERED', 'CANCELLED'];

    /** @return array<string, mixed> */
    public function stats(User $user): array
    {
        $ports = $this->ports($user);

        return [
            'kpis' => $this->kpis($user, count($ports)),
            'charts' => $this->charts($user),
            'attention' => $this->attention($user),
            'ports' => $ports,
            'positions' => $this->positions($user),
            'generated_at' => now()->toIso8601String(),
        ];
    }

    private function shipments(User $user): Builder
    {
        return Shipment::query()->visibleTo($user);
    }

    private function exceptions(User $user): Builder
    {
        return ShipmentException::query()->when(
            $user->isCustomer(),
            fn ($q) => $q->whereHas('shipment', fn ($s) => $s->where('customer_id', $user->id))
        );
    }

    private function percent(int $part, int $whole): ?float
    {
        return $whole > 0 ? round($part / $whole * 100, 1) : null;
    }

    /** @return array<string, mixed> */
    private function kpis(User $user, int $ports): array
    {
        $total = $this->shipments($user)->count();
        $nonCancelled = $this->shipments($user)->where('status', '!=', 'CANCELLED')->count();
        $delayedAll = $this->shipments($user)->where('status', '!=', 'CANCELLED')->where('is_delayed', true)->count();
        $delivered = $this->shipments($user)->where('status', 'DELIVERED')->count();
        $deliveredOnTime = $this->shipments($user)->where('status', 'DELIVERED')->where('is_delayed', false)->count();
        $withExceptions = $this->shipments($user)->whereHas('exceptions')->count();
        $avgDelay = $this->shipments($user)->where('is_delayed', true)->avg('delay_minutes');

        $resolved = $this->exceptions($user)->whereNotNull('resolved_at')->get(['detected_at', 'resolved_at']);
        $avgResolution = $resolved->isEmpty()
            ? null
            : $resolved->avg(fn ($e) => ($e->resolved_at->getTimestamp() - $e->detected_at->getTimestamp()) / 60);

        return [
            'total' => $total,
            'active' => $this->shipments($user)->whereNotIn('status', self::FINISHED)->count(),
            'in_transit' => $this->shipments($user)->where('status', 'IN_TRANSIT')->count(),
            'delivered' => $delivered,
            'delayed' => $this->shipments($user)->whereNotIn('status', self::FINISHED)->where('is_delayed', true)->count(),
            'open_exceptions' => $this->exceptions($user)->where('status', '!=', 'RESOLVED')->count(),
            'delay_rate' => $this->percent($delayedAll, $nonCancelled),
            'exception_rate' => $this->percent($withExceptions, $total),
            'on_time_rate' => $this->percent($deliveredOnTime, $delivered),
            'avg_delay_hours' => $avgDelay !== null ? round(((float) $avgDelay) / 60, 1) : null,
            'avg_resolution_hours' => $avgResolution !== null ? round(((float) $avgResolution) / 60, 1) : null,
            'ports' => $ports,
        ];
    }

    /** @return array<string, mixed> */
    private function charts(User $user): array
    {
        // Shipments by status
        $statusCounts = $this->shipments($user)->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $status = [];
        foreach (['CREATED', 'BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED', 'CANCELLED'] as $key) {
            $status[] = [
                'key' => $key,
                'label' => ucwords(strtolower(str_replace('_', ' ', $key))),
                'count' => (int) ($statusCounts[$key] ?? 0),
            ];
        }

        // Delay status (cancelled shipments are not judged)
        $buckets = ['ON_TIME' => 0, 'LOW' => 0, 'MEDIUM' => 0, 'HIGH' => 0];
        $rows = $this->shipments($user)
            ->where('status', '!=', 'CANCELLED')
            ->selectRaw('is_delayed, delay_severity, COUNT(*) as total')
            ->groupBy('is_delayed', 'delay_severity')
            ->get();
        foreach ($rows as $row) {
            $bucket = $row->is_delayed ? ($row->delay_severity?->value ?? 'LOW') : 'ON_TIME';
            $buckets[$bucket] += (int) $row->total;
        }
        $delay = [];
        foreach (['ON_TIME' => 'On time', 'LOW' => 'Low delay', 'MEDIUM' => 'Medium delay', 'HIGH' => 'High delay'] as $key => $label) {
            $delay[] = ['key' => $key, 'label' => $label, 'count' => $buckets[$key]];
        }

        // Shipments by carrier (on time vs delayed)
        $carrierRows = $this->shipments($user)
            ->where('status', '!=', 'CANCELLED')
            ->selectRaw('carrier_id, COUNT(*) as total, SUM(CASE WHEN is_delayed = 1 THEN 1 ELSE 0 END) as delayed_count')
            ->groupBy('carrier_id')
            ->orderByDesc('total')
            ->limit(8)
            ->get();
        $carrierNames = Carrier::query()->whereIn('id', $carrierRows->pluck('carrier_id'))->pluck('name', 'id');
        $carriers = $carrierRows->map(fn ($row) => [
            'label' => $carrierNames[$row->carrier_id] ?? 'Carrier #'.$row->carrier_id,
            'on_time' => (int) $row->total - (int) $row->delayed_count,
            'delayed' => (int) $row->delayed_count,
        ])->values()->all();

        // Expected arrivals: 7 days back, 14 days ahead
        $start = now()->subDays(7)->startOfDay();
        $arrivalCounts = $this->shipments($user)
            ->whereBetween('expected_arrival_at', [$start, now()->addDays(14)->endOfDay()])
            ->selectRaw('DATE(expected_arrival_at) as day, COUNT(*) as total')
            ->groupBy('day')
            ->pluck('total', 'day');
        $labels = [];
        $values = [];
        for ($i = 0; $i <= 21; $i++) {
            $day = $start->copy()->addDays($i);
            $labels[] = $day->format('d M');
            $values[] = (int) ($arrivalCounts[$day->format('Y-m-d')] ?? 0);
        }

        // Exceptions by type (open vs resolved)
        $byType = [];
        $exceptionRows = $this->exceptions($user)->selectRaw('type, status, COUNT(*) as total')->groupBy('type', 'status')->get();
        foreach ($exceptionRows as $row) {
            $type = $row->type->value;
            $byType[$type] ??= ['label' => ucwords(strtolower(str_replace('_', ' ', $type))), 'open' => 0, 'resolved' => 0];
            if ($row->status->value === 'RESOLVED') {
                $byType[$type]['resolved'] += (int) $row->total;
            } else {
                $byType[$type]['open'] += (int) $row->total;
            }
        }
        $exceptions = array_values($byType);
        usort($exceptions, fn ($a, $b) => ($b['open'] + $b['resolved']) <=> ($a['open'] + $a['resolved']));

        return [
            'status' => $status,
            'delay' => $delay,
            'carriers' => $carriers,
            'arrivals' => ['labels' => $labels, 'values' => $values],
            'exceptions' => $exceptions,
        ];
    }

    /** Active shipments that are delayed or have an open exception, worst delay first. */
    private function attention(User $user): array
    {
        return $this->shipments($user)
            ->with(['origin', 'destination'])
            ->withCount(['exceptions as open_exceptions' => fn ($q) => $q->where('status', '!=', 'RESOLVED')])
            ->whereNotIn('status', self::FINISHED)
            ->where(fn ($q) => $q
                ->where('is_delayed', true)
                ->orWhereHas('exceptions', fn ($e) => $e->where('status', '!=', 'RESOLVED')))
            ->orderByDesc('delay_minutes')
            ->orderByDesc('id')
            ->limit(6)
            ->get()
            ->map(fn (Shipment $s) => [
                'id' => $s->id,
                'number' => $s->shipment_number,
                'url' => route('shipments.show', $s),
                'route' => $s->origin->city.' -> '.$s->destination->city,
                'status' => $s->status->value,
                'is_delayed' => $s->is_delayed,
                'delay_severity' => $s->delay_severity?->value,
                'delay_minutes' => $s->delay_minutes,
                'open_exceptions' => (int) $s->open_exceptions,
                'eta' => $s->estimated_arrival_at?->format('d M Y, H:i'),
            ])
            ->all();
    }

    /**
     * Ports with the number of shipments that start or end there.
     * Staff see every port; a customer only sees ports used by their own shipments.
     *
     * @return array<int, array<string, mixed>>
     */
    public function ports(User $user): array
    {
        $counts = [];

        foreach (['origin_id', 'destination_id'] as $column) {
            $rows = $this->shipments($user)
                ->selectRaw("{$column} as location_id, COUNT(*) as total, SUM(CASE WHEN status NOT IN ('DELIVERED', 'CANCELLED') THEN 1 ELSE 0 END) as active")
                ->groupBy($column)
                ->get();

            foreach ($rows as $row) {
                $id = (int) $row->location_id;
                $counts[$id]['total'] = ($counts[$id]['total'] ?? 0) + (int) $row->total;
                $counts[$id]['active'] = ($counts[$id]['active'] ?? 0) + (int) $row->active;
            }
        }

        return Location::query()
            ->when($user->isCustomer(), fn ($q) => $q->whereIn('id', array_keys($counts)))
            ->orderBy('name')
            ->get()
            ->map(fn (Location $l) => [
                'id' => $l->id,
                'name' => $l->name,
                'code' => $l->code,
                'city' => $l->city,
                'country_code' => $l->country_code,
                'lat' => $l->latitude,
                'lng' => $l->longitude,
                'total' => $counts[$l->id]['total'] ?? 0,
                'active' => $counts[$l->id]['active'] ?? 0,
            ])
            ->all();
    }

    /** Latest known position of every visible shipment (for the map tabs). */
    private function positions(User $user): array
    {
        return $this->shipments($user)
            ->with([
                'origin', 'destination',
                'trackingEvents' => fn ($q) => $q->whereNotNull('latitude')->whereNotNull('longitude'),
            ])
            ->orderByDesc('id')
            ->get()
            ->map(function (Shipment $s) {
                $current = $s->currentLocationEvent();

                if (! $current) {
                    return null;
                }

                return [
                    'id' => $s->id,
                    'number' => $s->shipment_number,
                    'url' => route('shipments.show', $s),
                    'status' => $s->status->value,
                    'is_delayed' => $s->is_delayed,
                    'delay_severity' => $s->delay_severity?->value,
                    'origin' => $s->origin->city,
                    'destination' => $s->destination->city,
                    'lat' => $current->latitude,
                    'lng' => $current->longitude,
                    'time' => $current->occurred_at->format('d M Y, H:i'),
                ];
            })
            ->filter()
            ->values()
            ->all();
    }
}
