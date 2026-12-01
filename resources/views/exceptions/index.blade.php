@extends('layouts.app')

@section('title', __('Exceptions'))

@section('content')
    @php
        $input = 'block w-full rounded-xl border-2 border-slate-200 bg-white px-3 py-2 text-sm focus:border-sky-400 focus:outline-none focus:ring-2 focus:ring-sky-200';
        $label = 'mb-1 block text-xs font-bold uppercase tracking-wide text-slate-500';
        $formatEnum = fn (string $value) => ucwords(strtolower(str_replace('_', ' ', $value)));
        $statusBadge = [
            'OPEN' => 'bg-red-50 text-red-700 ring-red-600/20',
            'INVESTIGATING' => 'bg-amber-50 text-amber-800 ring-amber-600/20',
            'RESOLVED' => 'bg-green-50 text-green-700 ring-green-600/20',
        ];
        $severityBadge = [
            'LOW' => 'bg-slate-100 text-slate-700 ring-slate-500/20',
            'MEDIUM' => 'bg-amber-50 text-amber-800 ring-amber-600/20',
            'HIGH' => 'bg-red-100 text-red-800 ring-red-600/30',
        ];
    @endphp

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <x-kawaii.pumpkin class="kawaii-bob h-14 w-14" />
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900">{{ __('Exceptions') }}</h1>
                <p class="text-sm text-slate-500">{{ $exceptions->total() }} {{ __('reported shipment exceptions') }}</p>
            </div>
        </div>
    </div>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-2xl border-2 border-slate-200 bg-white p-4">
            <p class="text-xs font-bold uppercase tracking-wide text-red-600">{{ __('Open') }}</p>
            <p class="mt-1 text-2xl font-extrabold text-slate-900">{{ $summary['open'] }}</p>
        </div>
        <div class="rounded-2xl border-2 border-slate-200 bg-white p-4">
            <p class="text-xs font-bold uppercase tracking-wide text-amber-600">{{ __('Investigating') }}</p>
            <p class="mt-1 text-2xl font-extrabold text-slate-900">{{ $summary['investigating'] }}</p>
        </div>
        <div class="rounded-2xl border-2 border-slate-200 bg-white p-4">
            <p class="text-xs font-bold uppercase tracking-wide text-green-600">{{ __('Resolved') }}</p>
            <p class="mt-1 text-2xl font-extrabold text-slate-900">{{ $summary['resolved'] }}</p>
        </div>
        <div class="rounded-2xl border-2 border-slate-200 bg-white p-4">
            <p class="text-xs font-bold uppercase tracking-wide text-orange-600">{{ __('High severity active') }}</p>
            <p class="mt-1 text-2xl font-extrabold text-slate-900">{{ $summary['urgent'] }}</p>
        </div>
    </div>

    <form method="GET" action="{{ route('exceptions.index') }}" class="mb-6 grid gap-3 rounded-2xl border-2 border-slate-200 bg-white p-4 sm:grid-cols-2 lg:grid-cols-5">
        <div class="lg:col-span-2">
            <label for="search" class="{{ $label }}">{{ __('Search') }}</label>
            <input id="search" name="search" type="search" value="{{ $filters['search'] ?? '' }}" placeholder="{{ __('Shipment number or description') }}" class="{{ $input }}">
        </div>
        <div>
            <label for="status" class="{{ $label }}">{{ __('Status') }}</label>
            <select id="status" name="status" class="{{ $input }}">
                <option value="">{{ __('All statuses') }}</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $formatEnum($status->value) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="severity" class="{{ $label }}">{{ __('Severity') }}</label>
            <select id="severity" name="severity" class="{{ $input }}">
                <option value="">{{ __('All severities') }}</option>
                @foreach ($severities as $severity)
                    <option value="{{ $severity->value }}" @selected(($filters['severity'] ?? '') === $severity->value)>{{ $formatEnum($severity->value) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="type" class="{{ $label }}">{{ __('Type') }}</label>
            <select id="type" name="type" class="{{ $input }}">
                <option value="">{{ __('All types') }}</option>
                @foreach ($types as $type)
                    <option value="{{ $type->value }}" @selected(($filters['type'] ?? '') === $type->value)>{{ $formatEnum($type->value) }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex gap-2 sm:col-span-2 lg:col-span-5">
            <button type="submit" class="hover-lift rounded-full bg-sky-600 px-5 py-2 text-sm font-extrabold text-white hover:bg-sky-700">{{ __('Apply filters') }}</button>
            <a href="{{ route('exceptions.index') }}" class="rounded-full border-2 border-slate-200 px-5 py-2 text-sm font-bold text-slate-700 hover:bg-slate-100">{{ __('Reset') }}</a>
        </div>
    </form>

    <div class="space-y-4">
        @forelse ($exceptions as $exception)
            <article class="rounded-2xl border-2 border-slate-200 bg-white p-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <a href="{{ route('shipments.show', $exception->shipment_id) }}" class="text-base font-extrabold text-sky-700 hover:underline">
                            {{ $exception->shipment->shipment_number }}
                        </a>
                        <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-bold text-slate-700">
                            {{ $formatEnum($exception->type->value) }}
                        </span>
                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-bold ring-1 ring-inset {{ $severityBadge[$exception->severity->value] ?? '' }}">
                            {{ $formatEnum($exception->severity->value) }}
                        </span>
                    </div>
                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-bold ring-1 ring-inset {{ $statusBadge[$exception->status->value] ?? '' }}">
                        {{ $formatEnum($exception->status->value) }}
                    </span>
                </div>

                <p class="mt-2 text-sm text-slate-700">{{ $exception->description }}</p>

                <p class="mt-2 text-xs text-slate-400">
                    Reported by {{ $exception->reporter?->name ?? 'System' }}
                    &middot; Detected {{ $exception->detected_at->format('d M Y, H:i') }}
                    @if ($exception->resolved_at)
                        &middot; Resolved {{ $exception->resolved_at->format('d M Y, H:i') }}
                    @endif
                </p>

                @if ($exception->resolution_notes)
                    <p class="mt-2 rounded-xl bg-green-50 px-3 py-2 text-xs text-green-800">
                        <span class="font-bold">Resolution:</span> {{ $exception->resolution_notes }}
                    </p>
                @endif

                @if ($canManage && $exception->status->value !== 'RESOLVED')
                    <div class="mt-4 flex flex-wrap items-start gap-2 border-t-2 border-slate-100 pt-3">
                        @if ($exception->status->value === 'OPEN')
                            <form method="POST" action="{{ route('exceptions.update', $exception) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="INVESTIGATING">
                                <input type="hidden" name="redirect_to" value="index">
                                <button type="submit" class="rounded-full border-2 border-slate-200 px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-100">{{ __('Start investigating') }}</button>
                            </form>
                        @endif

                        <form method="POST" action="{{ route('exceptions.update', $exception) }}" class="flex min-w-0 flex-1 flex-wrap items-start gap-2">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="RESOLVED">
                            <input type="hidden" name="redirect_to" value="index">
                            <label class="sr-only" for="notes-{{ $exception->id }}">{{ __('Resolution notes') }}</label>
                            <input id="notes-{{ $exception->id }}" name="resolution_notes" type="text" required maxlength="2000" placeholder="{{ __('Resolution notes') }}" class="min-w-0 flex-1 rounded-xl border-2 border-slate-200 bg-white px-3 py-1.5 text-sm focus:border-sky-400 focus:outline-none focus:ring-2 focus:ring-sky-200">
                            <button type="submit" class="rounded-full bg-sky-600 px-4 py-2 text-xs font-extrabold text-white hover:bg-sky-700">{{ __('Resolve') }}</button>
                        </form>
                    </div>
                @endif
            </article>
        @empty
            <div class="flex items-center justify-center gap-3 rounded-2xl border-2 border-slate-200 bg-white p-10 text-sm text-slate-500">
                <x-kawaii.leaf class="h-8 w-8 text-green-600" />
                {{ __('No exceptions match your filters.') }}
            </div>
        @endforelse
    </div>

    <div class="mt-4">{{ $exceptions->links() }}</div>
@endsection
