@extends('layouts.app')

@section('title', 'Audit log')

@section('content')
    @php
        $input = 'block w-full rounded-xl border-2 border-slate-200 bg-white px-3 py-2 text-sm focus:border-sky-400 focus:outline-none focus:ring-2 focus:ring-sky-200';
        $label = 'mb-1 block text-xs font-bold uppercase tracking-wide text-slate-500';
        $pretty = fn ($values) => json_encode($values, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    @endphp

    <div class="mb-6 flex items-center gap-3">
        <x-kawaii.leaf class="kawaii-bob h-12 w-12 text-green-600" />
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900">Audit log</h1>
            <p class="text-sm text-slate-500">{{ $logs->total() }} recorded actions. Entries cannot be edited or deleted from the application.</p>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.audit-logs.index') }}" class="mb-6 grid gap-3 rounded-2xl border-2 border-slate-200 bg-white p-4 sm:grid-cols-2 lg:grid-cols-5">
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
            <label for="user_id" class="{{ $label }}">Performed by</label>
            <select id="user_id" name="user_id" class="{{ $input }}">
                <option value="">Anyone</option>
                @foreach ($users as $user)
                    <option value="{{ $user->id }}" @selected((string) ($filters['user_id'] ?? '') === (string) $user->id)>{{ $user->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="from" class="{{ $label }}">From</label>
            <input id="from" type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="{{ $input }}">
        </div>
        <div>
            <label for="to" class="{{ $label }}">Until</label>
            <input id="to" type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="{{ $input }}">
        </div>
        <div class="flex gap-2 sm:col-span-2 lg:col-span-5">
            <button type="submit" class="hover-lift rounded-full bg-sky-600 px-5 py-2 text-sm font-extrabold text-white hover:bg-sky-700">Apply filters</button>
            <a href="{{ route('admin.audit-logs.index') }}" class="rounded-full border-2 border-slate-200 px-5 py-2 text-sm font-bold text-slate-700 hover:bg-slate-100">Reset</a>
        </div>
    </form>

    <div class="overflow-x-auto rounded-2xl border-2 border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-100 text-left text-xs font-bold uppercase tracking-wide text-slate-600">
                <tr>
                    <th class="px-4 py-3">When</th>
                    <th class="px-4 py-3">Who</th>
                    <th class="px-4 py-3">Action</th>
                    <th class="px-4 py-3">Entity</th>
                    <th class="px-4 py-3">Details</th>
                    <th class="px-4 py-3">IP</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 align-top">
                @forelse ($logs as $log)
                    <tr class="hover:bg-slate-50">
                        <td class="whitespace-nowrap px-4 py-3 text-slate-600">{{ $log->created_at->format('d M Y, H:i:s') }}</td>
                        <td class="px-4 py-3">{{ $log->user?->name ?? 'System' }}</td>
                        <td class="px-4 py-3"><span class="rounded-full bg-sky-50 px-2 py-0.5 text-xs font-bold text-sky-800 ring-1 ring-inset ring-sky-600/20">{{ $log->action }}</span></td>
                        <td class="whitespace-nowrap px-4 py-3">{{ $log->entity_type }} #{{ $log->entity_id }}</td>
                        <td class="px-4 py-3">
                            @if ($log->old_values || $log->new_values)
                                <details>
                                    <summary class="cursor-pointer text-xs font-bold text-sky-700">View values</summary>
                                    @if ($log->old_values)
                                        <p class="mt-2 text-xs font-bold text-slate-500">Before</p>
                                        <pre class="max-w-md overflow-x-auto rounded-lg bg-slate-100 p-2 text-xs text-slate-700">{{ $pretty($log->old_values) }}</pre>
                                    @endif
                                    @if ($log->new_values)
                                        <p class="mt-2 text-xs font-bold text-slate-500">After</p>
                                        <pre class="max-w-md overflow-x-auto rounded-lg bg-slate-100 p-2 text-xs text-slate-700">{{ $pretty($log->new_values) }}</pre>
                                    @endif
                                </details>
                            @else
                                <span class="text-slate-400">-</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 text-xs text-slate-500">{{ $log->ip_address ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-10 text-center text-slate-500">No entries match your filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $logs->links() }}</div>
@endsection
