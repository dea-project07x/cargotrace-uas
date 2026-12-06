@extends('layouts.app')

@php
    $editing = $shipment !== null;
    $dt = fn ($date) => $date ? $date->format('Y-m-d\TH:i') : null;
    $input = 'block w-full rounded-xl border-2 border-slate-200 bg-white px-3 py-2 text-sm focus:border-sky-400 focus:outline-none focus:ring-2 focus:ring-sky-200';
    $label = 'mb-1 block text-sm font-bold text-slate-700';
    $card = 'rounded-2xl border-2 border-slate-200 bg-white p-5';
    $items = old('items', [['description' => '', 'quantity' => 1, 'unit_weight_kg' => '']]);
@endphp

@section('title', $editing ? 'Edit '.$shipment->shipment_number : 'New shipment')

@section('content')
    <a href="{{ $editing ? route('shipments.show', $shipment) : route('shipments.index') }}" class="text-sm font-bold text-sky-700 hover:underline">
        &larr; {{ $editing ? 'Back to shipment' : 'Back to shipments' }}
    </a>

    <div class="mb-6 mt-2 flex items-center gap-3">
        <x-kawaii.box class="kawaii-bob h-14 w-14" />
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900">{{ $editing ? 'Edit shipment' : 'New shipment' }}</h1>
            <p class="text-sm text-slate-500">
                {{ $editing ? $shipment->shipment_number.': the status can only change through tracking events.' : 'The shipment number is generated for you and the first tracking event is created automatically.' }}
            </p>
        </div>
    </div>

    <form method="POST" action="{{ $editing ? route('shipments.update', $shipment) : route('shipments.store') }}" class="space-y-6">
        @csrf
        @if ($editing) @method('PUT') @endif

        <section class="{{ $card }}">
            <h2 class="mb-4 text-base font-extrabold text-slate-900">Parties and route</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="customer_id" class="{{ $label }}">Customer</label>
                    <select id="customer_id" name="customer_id" required class="{{ $input }}">
                        <option value="">Select a customer</option>
                        @foreach ($customers as $customer)
                            <option value="{{ $customer->id }}" @selected((string) old('customer_id', $shipment?->customer_id) === (string) $customer->id)>{{ $customer->name }}</option>
                        @endforeach
                    </select>
                    @error('customer_id') <p class="mt-1 text-sm font-semibold text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="carrier_id" class="{{ $label }}">Carrier</label>
                    <select id="carrier_id" name="carrier_id" required class="{{ $input }}">
                        <option value="">Select a carrier</option>
                        @foreach ($carriers as $carrier)
                            <option value="{{ $carrier->id }}" @selected((string) old('carrier_id', $shipment?->carrier_id) === (string) $carrier->id)>{{ $carrier->name }}</option>
                        @endforeach
                    </select>
                    @error('carrier_id') <p class="mt-1 text-sm font-semibold text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="origin_id" class="{{ $label }}">Origin</label>
                    <select id="origin_id" name="origin_id" required class="{{ $input }}">
                        <option value="">Select an origin port</option>
                        @foreach ($locations as $location)
                            <option value="{{ $location->id }}" @selected((string) old('origin_id', $shipment?->origin_id) === (string) $location->id)>{{ $location->city }} &middot; {{ $location->name }} ({{ $location->code }})</option>
                        @endforeach
                    </select>
                    @error('origin_id') <p class="mt-1 text-sm font-semibold text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="destination_id" class="{{ $label }}">Destination</label>
                    <select id="destination_id" name="destination_id" required class="{{ $input }}">
                        <option value="">Select a destination port</option>
                        @foreach ($locations as $location)
                            <option value="{{ $location->id }}" @selected((string) old('destination_id', $shipment?->destination_id) === (string) $location->id)>{{ $location->city }} &middot; {{ $location->name }} ({{ $location->code }})</option>
                        @endforeach
                    </select>
                    @error('destination_id') <p class="mt-1 text-sm font-semibold text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>
        </section>

        <section class="{{ $card }}">
            <h2 class="mb-4 text-base font-extrabold text-slate-900">Cargo</h2>
            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label for="cargo_type" class="{{ $label }}">Cargo type</label>
                    <input id="cargo_type" name="cargo_type" type="text" maxlength="100" required value="{{ old('cargo_type', $shipment?->cargo_type) }}" class="{{ $input }}" placeholder="e.g. Electronics">
                    @error('cargo_type') <p class="mt-1 text-sm font-semibold text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="weight_kg" class="{{ $label }}">Weight (kg)</label>
                    <input id="weight_kg" name="weight_kg" type="number" step="0.01" min="0.01" required value="{{ old('weight_kg', $shipment?->weight_kg) }}" class="{{ $input }}">
                    @error('weight_kg') <p class="mt-1 text-sm font-semibold text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="volume_cbm" class="{{ $label }}">Volume (cbm, optional)</label>
                    <input id="volume_cbm" name="volume_cbm" type="number" step="0.01" min="0" value="{{ old('volume_cbm', $shipment?->volume_cbm) }}" class="{{ $input }}">
                    @error('volume_cbm') <p class="mt-1 text-sm font-semibold text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="declared_value_usd" class="{{ $label }}">{{ __('Declared value (USD $, optional)') }}</label>
                    <input id="declared_value_usd" name="declared_value_usd" type="number" step="0.01" min="0" value="{{ old('declared_value_usd', $shipment?->declared_value_usd) }}" placeholder="e.g. 25000.00" class="{{ $input }}">
                    @error('declared_value_usd') <p class="mt-1 text-sm font-semibold text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="freight_cost_usd" class="{{ $label }}">{{ __('Freight cost (USD $, optional)') }}</label>
                    <input id="freight_cost_usd" name="freight_cost_usd" type="number" step="0.01" min="0" value="{{ old('freight_cost_usd', $shipment?->freight_cost_usd) }}" placeholder="e.g. 1850.00" class="{{ $input }}">
                    @error('freight_cost_usd') <p class="mt-1 text-sm font-semibold text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>
        </section>

        <section class="{{ $card }}">
            <h2 class="mb-4 text-base font-extrabold text-slate-900">Schedule</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="expected_departure_at" class="{{ $label }}">Expected departure</label>
                    <input id="expected_departure_at" name="expected_departure_at" type="datetime-local" required value="{{ old('expected_departure_at', $dt($shipment?->expected_departure_at)) }}" class="{{ $input }}">
                    @error('expected_departure_at') <p class="mt-1 text-sm font-semibold text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="expected_arrival_at" class="{{ $label }}">Expected arrival</label>
                    <input id="expected_arrival_at" name="expected_arrival_at" type="datetime-local" required value="{{ old('expected_arrival_at', $dt($shipment?->expected_arrival_at)) }}" class="{{ $input }}">
                    @error('expected_arrival_at') <p class="mt-1 text-sm font-semibold text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>
            <p class="mt-3 text-xs text-slate-500">Times use the server time zone ({{ config('app.timezone') }}). Delays are measured against the expected arrival.</p>
        </section>

        @unless ($editing)
            <section class="{{ $card }}">
                <div class="mb-4 flex items-center justify-between gap-2">
                    <h2 class="text-base font-extrabold text-slate-900">Cargo items (optional)</h2>
                    <button id="item-add" type="button" class="rounded-full border-2 border-slate-200 px-3 py-1 text-xs font-bold text-slate-700 hover:bg-slate-100">Add item</button>
                </div>

                <div id="item-rows" class="space-y-3">
                    @foreach ($items as $index => $item)
                        <div class="grid gap-3 sm:grid-cols-[minmax(0,1fr)_7rem_9rem_auto]">
                            <div>
                                <label class="sr-only" for="items_{{ $index }}_description">Item description</label>
                                <input id="items_{{ $index }}_description" name="items[{{ $index }}][description]" type="text" maxlength="255" placeholder="Description" value="{{ $item['description'] ?? '' }}" class="{{ $input }}">
                                @error('items.'.$index.'.description') <p class="mt-1 text-sm font-semibold text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="sr-only" for="items_{{ $index }}_quantity">Quantity</label>
                                <input id="items_{{ $index }}_quantity" name="items[{{ $index }}][quantity]" type="number" min="1" placeholder="Qty" value="{{ $item['quantity'] ?? 1 }}" class="{{ $input }}">
                                @error('items.'.$index.'.quantity') <p class="mt-1 text-sm font-semibold text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="sr-only" for="items_{{ $index }}_unit_weight_kg">Unit weight</label>
                                <input id="items_{{ $index }}_unit_weight_kg" name="items[{{ $index }}][unit_weight_kg]" type="number" step="0.01" min="0" placeholder="Kg each" value="{{ $item['unit_weight_kg'] ?? '' }}" class="{{ $input }}">
                            </div>
                            <button type="button" data-remove class="rounded-full border-2 border-slate-200 px-3 text-sm font-bold text-slate-600 hover:bg-slate-100" aria-label="Remove item">&times;</button>
                        </div>
                    @endforeach
                </div>

                <template id="item-template">
                    <div class="grid gap-3 sm:grid-cols-[minmax(0,1fr)_7rem_9rem_auto]">
                        <input name="items[__INDEX__][description]" type="text" maxlength="255" placeholder="Description" aria-label="Item description" class="{{ $input }}">
                        <input name="items[__INDEX__][quantity]" type="number" min="1" placeholder="Qty" value="1" aria-label="Quantity" class="{{ $input }}">
                        <input name="items[__INDEX__][unit_weight_kg]" type="number" step="0.01" min="0" placeholder="Kg each" aria-label="Unit weight" class="{{ $input }}">
                        <button type="button" data-remove class="rounded-full border-2 border-slate-200 px-3 text-sm font-bold text-slate-600 hover:bg-slate-100" aria-label="Remove item">&times;</button>
                    </div>
                </template>
            </section>
        @endunless

        <div class="flex flex-wrap items-center gap-3">
            <button type="submit" class="hover-lift rounded-full bg-sky-600 px-6 py-2.5 text-sm font-extrabold text-white hover:bg-sky-700">
                {{ $editing ? 'Save changes' : 'Create shipment' }}
            </button>
            <a href="{{ $editing ? route('shipments.show', $shipment) : route('shipments.index') }}" class="rounded-full border-2 border-slate-200 px-6 py-2.5 text-sm font-bold text-slate-700 hover:bg-slate-100">Cancel</a>
        </div>
    </form>

    @unless ($editing)
        <script>
            (function () {
                var list = document.getElementById('item-rows');
                var template = document.getElementById('item-template');
                var add = document.getElementById('item-add');
                if (!list || !template || !add) return;

                var next = list.children.length;

                function bind(row) {
                    var remove = row.querySelector('[data-remove]');
                    if (remove) {
                        remove.addEventListener('click', function () {
                            if (list.children.length > 1) row.remove();
                        });
                    }
                }

                Array.prototype.forEach.call(list.children, bind);

                add.addEventListener('click', function () {
                    var holder = document.createElement('div');
                    holder.innerHTML = template.innerHTML.replace(/__INDEX__/g, String(next++)).trim();
                    var row = holder.firstElementChild;
                    list.appendChild(row);
                    bind(row);
                });
            })();
        </script>
    @endunless
@endsection
