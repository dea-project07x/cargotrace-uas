@extends('layouts.app')

@section('title', __('Dashboard'))

@section('content')
    @php
        $k = $stats['kpis'];
        $card = 'rounded-2xl border-2 border-slate-200 bg-white p-4';
        $inputClass = 'block w-full rounded-xl border-2 border-slate-200 bg-white px-3 py-2 text-sm focus:border-sky-400 focus:outline-none focus:ring-2 focus:ring-sky-200';
        $ghost = 'rounded-full border-2 border-slate-200 bg-white px-3 py-1 text-xs font-bold text-slate-700 hover:bg-slate-100';
        $label = fn (?string $v) => ucwords(strtolower(str_replace('_', ' ', (string) $v)));
    @endphp

    <div id="dashboard"
         data-stats="{{ json_encode($stats) }}"
         data-weather-url="{{ route('dashboard.weather') }}">

        {{-- Header --}}
        <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <x-kawaii.box class="kawaii-bob h-16 w-16" />
                <div>
                    <h1 class="text-2xl font-extrabold text-slate-900">{{ __('Global Intelligence Dashboard') }}</h1>
                    <p class="text-sm text-slate-500">
                        {{ __('Every number below is read from the database') }}
                        @if (auth()->user()->isCustomer()) {{ __('for your shipments') }} @endif
                        &middot; {{ __('updated') }} {{ \Carbon\Carbon::parse($stats['generated_at'])->format('d M Y, H:i') }}
                    </p>
                </div>
            </div>
            <span id="weather-status" class="inline-flex items-center whitespace-nowrap rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-slate-600 ring-1 ring-inset ring-slate-500/20">{{ __('Weather: loading...') }}</span>
        </div>

        {{-- KPIs --}}
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
            <x-stat-card :label="__('Total shipments')" :value="$k['total']" :caption="$k['active'].' '.__('still active')" icon="box" :delay="0" />
            <x-stat-card :label="__('In transit')" :value="$k['in_transit']" :caption="__('On their way')" icon="pumpkin" :delay="60" />
            <x-stat-card :label="__('Delivered')" :value="$k['delivered']" :caption="__('Arrived safely')" icon="leaf" :delay="120" />
            <x-stat-card :label="__('Delayed now')" :value="$k['delayed']" :caption="__('Active and behind schedule')" icon="cloud" :delay="180" />
            <x-stat-card :label="__('Open exceptions')" :value="$k['open_exceptions']" :caption="__('Need follow-up')" icon="acorn" :delay="240" />
        </div>
        <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
            <x-stat-card :label="__('Delay rate')" :value="$k['delay_rate']" :decimals="1" suffix="%" :caption="__('Of non-cancelled shipments')" icon="cloud" :delay="300" />
            <x-stat-card :label="__('Exception rate')" :value="$k['exception_rate']" :decimals="1" suffix="%" :caption="__('Shipments with an exception')" icon="acorn" :delay="360" />
            <x-stat-card :label="__('On-time delivery')" :value="$k['on_time_rate']" :decimals="1" suffix="%" :caption="__('Of delivered shipments')" icon="sun" :delay="420" />
            <x-stat-card :label="__('Avg delay')" :value="$k['avg_delay_hours']" :decimals="1" suffix=" h" :caption="__('Across delayed shipments')" icon="pumpkin" :delay="480" />
            <x-stat-card :label="__('Avg resolution')" :value="$k['avg_resolution_hours']" :decimals="1" suffix=" h" :caption="__('Exception detected to resolved')" icon="leaf" :delay="540" />
        </div>

        {{-- Global intelligence map --}}
        <section class="{{ $card }} mt-6">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-extrabold text-slate-900">{{ __('Global intelligence map') }}</h2>
                    <p class="text-xs text-slate-500">{{ $k['ports'] }} {{ __('ports') }} &middot; {{ __('switch the view with the tabs') }}</p>
                </div>
                <div id="map-tabs" role="group" aria-label="{{ __('Map view') }}" class="flex flex-wrap gap-1.5">
                    <button type="button" data-tab="status" class="rounded-full px-3 py-1.5 text-xs font-bold">{{ __('Shipment status') }}</button>
                    <button type="button" data-tab="delay" class="rounded-full px-3 py-1.5 text-xs font-bold">{{ __('Delay status') }}</button>
                    <button type="button" data-tab="weather" class="rounded-full px-3 py-1.5 text-xs font-bold">{{ __('Live weather') }}</button>
                    <button type="button" data-tab="ports" class="rounded-full px-3 py-1.5 text-xs font-bold">{{ __('Port distribution') }}</button>
                </div>
            </div>

            <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_18rem]">
                <div>
                    <div id="dash-map" role="region" aria-label="{{ __('World map') }}" class="relative z-0 h-[24rem] w-full overflow-hidden rounded-xl border-2 border-slate-200 lg:h-[30rem]"></div>
                    <div class="mt-2 flex flex-wrap items-center justify-between gap-2">
                        <div id="map-legend" class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-500"></div>
                        <button id="map-world" type="button" class="{{ $ghost }}">{{ __('World view') }}</button>
                    </div>
                    <p id="weather-note" class="mt-2 hidden rounded-xl bg-slate-100 px-3 py-2 text-xs text-slate-600">
                        {{ __('Weather shows the current conditions at each port as operational context only. It is not a prediction of delays.') }}
                    </p>
                </div>

                <aside class="flex max-h-[30rem] flex-col rounded-xl border-2 border-slate-200">
                    <div class="space-y-2 border-b-2 border-slate-200 p-3">
                        <label for="port-search" class="text-xs font-bold uppercase tracking-wide text-slate-500">{{ __('Search port') }}</label>
                        <input id="port-search" type="search" placeholder="{{ __('Name, code or city') }}" class="{{ $inputClass }}">
                        <p id="port-count" class="text-xs text-slate-500"></p>
                    </div>
                    <ul id="port-list" class="min-h-0 flex-1 divide-y divide-slate-100 overflow-y-auto"></ul>
                </aside>
            </div>
        </section>

        {{-- Charts --}}
        <div class="mt-6 grid gap-4 lg:grid-cols-3">
            <section class="{{ $card }}">
                <h2 class="mb-3 text-base font-extrabold text-slate-900">{{ __('Shipments by status') }}</h2>
                <div class="relative h-64">
                    <canvas id="chart-status" aria-label="{{ __('Shipments by status') }}" role="img"></canvas>
                    <div id="chart-status-empty" class="absolute inset-0 hidden flex-col items-center justify-center text-sm text-slate-500">{{ __('No shipments yet') }}</div>
                </div>
            </section>
            <section class="{{ $card }}">
                <h2 class="mb-3 text-base font-extrabold text-slate-900">{{ __('Delay status') }}</h2>
                <div class="relative h-64">
                    <canvas id="chart-delay" aria-label="{{ __('Shipments by delay status') }}" role="img"></canvas>
                    <div id="chart-delay-empty" class="absolute inset-0 hidden flex-col items-center justify-center text-sm text-slate-500">{{ __('No shipments yet') }}</div>
                </div>
            </section>
            <section class="{{ $card }}">
                <h2 class="mb-3 text-base font-extrabold text-slate-900">{{ __('Shipments by carrier') }}</h2>
                <div class="relative h-64">
                    <canvas id="chart-carriers" aria-label="{{ __('Shipments by carrier') }}" role="img"></canvas>
                    <div id="chart-carriers-empty" class="absolute inset-0 hidden flex-col items-center justify-center text-sm text-slate-500">{{ __('No shipments yet') }}</div>
                </div>
            </section>
            <section class="{{ $card }} lg:col-span-2">
                <h2 class="mb-1 text-base font-extrabold text-slate-900">{{ __('Expected arrivals') }}</h2>
                <p class="mb-3 text-xs text-slate-500">{{ __('Shipments due per day, 7 days back to 14 days ahead') }}</p>
                <div class="relative h-64">
                    <canvas id="chart-arrivals" aria-label="{{ __('Expected arrivals per day') }}" role="img"></canvas>
                    <div id="chart-arrivals-empty" class="absolute inset-0 hidden flex-col items-center justify-center text-sm text-slate-500">{{ __('No arrivals in this period') }}</div>
                </div>
            </section>
            <section class="{{ $card }}">
                <h2 class="mb-3 text-base font-extrabold text-slate-900">{{ __('Exceptions by type') }}</h2>
                <div class="relative h-64">
                    <canvas id="chart-exceptions" aria-label="{{ __('Exceptions by type') }}" role="img"></canvas>
                    <div id="chart-exceptions-empty" class="absolute inset-0 hidden flex-col items-center justify-center text-sm text-slate-500">
                        <x-kawaii.leaf class="mb-2 h-10 w-10 text-green-600" />
                        {{ __('No exceptions. Smooth sailing!') }}
                    </div>
                </div>
            </section>
        </div>

        {{-- Needs attention --}}
        <section class="{{ $card }} mt-6">
            <h2 class="mb-3 text-base font-extrabold text-slate-900">{{ __('Needs attention') }}</h2>
            @if (count($stats['attention']) === 0)
                <div class="flex items-center gap-3 text-sm text-slate-500">
                    <x-kawaii.sun class="h-12 w-12" />
                    {{ __('Nothing is delayed or blocked right now.') }}
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="text-left text-xs font-bold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="py-2 pe-4">{{ __('Shipment') }}</th>
                                <th class="py-2 pe-4">{{ __('Route') }}</th>
                                <th class="py-2 pe-4">{{ __('Status') }}</th>
                                <th class="py-2 pe-4">{{ __('Delay') }}</th>
                                <th class="py-2 pe-4">{{ __('Open exceptions') }}</th>
                                <th class="py-2">{{ __('ETA') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($stats['attention'] as $row)
                                <tr>
                                    <td class="py-2 pe-4"><a href="{{ $row['url'] }}" class="font-bold text-sky-700 hover:underline">{{ $row['number'] }}</a></td>
                                    <td class="py-2 pe-4">{{ $row['route'] }}</td>
                                    <td class="py-2 pe-4"><x-status-badge :status="$row['status']" /></td>
                                    <td class="py-2 pe-4">
                                        @if ($row['is_delayed'])
                                            {{ $label($row['delay_severity']) }} &middot; {{ intdiv($row['delay_minutes'], 60) }} h {{ $row['delay_minutes'] % 60 }} min
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td class="py-2 pe-4">{{ $row['open_exceptions'] }}</td>
                                    <td class="py-2">{{ $row['eta'] ?? '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        {{-- Weather lists --}}
        <p id="weather-error" class="mt-6 hidden rounded-2xl border border-orange-200 bg-orange-50 px-4 py-3 text-sm text-orange-900" role="alert"></p>

        <div class="mt-6 grid gap-4 lg:grid-cols-2">
            <section class="{{ $card }}">
                <div class="mb-3 flex items-center gap-3">
                    <x-kawaii.cloud class="kawaii-bob h-14 w-14 text-slate-400" />
                    <div>
                        <h2 class="text-base font-extrabold text-slate-900">{{ __('Roughest weather ports') }}</h2>
                        <p class="text-xs text-slate-500">{{ __('Top 12 by current weather severity') }}</p>
                    </div>
                </div>
                <ol id="top-rough" class="space-y-2" aria-live="polite">
                    @for ($i = 0; $i < 4; $i++)
                        <li class="h-14 animate-pulse rounded-xl bg-slate-100"></li>
                    @endfor
                </ol>
            </section>

            <section class="{{ $card }}">
                <div class="mb-3 flex items-center gap-3">
                    <x-kawaii.sun class="h-14 w-14" />
                    <div>
                        <h2 class="text-base font-extrabold text-slate-900">{{ __('Calmest weather ports') }}</h2>
                        <p class="text-xs text-slate-500">{{ __('Top 12 with the gentlest conditions') }}</p>
                    </div>
                </div>
                <ol id="top-calm" class="space-y-2" aria-live="polite">
                    @for ($i = 0; $i < 4; $i++)
                        <li class="h-14 animate-pulse rounded-xl bg-slate-100"></li>
                    @endfor
                </ol>
            </section>
        </div>

        <p class="mt-3 text-xs text-slate-400">
            {{ __('Weather data:') }} <a href="https://open-meteo.com/" class="underline">Open-Meteo.com</a>. {{ __('Conditions are context for operators and are not used to predict delays.') }}
            <button id="weather-refresh" type="button" class="ms-2 {{ $ghost }}">{{ __('Refresh weather') }}</button>
        </p>
    </div>

    <noscript><p class="mt-4 text-sm text-slate-500">Enable JavaScript to see the charts and the map.</p></noscript>

    @vite(['resources/js/dashboard.js'])
@endsection
