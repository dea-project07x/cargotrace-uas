@extends('layouts.app')

@section('title', 'Ports')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <x-kawaii.pumpkin class="kawaii-bob h-14 w-14" />
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900">Ports</h1>
                <p class="text-sm text-slate-500">{{ $locations->total() }} locations</p>
            </div>
        </div>
        <a href="{{ route('admin.locations.create') }}" class="hover-lift rounded-full bg-sky-600 px-5 py-2.5 text-sm font-extrabold text-white hover:bg-sky-700">New port</a>
    </div>

    <form method="GET" action="{{ route('admin.locations.index') }}" class="mb-4 flex flex-wrap gap-2 rounded-2xl border-2 border-slate-200 bg-white p-3">
        <label for="search" class="sr-only">Search ports</label>
        <input id="search" name="search" type="search" value="{{ $filters['search'] ?? '' }}" placeholder="Name, code or city"
               class="min-w-0 flex-1 rounded-xl border-2 border-slate-200 bg-white px-3 py-2 text-sm focus:border-sky-400 focus:outline-none focus:ring-2 focus:ring-sky-200">
        <button type="submit" class="rounded-full bg-sky-600 px-5 py-2 text-sm font-extrabold text-white hover:bg-sky-700">Search</button>
        <a href="{{ route('admin.locations.index') }}" class="rounded-full border-2 border-slate-200 px-5 py-2 text-sm font-bold text-slate-700 hover:bg-slate-100">Reset</a>
    </form>

    <div class="overflow-x-auto rounded-2xl border-2 border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-100 text-left text-xs font-bold uppercase tracking-wide text-slate-600">
                <tr>
                    <th class="px-4 py-3">Name</th>
                    <th class="px-4 py-3">Code</th>
                    <th class="px-4 py-3">City</th>
                    <th class="px-4 py-3">Country</th>
                    <th class="px-4 py-3">Coordinates</th>
                    <th class="px-4 py-3"><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($locations as $location)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-bold text-slate-800">{{ $location->name }}</td>
                        <td class="px-4 py-3">{{ $location->code }}</td>
                        <td class="px-4 py-3">{{ $location->city }}</td>
                        <td class="px-4 py-3">{{ $location->country_code }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-slate-500">{{ number_format($location->latitude, 4) }}, {{ number_format($location->longitude, 4) }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right">
                            <a href="{{ route('admin.locations.edit', $location) }}" class="font-bold text-sky-700 hover:underline">Edit</a>
                            <form method="POST" action="{{ route('admin.locations.destroy', $location) }}" class="ms-3 inline" onsubmit="return confirm('Delete port {{ $location->name }}?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="font-bold text-red-600 hover:underline">Delete</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-10 text-center text-slate-500">No ports match your search.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $locations->links() }}</div>
@endsection
