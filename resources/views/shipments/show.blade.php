@extends('layouts.app')

@section('title', $shipment->shipment_number)

@section('content')
    @php
        $fmt = fn ($date) => $date ? $date->format('d M Y, H:i') : '-';
        $delayText = $shipment->delay_minutes >= 60
            ? intdiv($shipment->delay_minutes, 60).' h '.($shipment->delay_minutes % 60).' min'
            : $shipment->delay_minutes.' min';
        $label = fn (?string $v) => ucwords(strtolower(str_replace('_', ' ', (string) $v)));
        $events = $shipment->trackingEvents->reverse()->values(); // newest first, like a parcel tracker
        $card = 'rounded-2xl border-2 border-slate-200 bg-white p-5';
        $input = 'block w-full rounded-xl border-2 border-slate-200 bg-white px-3 py-2 text-sm focus:border-sky-400 focus:outline-none focus:ring-2 focus:ring-sky-200';
        $fieldLabel = 'mb-1 block text-xs font-bold uppercase tracking-wide text-slate-500';
        $primaryButton = 'hover-lift rounded-full bg-sky-600 px-4 py-2 text-sm font-extrabold text-white hover:bg-sky-700';
        $ghostButton = 'rounded-full border-2 border-slate-200 px-4 py-2 text-sm font-bold text-slate-700 hover:bg-slate-100';
        $trackingHasErrors = $errors->hasAny(['status', 'event_type', 'occurred_at', 'location_id', 'latitude', 'longitude', 'description', 'estimated_arrival_at', 'shipment']);
        $exceptionHasErrors = $errors->hasAny(['type', 'severity']) && old('type') !== null;
    @endphp

    <a href="{{ route('shipments.index') }}" class="text-sm font-bold text-sky-700 hover:underline">&larr; Back to shipments</a>

    <div class="mb-6 mt-2 flex flex-wrap items-center gap-3">
        <h1 class="text-2xl font-extrabold text-slate-900">{{ $shipment->shipment_number }}</h1>
        <x-status-badge :status="$shipment->status" />
        <x-delay-badge :shipment="$shipment" />

        @if ($canEdit || $canDelete)
            <div class="ms-auto flex flex-wrap items-center gap-2">
                @if ($canEdit)
                    <a href="{{ route('shipments.edit', $shipment) }}" class="{{ $ghostButton }}">Edit shipment</a>
                @endif
                @if ($canDelete)
                    <form method="POST" action="{{ route('shipments.destroy', $shipment) }}"
                          onsubmit="return confirm('Delete shipment {{ $shipment->shipment_number }}? This cannot be undone.')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="rounded-full border-2 border-red-200 px-4 py-2 text-sm font-bold text-red-700 hover:bg-red-50">Delete</button>
                    </form>
                @endif
            </div>
        @endif
    </div>

    @if ($shipment->status->value === 'DELIVERED')
        <div class="pop-in mb-6 flex items-center gap-3 rounded-2xl border-2 border-green-200 bg-green-50 px-4 py-3 text-green-800">
            <x-kawaii.box class="kawaii-bob h-14 w-14 shrink-0" />
            <div>
                <p class="font-extrabold">Delivered safely!</p>
                <p class="text-sm">This parcel arrived on {{ $fmt($shipment->delivered_at) }}.</p>
            </div>
        </div>
    @endif

    @if ($shipment->is_delayed)
        <div class="mb-6 rounded-2xl border-2 border-orange-200 bg-orange-50 px-4 py-3 text-sm text-orange-900">
            <strong>Delay of {{ $delayText }}.</strong> {{ $shipment->delay_reason }}
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            {{-- Map --}}
            <section class="{{ $card }}">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-base font-extrabold text-slate-900">Route map</h2>
                    <button type="button" data-map-reset
                            class="rounded-full border-2 border-slate-200 px-3 py-1 text-xs font-bold text-slate-700 hover:bg-slate-100">
                        Show full route
                    </button>
                </div>

                <div id="shipment-map"
                     data-map="{{ json_encode($mapData) }}"
                     role="region" aria-label="Shipment route map"
                     class="relative z-0 h-80 w-full overflow-hidden rounded-xl border-2 border-slate-200 sm:h-[26rem]"></div>

                <div class="mt-3 flex flex-wrap gap-x-5 gap-y-1 text-xs text-slate-500">
                    <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-green-600"></span>Origin</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-red-600"></span>Destination</span>
                    <span class="inline-flex items-center gap-1.5"><x-kawaii.box class="h-4 w-4" />Current location</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full" style="background:#e8a46f"></span>Tracking point</span>
                    <span class="inline-flex items-center gap-1.5"><span class="inline-block w-5 border-t-2 border-dashed border-slate-400"></span>Remaining route</span>
                </div>
                <p class="mt-2 text-xs text-slate-400">
                    Tip: tap a step in the tracking timeline and the map flies straight to it. Use the layer button on the map for terrain, satellite and sea marks.
                    Segments are straight lines between recorded positions, not the exact sailing route.
                </p>

                <noscript><p class="mt-2 text-sm text-slate-500">Enable JavaScript to view the map.</p></noscript>

                @vite(['resources/js/shipment-map.js'])
            </section>

            {{-- Overview --}}
            <section class="{{ $card }}">
                <h2 class="mb-4 text-base font-extrabold text-slate-900">Overview</h2>
                <dl class="grid gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
                    <div><dt class="text-slate-500">Customer</dt><dd class="font-bold">{{ $shipment->customer->name }}</dd></div>
                    <div><dt class="text-slate-500">Carrier</dt><dd class="font-bold">{{ $shipment->carrier->name }}</dd></div>
                    <div>
                        <dt class="text-slate-500">Origin</dt>
                        <dd class="font-bold">{{ $shipment->origin->name }}, {{ $shipment->origin->city }} ({{ $shipment->origin->country_code }})</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Destination</dt>
                        <dd class="font-bold">{{ $shipment->destination->name }}, {{ $shipment->destination->city }} ({{ $shipment->destination->country_code }})</dd>
                    </div>
                    <div><dt class="text-slate-500">Cargo type</dt><dd class="font-bold">{{ $shipment->cargo_type }}</dd></div>
                    <div>
                        <dt class="text-slate-500">Weight / volume</dt>
                        <dd class="font-bold">
                            {{ number_format((float) $shipment->weight_kg, 2) }} kg
                            @if ($shipment->volume_cbm !== null) / {{ number_format((float) $shipment->volume_cbm, 2) }} cbm @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">{{ __('Declared value (USD)') }}</dt>
                        <dd class="font-bold">
                            {{ $shipment->declared_value_usd !== null ? '$'.number_format((float) $shipment->declared_value_usd, 2).' USD' : '-' }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">{{ __('Freight cost (USD)') }}</dt>
                        <dd class="font-bold">
                            {{ $shipment->freight_cost_usd !== null ? '$'.number_format((float) $shipment->freight_cost_usd, 2).' USD' : '-' }}
                        </dd>
                    </div>
                    <div><dt class="text-slate-500">Expected departure</dt><dd class="font-bold">{{ $fmt($shipment->expected_departure_at) }}</dd></div>
                    <div><dt class="text-slate-500">Expected arrival</dt><dd class="font-bold">{{ $fmt($shipment->expected_arrival_at) }}</dd></div>
                    <div><dt class="text-slate-500">Current ETA</dt><dd class="font-bold">{{ $fmt($shipment->estimated_arrival_at) }}</dd></div>
                    <div><dt class="text-slate-500">Delivered at</dt><dd class="font-bold">{{ $fmt($shipment->delivered_at) }}</dd></div>
                </dl>
            </section>

            {{-- Items --}}
            <section class="{{ $card }}">
                <h2 class="mb-4 text-base font-extrabold text-slate-900">Cargo items</h2>
                @if ($shipment->items->isEmpty())
                    <p class="text-sm text-slate-500">No items were listed for this shipment.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead class="text-left text-xs font-bold uppercase tracking-wide text-slate-500">
                                <tr><th class="py-2 pe-4">Description</th><th class="py-2 pe-4">Quantity</th><th class="py-2">Unit weight</th></tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($shipment->items as $item)
                                    <tr>
                                        <td class="py-2 pe-4">{{ $item->description }}</td>
                                        <td class="py-2 pe-4">{{ $item->quantity }}</td>
                                        <td class="py-2">{{ $item->unit_weight_kg !== null ? number_format((float) $item->unit_weight_kg, 2).' kg' : '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            {{-- Exceptions --}}
            <section class="{{ $card }}">
                <h2 class="mb-4 text-base font-extrabold text-slate-900">Exceptions</h2>

                @forelse ($shipment->exceptions->sortByDesc('detected_at') as $exception)
                    <div class="mb-3 rounded-xl border-2 border-slate-200 p-3">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-bold">{{ $label($exception->type->value) }}</span>
                            <x-status-badge :status="$exception->status" />
                            <span class="text-xs text-slate-500">Severity: {{ $exception->severity->value }}</span>
                        </div>
                        <p class="mt-1 text-sm text-slate-600">{{ $exception->description }}</p>
                        <p class="mt-1 text-xs text-slate-400">
                            Detected {{ $fmt($exception->detected_at) }}
                            @if ($exception->resolved_at) &middot; Resolved {{ $fmt($exception->resolved_at) }} @endif
                        </p>
                        @if ($exception->resolution_notes)
                            <p class="mt-1 text-xs text-slate-500">Resolution: {{ $exception->resolution_notes }}</p>
                        @endif

                        @if ($canManageExceptions && $exception->status->value !== 'RESOLVED')
                            <div class="mt-3 flex flex-wrap items-start gap-2 border-t-2 border-slate-100 pt-3">
                                @if ($exception->status->value === 'OPEN')
                                    <form method="POST" action="{{ route('exceptions.update', $exception) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="INVESTIGATING">
                                        <button type="submit" class="{{ $ghostButton }}">Start investigating</button>
                                    </form>
                                @endif

                                <form method="POST" action="{{ route('exceptions.update', $exception) }}" class="flex min-w-0 flex-1 flex-wrap items-start gap-2">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="RESOLVED">
                                    <label class="sr-only" for="notes-{{ $exception->id }}">Resolution notes</label>
                                    <input id="notes-{{ $exception->id }}" name="resolution_notes" type="text" required maxlength="2000" placeholder="Resolution notes" class="{{ $input }} min-w-0 flex-1">
                                    <button type="submit" class="{{ $primaryButton }}">Resolve</button>
                                </form>
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="flex items-center gap-3 text-sm text-slate-500">
                        <x-kawaii.leaf class="h-8 w-8 text-green-600" />
                        No exceptions reported. Smooth sailing!
                    </div>
                @endforelse

                @if ($canManageExceptions)
                    <details class="mt-4 rounded-xl border-2 border-dashed border-slate-300 p-3" @if ($exceptionHasErrors) open @endif>
                        <summary class="cursor-pointer text-sm font-extrabold text-slate-800">Report an exception</summary>

                        <form method="POST" action="{{ route('shipments.exceptions.store', $shipment) }}" class="mt-4 space-y-3">
                            @csrf
                            <div class="grid gap-3 sm:grid-cols-2">
                                <div>
                                    <label for="exception-type" class="{{ $fieldLabel }}">Type</label>
                                    <select id="exception-type" name="type" required class="{{ $input }}">
                                        @foreach ($exceptionTypes as $type)
                                            <option value="{{ $type->value }}" @selected(old('type') === $type->value)>{{ $label($type->value) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label for="exception-severity" class="{{ $fieldLabel }}">Severity</label>
                                    <select id="exception-severity" name="severity" required class="{{ $input }}">
                                        @foreach ($severities as $severity)
                                            <option value="{{ $severity->value }}" @selected(old('severity') === $severity->value)>{{ $label($severity->value) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div>
                                <label for="exception-location" class="{{ $fieldLabel }}">Location (optional)</label>
                                <select id="exception-location" name="location_id" class="{{ $input }}">
                                    <option value="">Not specified</option>
                                    @foreach ($locations as $location)
                                        <option value="{{ $location->id }}">{{ $location->city }} &middot; {{ $location->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="exception-description" class="{{ $fieldLabel }}">What happened?</label>
                                <textarea id="exception-description" name="description" rows="3" required maxlength="2000" class="{{ $input }}">{{ old('type') !== null ? old('description') : '' }}</textarea>
                            </div>
                            <button type="submit" class="{{ $primaryButton }}">Report exception</button>
                        </form>
                    </details>
                @endif
            </section>
        </div>

        <aside class="space-y-6">
            {{-- Add a tracking event (staff, shipment not finished) --}}
            @if ($canTrack)
                <section class="{{ $card }}">
                    <details @if ($trackingHasErrors) open @endif>
                        <summary class="cursor-pointer text-base font-extrabold text-slate-900">Add tracking event</summary>

                        <form method="POST" action="{{ route('shipments.tracking.store', $shipment) }}" class="mt-4 space-y-3">
                            @csrf

                            <div>
                                <label for="track-status" class="{{ $fieldLabel }}">New status</label>
                                <select id="track-status" name="status" class="{{ $input }}">
                                    <option value="">No status change</option>
                                    @foreach ($nextStatuses as $next)
                                        <option value="{{ $next->value }}" @selected(old('status') === $next->value)>{{ $label($next->value) }}</option>
                                    @endforeach
                                </select>
                                <p class="mt-1 text-xs text-slate-500">Only valid next steps are listed.</p>
                            </div>

                            <div>
                                <label for="track-type" class="{{ $fieldLabel }}">Event type (when the status stays the same)</label>
                                <input id="track-type" name="event_type" type="text" maxlength="50" value="{{ old('event_type', 'UPDATE') }}" class="{{ $input }}">
                            </div>

                            <div>
                                <label for="track-time" class="{{ $fieldLabel }}">When did it happen?</label>
                                <input id="track-time" name="occurred_at" type="datetime-local" required value="{{ old('occurred_at', now()->format('Y-m-d\TH:i')) }}" class="{{ $input }}">
                            </div>

                            <div>
                                <label for="track-location" class="{{ $fieldLabel }}">Location</label>
                                <select id="track-location" name="location_id" class="{{ $input }}">
                                    <option value="">No location</option>
                                    @foreach ($locations as $location)
                                        <option value="{{ $location->id }}" @selected((string) old('location_id') === (string) $location->id)>{{ $location->city }} &middot; {{ $location->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label for="track-lat" class="{{ $fieldLabel }}">Latitude</label>
                                    <input id="track-lat" name="latitude" type="number" step="any" min="-90" max="90" value="{{ old('latitude') }}" class="{{ $input }}" placeholder="optional">
                                </div>
                                <div>
                                    <label for="track-lng" class="{{ $fieldLabel }}">Longitude</label>
                                    <input id="track-lng" name="longitude" type="number" step="any" min="-180" max="180" value="{{ old('longitude') }}" class="{{ $input }}" placeholder="optional">
                                </div>
                            </div>
                            <p class="-mt-1 text-xs text-slate-500">A chosen location fills in the coordinates automatically.</p>

                            <div>
                                <label for="track-description" class="{{ $fieldLabel }}">Description</label>
                                <textarea id="track-description" name="description" rows="2" maxlength="1000" class="{{ $input }}">{{ old('description') }}</textarea>
                            </div>

                            <div>
                                <label for="track-eta" class="{{ $fieldLabel }}">Revised ETA (optional)</label>
                                <input id="track-eta" name="estimated_arrival_at" type="datetime-local" value="{{ old('estimated_arrival_at') }}" class="{{ $input }}">
                                <p class="mt-1 text-xs text-slate-500">A later ETA than the expected arrival marks the shipment as delayed.</p>
                            </div>

                            <button type="submit" class="{{ $primaryButton }}">Add event</button>
                        </form>
                    </details>
                </section>
            @endif

            {{-- Timeline (newest first). Click an entry: the map flies to that spot. --}}
            <section class="{{ $card }}">
                <h2 class="mb-1 text-base font-extrabold text-slate-900">Tracking timeline</h2>
                <p class="mb-4 text-xs text-slate-500">Tap a step to see it on the map.</p>

                <ol class="relative ms-3 space-y-1 border-s-2 border-dashed border-slate-300">
                    {{-- Destination --}}
                    <li class="relative ps-6">
                        <span class="absolute -start-[9px] top-4 h-4 w-4 rounded-full border-2 border-white bg-red-600"></span>
                        <button type="button" data-map-focus="destination"
                                class="block w-full rounded-xl px-3 py-2 text-left hover:bg-slate-100">
                            <span class="block text-xs font-bold uppercase tracking-wide text-slate-500">Destination</span>
                            <span class="block text-sm font-bold text-slate-800">{{ $shipment->destination->name }}, {{ $shipment->destination->city }}</span>
                            <span class="block text-xs text-slate-500">ETA {{ $fmt($shipment->estimated_arrival_at) }}</span>
                            <span class="mt-0.5 block text-xs font-bold text-sky-700">Show on map</span>
                        </button>
                    </li>

                    @foreach ($events as $event)
                        @php
                            $hasPosition = $event->latitude !== null && $event->longitude !== null;
                            $isLatest = $loop->first;
                        @endphp
                        <li class="relative ps-6">
                            <span class="absolute top-4 rounded-full border-2 border-white {{ $isLatest ? '-start-[10px] h-5 w-5 bg-sky-600 ring-4 ring-sky-100' : '-start-[8px] h-4 w-4 '.($event->is_exception ? 'bg-red-600' : 'bg-slate-300') }}"></span>

                            @if ($hasPosition)
                                <button type="button" data-map-focus="event" data-event-id="{{ $event->id }}"
                                        class="block w-full rounded-xl px-3 py-2 text-left hover:bg-slate-100">
                            @else
                                <div class="px-3 py-2">
                            @endif
                                <span class="block text-sm font-bold {{ $event->is_exception ? 'text-red-700' : ($isLatest ? 'text-sky-700' : 'text-slate-800') }}">
                                    {{ $label($event->event_type) }}
                                </span>
                                @if ($event->description)
                                    <span class="block text-sm text-slate-600">{{ $event->description }}</span>
                                @endif
                                <span class="block text-xs text-slate-500">
                                    {{ $fmt($event->occurred_at) }}
                                    @if ($event->location) &middot; {{ $event->location->name }} @endif
                                </span>
                                @if ($hasPosition)
                                    <span class="mt-0.5 block text-xs font-bold text-sky-700">Show on map</span>
                                @endif
                            @if ($hasPosition)
                                </button>
                            @else
                                </div>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </section>
        </aside>
    </div>
@endsection
