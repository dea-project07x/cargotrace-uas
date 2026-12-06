@extends('layouts.app')

@section('title', __('Shipments'))

@section('content')
    @php
        $isCustomer = auth()->user()->isCustomer();
        $fmt = fn ($date) => $date ? $date->format('d M Y, H:i') : '-';
        $inputClass = 'block w-full rounded-xl border-2 border-slate-200 bg-white px-3 py-2 text-sm focus:border-sky-400 focus:outline-none focus:ring-2 focus:ring-sky-200';
        $labelClass = 'mb-1 block text-xs font-bold uppercase tracking-wide text-slate-500';
    @endphp

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <x-kawaii.pumpkin class="kawaii-bob h-14 w-14" />
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900">{{ __('Shipments') }}</h1>
                <p class="text-sm text-slate-500">
                    {{ $shipments->total() }} {{ \Illuminate\Support\Str::plural('shipment', $shipments->total()) }}
                    @if ($isCustomer) {{ __('belonging to your account') }} @endif
                </p>
            </div>
        </div>

        @can('create', \App\Models\Shipment::class)
            <a href="{{ route('shipments.create') }}" class="hover-lift rounded-full bg-sky-600 px-5 py-2.5 text-sm font-extrabold text-white hover:bg-sky-700">{{ __('New shipment') }}</a>
        @endcan
    </div>

    <form method="GET" action="{{ route('shipments.index') }}"
          class="mb-6 grid gap-3 rounded-2xl border-2 border-slate-200 bg-white p-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="lg:col-span-2">
            <label for="search" class="{{ $labelClass }}">{{ __('Search') }}</label>
            <input id="search" type="text" name="search" value="{{ $filters['search'] ?? '' }}"
                   placeholder="{{ __('Shipment number') }}" class="{{ $inputClass }}">
        </div>

        <div>
            <label for="status" class="{{ $labelClass }}">{{ __('Status') }}</label>
            <select id="status" name="status" class="{{ $inputClass }}">
                <option value="">{{ __('All') }}</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>
                        {{ ucwords(strtolower(str_replace('_', ' ', $status->value))) }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="delayed" class="{{ $labelClass }}">{{ __('Delay') }}</label>
            <select id="delayed" name="delayed" class="{{ $inputClass }}">
                <option value="">{{ __('Any') }}</option>
                <option value="1" @selected((string) ($filters['delayed'] ?? '') === '1')>{{ __('Delayed only') }}</option>
                <option value="0" @selected((string) ($filters['delayed'] ?? '') === '0')>{{ __('On time only') }}</option>
            </select>
        </div>

        <div>
            <label for="carrier_id" class="{{ $labelClass }}">{{ __('Carrier') }}</label>
            <select id="carrier_id" name="carrier_id" class="{{ $inputClass }}">
                <option value="">{{ __('All carriers') }}</option>
                @foreach ($carriers as $carrier)
                    <option value="{{ $carrier->id }}" @selected((string) ($filters['carrier_id'] ?? '') === (string) $carrier->id)>{{ $carrier->name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="origin_id" class="{{ $labelClass }}">{{ __('Origin') }}</label>
            <select id="origin_id" name="origin_id" class="{{ $inputClass }}">
                <option value="">{{ __('Any origin') }}</option>
                @foreach ($locations as $location)
                    <option value="{{ $location->id }}" @selected((string) ($filters['origin_id'] ?? '') === (string) $location->id)>{{ $location->city }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="destination_id" class="{{ $labelClass }}">{{ __('Destination') }}</label>
            <select id="destination_id" name="destination_id" class="{{ $inputClass }}">
                <option value="">{{ __('Any destination') }}</option>
                @foreach ($locations as $location)
                    <option value="{{ $location->id }}" @selected((string) ($filters['destination_id'] ?? '') === (string) $location->id)>{{ $location->city }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="from" class="{{ $labelClass }}">Departs from</label>
            <input id="from" type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="{{ $inputClass }}">
        </div>

        <div>
            <label for="to" class="{{ $labelClass }}">Departs until</label>
            <input id="to" type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="{{ $inputClass }}">
        </div>

        <div>
            <label for="sort" class="{{ $labelClass }}">Sort by</label>
            <select id="sort" name="sort" class="{{ $inputClass }}">
                @foreach (['created_at' => 'Created', 'shipment_number' => 'Shipment number', 'expected_departure_at' => 'Departure', 'expected_arrival_at' => 'Arrival', 'status' => 'Status'] as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['sort'] ?? 'created_at') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="direction" class="{{ $labelClass }}">Order</label>
            <select id="direction" name="direction" class="{{ $inputClass }}">
                <option value="desc" @selected(($filters['direction'] ?? 'desc') === 'desc')>Newest / Z-A</option>
                <option value="asc" @selected(($filters['direction'] ?? 'desc') === 'asc')>Oldest / A-Z</option>
            </select>
        </div>

        <div class="flex items-end gap-2 sm:col-span-2 lg:col-span-2">
            <button type="submit" class="hover-lift rounded-full bg-sky-600 px-5 py-2 text-sm font-extrabold text-white hover:bg-sky-700">Apply filters</button>
            <a href="{{ route('shipments.index') }}" class="rounded-full border-2 border-slate-200 px-5 py-2 text-sm font-bold text-slate-700 hover:bg-slate-100">Reset</a>
        </div>
    </form>

    <div class="overflow-x-auto rounded-2xl border-2 border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-100 text-left text-xs font-bold uppercase tracking-wide text-slate-600">
                <tr>
                    <th class="px-4 py-3">Shipment</th>
                    @unless ($isCustomer)
                        <th class="px-4 py-3">Customer</th>
                    @endunless
                    <th class="px-4 py-3">Route</th>
                    <th class="px-4 py-3">Carrier</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">{{ __('Value') }} ({{ \App\Support\Currency::code() }})</th>
                    <th class="px-4 py-3">ETA</th>
                    <th class="px-4 py-3">Delay</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($shipments as $shipment)
                    <tr class="hover:bg-slate-50">
                        <td class="whitespace-nowrap px-4 py-3">
                            <a href="{{ route('shipments.show', $shipment) }}" class="font-bold text-sky-700 hover:underline">
                                {{ $shipment->shipment_number }}
                            </a>
                            <div class="text-xs text-slate-400">{{ $shipment->cargo_type }}</div>
                        </td>
                        @unless ($isCustomer)
                            <td class="px-4 py-3">{{ $shipment->customer->name }}</td>
                        @endunless
                        <td class="px-4 py-3">
                            {{ $shipment->origin->city }}
                            <span class="text-slate-400">&rarr;</span>
                            {{ $shipment->destination->city }}
                        </td>
                        <td class="px-4 py-3">{{ $shipment->carrier->name }}</td>
                        <td class="px-4 py-3"><x-status-badge :status="$shipment->status" /></td>
                        <td class="whitespace-nowrap px-4 py-3">
                            @if ($shipment->declared_value_usd !== null)
                                <span class="font-bold text-slate-900">{{ \App\Support\Currency::format($shipment->declared_value_usd) }}</span>
                            @else
                                <span class="text-slate-400">-</span>
                            @endif
                            @if ($shipment->freight_cost_usd !== null)
                                <div class="text-xs text-slate-400">{{ __('Freight') }} {{ \App\Support\Currency::format($shipment->freight_cost_usd) }}</div>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-4 py-3">
                            {{ $fmt($shipment->estimated_arrival_at) }}
                            <div class="text-xs text-slate-400">Expected {{ $fmt($shipment->expected_arrival_at) }}</div>
                        </td>
                        <td class="px-4 py-3"><x-delay-badge :shipment="$shipment" /></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $isCustomer ? 7 : 8 }}" class="px-4 py-10 text-center text-slate-500">
                            <x-kawaii.acorn class="kawaii-bob mx-auto mb-2 h-16 w-16" />
                            No shipments match your filters.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $shipments->links() }}
    </div>
@endsection
