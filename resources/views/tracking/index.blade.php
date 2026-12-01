@extends('layouts.app')

@section('title', __('Live tracking'))
@section('fullscreen', '1')

@section('content')
    @php
        $inputClass = 'block w-full rounded-xl border-2 border-slate-200 bg-white px-3 py-2 text-sm focus:border-sky-400 focus:outline-none focus:ring-2 focus:ring-sky-200';
        $ghostButton = 'rounded-full border-2 border-slate-200 bg-white px-3 py-1 text-xs font-bold text-slate-700 hover:bg-slate-100';
    @endphp

    {{-- Desktop: list | map | details side by side, so nothing ever covers the map. Mobile: everything stacks. --}}
    <div id="tracking-app" data-url="{{ route('tracking.data') }}"
         class="flex flex-col lg:h-[calc(100dvh-3.9rem)] lg:flex-row lg:overflow-hidden">

        {{-- Shipment list (left) --}}
        <aside id="track-panel"
               class="order-2 m-3 flex max-h-[32rem] flex-col overflow-hidden rounded-2xl border-2 border-slate-200 bg-white lg:order-1 lg:m-0 lg:flex lg:max-h-none lg:w-[22rem] lg:shrink-0 lg:rounded-none lg:border-0 lg:border-r-2">
            <div class="space-y-2 border-b-2 border-slate-200 p-3">
                <div class="flex items-center gap-2">
                    <x-kawaii.acorn class="kawaii-bob h-10 w-10 shrink-0" />
                    <div class="min-w-0 flex-1">
                        <h1 class="text-lg font-extrabold leading-tight text-slate-900">{{ __('Live tracking') }}</h1>
                        <p id="track-updated" class="truncate text-xs text-slate-500">{{ __('Loading...') }}</p>
                    </div>
                    <button id="track-refresh" type="button" class="{{ $ghostButton }}">{{ __('Refresh') }}</button>
                </div>

                <p id="track-error" class="hidden rounded-xl border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-800" role="alert"></p>

                <label for="track-search" class="sr-only">{{ __('Search shipments') }}</label>
                <input id="track-search" type="search" placeholder="{{ __('Search number, city, customer') }}" class="{{ $inputClass }}">

                <label for="track-status" class="sr-only">{{ __('Filter') }}</label>
                <select id="track-status" class="{{ $inputClass }}">
                    <option value="">{{ __('All shipments') }}</option>
                    <option value="ACTIVE">{{ __('Active (not delivered)') }}</option>
                    <option value="DELAYED">{{ __('Delayed only') }}</option>
                    <option value="CREATED">{{ __('Created') }}</option>
                    <option value="BOOKED">{{ __('Booked') }}</option>
                    <option value="PICKED_UP">{{ __('Picked up') }}</option>
                    <option value="IN_TRANSIT">{{ __('In transit') }}</option>
                    <option value="DELIVERED">{{ __('Delivered') }}</option>
                    <option value="CANCELLED">{{ __('Cancelled') }}</option>
                </select>

                <div class="flex items-center justify-between gap-2">
                    <p id="track-count" class="text-xs text-slate-500">{{ __('Loading...') }}</p>
                    <button id="track-world" type="button" class="{{ $ghostButton }}">{{ __('World view') }}</button>
                </div>

                <p class="text-xs text-slate-500">{{ __('Tap a shipment or a marker to follow its journey, then tap any step to jump there.') }}</p>
            </div>

            <ul id="track-list" class="min-h-0 flex-1 divide-y divide-slate-100 overflow-y-auto"></ul>

            <details class="border-t-2 border-slate-200 p-3 text-xs text-slate-600">
                <summary class="cursor-pointer font-bold text-slate-700">{{ __('Map legend') }}</summary>
                <div class="mt-2 grid grid-cols-2 gap-x-3 gap-y-1">
                    <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-slate-500"></span>Created</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-blue-500"></span>Booked</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-indigo-500"></span>Picked up</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-sky-600"></span>In transit</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-green-600"></span>Delivered</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-yellow-500"></span>Delayed (low)</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-orange-500"></span>Delayed (medium)</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-red-600"></span>Delayed (high)</span>
                </div>
                <p class="mt-2 text-slate-500">Use the layer button on the map for terrain, satellite and sea marks.</p>
            </details>
        </aside>

        {{-- Map (middle): fills all the space between the two columns --}}
        <div class="relative order-1 min-w-0 lg:order-2 lg:flex-1">
            <div id="tracking-map" role="region" aria-label="World map of all shipments"
                 class="relative z-0 h-[62dvh] w-full lg:absolute lg:inset-0 lg:h-full"></div>

            <button id="dock-toggle" type="button" aria-expanded="true"
                    class="absolute left-3 top-3 z-10 hidden rounded-full border-2 border-slate-200 bg-white/95 px-3 py-1.5 text-xs font-bold text-slate-700 shadow-md hover:bg-slate-100 lg:inline-flex">Hide list</button>
        </div>

        {{-- Shipment details (right): only shown while a shipment is selected --}}
        <div id="track-side" class="order-3 mx-3 mb-6 hidden lg:order-3 lg:mx-0 lg:mb-0 lg:w-[24rem] lg:shrink-0 lg:overflow-y-auto lg:border-l-2 lg:border-slate-200 lg:bg-white lg:p-4">
            <section id="track-detail" class="pop-in hidden rounded-2xl border-2 border-slate-200 bg-white p-4 lg:rounded-none lg:border-0 lg:p-0">
                <div class="mb-3 flex flex-wrap items-center gap-2">
                    <a id="d-number" href="#" class="text-lg font-extrabold text-sky-700 hover:underline"></a>
                    <span id="d-badges" class="flex items-center gap-2"></span>
                    <button id="track-close" type="button" aria-label="Close details"
                            class="ms-auto rounded-full border-2 border-slate-200 px-2.5 text-lg font-bold leading-7 text-slate-600 hover:bg-slate-100">&times;</button>
                </div>

                <p id="d-delay" class="mb-3 hidden rounded-xl border-2 border-orange-200 bg-orange-50 px-3 py-2 text-sm text-orange-900"></p>

                <dl class="grid gap-x-4 gap-y-3 text-sm sm:grid-cols-2 lg:grid-cols-1">
                    <div><dt class="text-slate-500">Route</dt><dd id="d-route" class="font-bold"></dd></div>
                    <div><dt class="text-slate-500">Carrier</dt><dd id="d-carrier" class="font-bold"></dd></div>
                    <div id="d-customer-row"><dt class="text-slate-500">Customer</dt><dd id="d-customer" class="font-bold"></dd></div>
                    <div><dt class="text-slate-500">Cargo</dt><dd id="d-cargo" class="font-bold"></dd></div>
                    <div><dt class="text-slate-500">Last position</dt><dd id="d-last" class="font-bold"></dd></div>
                    <div><dt class="text-slate-500">ETA</dt><dd id="d-eta" class="font-bold"></dd></div>
                </dl>

                <a id="d-link" href="#" class="mt-3 inline-block text-sm font-bold text-sky-700 hover:underline">Open full details &rarr;</a>

                <div class="mt-3 border-t-2 border-slate-200 pt-3">
                    <h3 class="text-sm font-extrabold text-slate-900">Journey steps</h3>
                    <p class="mb-2 text-xs text-slate-500">Tap a step and the map flies to it (newest first).</p>
                    <ol id="d-steps" class="max-h-56 space-y-1 overflow-y-auto"></ol>
                </div>

                <div id="replay" class="mt-3 hidden border-t-2 border-slate-200 pt-3">
                    <div class="flex items-center gap-3">
                        <button id="replay-play" type="button" class="w-20 rounded-full bg-sky-600 px-3 py-1.5 text-sm font-extrabold text-white hover:bg-sky-700">Play</button>
                        <label for="replay-slider" class="sr-only">Journey replay</label>
                        <input id="replay-slider" type="range" min="0" max="0" value="0" class="w-full accent-sky-600">
                    </div>
                    <p id="replay-info" class="mt-2 text-sm text-slate-600"></p>
                </div>
            </section>
        </div>
    </div>

    <noscript><p class="p-4 text-sm text-slate-500">Enable JavaScript to use the live map.</p></noscript>

    @vite(['resources/js/tracking-map.js'])
@endsection
