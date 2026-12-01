@extends('layouts.app')

@section('title', 'Carriers')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <x-kawaii.box class="kawaii-bob h-14 w-14" />
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900">Carriers</h1>
                <p class="text-sm text-slate-500">{{ $carriers->total() }} carriers</p>
            </div>
        </div>
        <a href="{{ route('admin.carriers.create') }}" class="hover-lift rounded-full bg-sky-600 px-5 py-2.5 text-sm font-extrabold text-white hover:bg-sky-700">New carrier</a>
    </div>

    @php
        $input = 'rounded-xl border-2 border-slate-200 bg-white px-3 py-2 text-sm focus:border-sky-400 focus:outline-none focus:ring-2 focus:ring-sky-200';
    @endphp

    <form method="GET" action="{{ route('admin.carriers.index') }}" class="mb-4 flex flex-wrap gap-2 rounded-2xl border-2 border-slate-200 bg-white p-3">
        <label for="search" class="sr-only">Search carriers</label>
        <input id="search" name="search" type="search" value="{{ $filters['search'] ?? '' }}" placeholder="Name, code or email" class="min-w-0 flex-1 {{ $input }}">

        <label for="status" class="sr-only">Status</label>
        <select id="status" name="status" class="{{ $input }}">
            <option value="">All statuses</option>
            <option value="active" @selected(($filters['status'] ?? '') === 'active')>Active</option>
            <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Inactive</option>
        </select>

        <button type="submit" class="rounded-full bg-sky-600 px-5 py-2 text-sm font-extrabold text-white hover:bg-sky-700">Filter</button>
        <a href="{{ route('admin.carriers.index') }}" class="rounded-full border-2 border-slate-200 px-5 py-2 text-sm font-bold text-slate-700 hover:bg-slate-100">Reset</a>
    </form>

    <div class="overflow-x-auto rounded-2xl border-2 border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-100 text-left text-xs font-bold uppercase tracking-wide text-slate-600">
                <tr>
                    <th class="px-4 py-3">Name</th>
                    <th class="px-4 py-3">Code</th>
                    <th class="px-4 py-3">Contact</th>
                    <th class="px-4 py-3">Shipments</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3"><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($carriers as $carrier)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-bold text-slate-800">{{ $carrier->name }}</td>
                        <td class="px-4 py-3">{{ $carrier->code }}</td>
                        <td class="px-4 py-3">{{ $carrier->contact_email ?? '-' }}</td>
                        <td class="px-4 py-3">{{ $carrier->shipments_count }}</td>
                        <td class="px-4 py-3">
                            <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-bold ring-1 ring-inset {{ $carrier->is_active ? 'bg-green-50 text-green-700 ring-green-600/20' : 'bg-gray-100 text-gray-600 ring-gray-500/20' }}">
                                {{ $carrier->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 text-right">
                            <a href="{{ route('admin.carriers.edit', $carrier) }}" class="font-bold text-sky-700 hover:underline">Edit</a>
                            @if ($carrier->shipments_count === 0)
                                <form method="POST" action="{{ route('admin.carriers.destroy', $carrier) }}" class="ms-3 inline" onsubmit="return confirm('Delete carrier {{ $carrier->name }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="font-bold text-red-600 hover:underline">Delete</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-10 text-center text-slate-500">No carriers yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $carriers->links() }}</div>
@endsection
