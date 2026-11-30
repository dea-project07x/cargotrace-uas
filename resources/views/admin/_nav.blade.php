@php
    $tab = fn (string $pattern) => request()->routeIs($pattern)
        ? 'bg-sky-600 text-white shadow-sm'
        : 'border-2 border-slate-200 bg-white text-slate-700 hover:bg-slate-100';
@endphp

<div class="mb-6 flex flex-wrap items-center justify-between gap-4">
    <div class="flex items-center gap-3">
        <x-kawaii.box class="kawaii-bob h-14 w-14" />
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900">{{ $heading }}</h1>
            <p class="text-sm text-slate-500">{{ $subtitle }}</p>
        </div>
    </div>

    <nav class="flex flex-wrap items-center gap-2 text-sm" aria-label="Admin sections">
        <a href="{{ route('admin.carriers.index') }}" class="rounded-full px-4 py-2 font-bold {{ $tab('admin.carriers.*') }}">Carriers</a>
        <a href="{{ route('admin.locations.index') }}" class="rounded-full px-4 py-2 font-bold {{ $tab('admin.locations.*') }}">Locations</a>
        <a href="{{ route('admin.users.index') }}" class="rounded-full px-4 py-2 font-bold {{ $tab('admin.users.*') }}">Users</a>
        <a href="{{ route('admin.audit-logs.index') }}" class="rounded-full px-4 py-2 font-bold {{ $tab('admin.audit-logs.*') }}">Audit log</a>
    </nav>
</div>
