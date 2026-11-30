@extends('layouts.app')

@section('title', 'Admin · Audit log')

@section('content')
    @php
        $input = 'block w-full rounded-xl border-2 border-slate-200 bg-white px-3 py-2 text-sm focus:border-sky-400 focus:outline-none focus:ring-2 focus:ring-sky-200';
        $label = 'mb-1 block text-xs font-bold uppercase tracking-wide text-slate-500';
        $formatValues = function (?array $values): string {
            if (empty($values)) {
                return '-';
            }
            return collect($values)
                ->map(fn ($v, $k) => $k.': '.(is_bool($v) ? ($v ? 'true' : 'false') : (is_array($v) ? json_encode($v) : (string) $v)))
                ->implode(', ');
        };
    @endphp

    @include('admin._nav', [
        'heading' => 'Audit log',
        'subtitle' => 'Immutable trail of shipments, status transitions, exceptions, and reference data changes.',
    ])

    <form method="GET" action="{{ route('admin.audit-logs.index') }}"
          class="mb-6 grid gap-3 rounded-2xl border-2 border-slate-200 bg-white p-4 sm:grid-cols-2 lg:grid-cols-5">
        <div class="lg:col-span-2">
            <label for="search" class="{{ $label }}">Search</label>
            <input id="search" type="text" name="search" value="{{ $filters['search'] ?? '' }}"
                   placeholder="Action, entity, user, or IP" class="{{ $input }}">
        </div>

        <div>
            <label for="action" class="{{ $label }}">Action</label>
            <select id="action" name="action" class="{{ $input }}">
                <option value="">All actions</option>
                @foreach ($actions as $action)
                    <option value="{{ $action }}" @selected(($filters['action'] ?? '') === $action)>{{ $action }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="entity_type" class="{{ $label }}">Entity</label>
            <select id="entity_type" name="entity_type" class="{{ $input }}">
                <option value="">All entities</option>
                @foreach ($entityTypes as $type)
                    <option value="{{ $type }}" @selected(($filters['entity_type'] ?? '') === $type)>{{ $type }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="user_id" class="{{ $label }}">Actor</label>
            <select id="user_id" name="user_id" class="{{ $input }}">
                <option value="">All users</option>
                @foreach ($users as $actor)
                    <option value="{{ $actor->id }}" @selected((string) ($filters['user_id'] ?? '') === (string) $actor->id)>
                        {{ $actor->name }} ({{ $actor->role->value }})
                    </option>
                @endforeach
            </select>
        </div>

        <div class="flex items-center gap-2 sm:col-span-2 lg:col-span-5">
            <button type="submit" class="hover-lift rounded-full bg-sky-600 px-5 py-2 text-sm font-extrabold text-white hover:bg-sky-700">Apply filters</button>
            <a href="{{ route('admin.audit-logs.index') }}" class="rounded-full border-2 border-slate-200 px-5 py-2 text-sm font-bold text-slate-700 hover:bg-slate-100">Reset</a>
        </div>
    </form>

    <div class="overflow-x-auto rounded-2xl border-2 border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-100 text-left text-xs font-bold uppercase tracking-wide text-slate-600">
                <tr>
                    <th class="px-4 py-3">Timestamp</th>
                    <th class="px-4 py-3">Actor</th>
                    <th class="px-4 py-3">Action</th>
                    <th class="px-4 py-3">Entity</th>
                    <th class="px-4 py-3">Details</th>
                    <th class="px-4 py-3">IP</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($logs as $log)
                    <tr class="hover:bg-slate-50 align-top">
                        <td class="whitespace-nowrap px-4 py-3 text-xs text-slate-500">
                            {{ $log->created_at?->format('d M Y, H:i:s') }}
                        </td>
                        <td class="whitespace-nowrap px-4 py-3">
                            @if ($log->user)
                                <div class="font-bold text-slate-900">{{ $log->user->name }}</div>
                                <div class="text-xs text-slate-400">{{ $log->user->role->value }}</div>
                            @else
                                <span class="text-xs font-semibold text-slate-400">System</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-4 py-3">
                            <span class="rounded-full bg-sky-50 px-2.5 py-0.5 font-mono text-xs font-bold text-sky-800 ring-1 ring-inset ring-sky-600/20">
                                {{ $log->action }}
                            </span>
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 font-semibold text-slate-700">
                            {{ $log->entity_type }} <span class="text-slate-400">#{{ $log->entity_id }}</span>
                        </td>
                        <td class="max-w-md px-4 py-3 text-xs text-slate-600">
                            @if (!empty($log->old_values))
                                <div><span class="font-bold text-slate-500">From:</span> {{ $formatValues($log->old_values) }}</div>
                            @endif
                            @if (!empty($log->new_values))
                                <div><span class="font-bold text-slate-700">To:</span> {{ $formatValues($log->new_values) }}</div>
                            @endif
                            @if (empty($log->old_values) && empty($log->new_values))
                                <span class="text-slate-400">-</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-slate-400">
                            {{ $log->ip_address ?: '-' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-slate-500">No audit log entries found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($logs->hasPages())
        <div class="mt-6">
            {{ $logs->links() }}
        </div>
    @endif
@endsection
