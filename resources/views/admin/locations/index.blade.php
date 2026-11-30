@extends('layouts.app')

@section('title', 'Admin · Locations')

@section('content')
    @php
        $input = 'block w-full rounded-xl border-2 border-slate-200 bg-white px-3 py-2 text-sm focus:border-sky-400 focus:outline-none focus:ring-2 focus:ring-sky-200';
        $label = 'mb-1 block text-xs font-bold uppercase tracking-wide text-slate-500';
    @endphp

    @include('admin._nav', [
        'heading' => 'Manage locations (ports)',
        'subtitle' => 'Ports and hubs used as shipment origins, destinations, and tracking stops.',
    ])

    <div class="grid gap-6 lg:grid-cols-[22rem_minmax(0,1fr)]">
        <section class="self-start rounded-2xl border-2 border-slate-200 bg-white p-5">
            <h2 class="mb-4 text-base font-extrabold text-slate-900">Add location</h2>
            <form method="POST" action="{{ route('admin.locations.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="name" class="{{ $label }}">Port / location name</label>
                    <input id="name" name="name" type="text" maxlength="255" required value="{{ old('name') }}" placeholder="e.g. Tanjung Priok Port" class="{{ $input }}">
                    @error('name') <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="code" class="{{ $label }}">Code (UN/LOCODE)</label>
                        <input id="code" name="code" type="text" maxlength="10" required value="{{ old('code') }}" placeholder="IDJKT" class="{{ $input }} uppercase">
                        @error('code') <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="country_code" class="{{ $label }}">Country (ISO 2)</label>
                        <input id="country_code" name="country_code" type="text" maxlength="2" required value="{{ old('country_code') }}" placeholder="ID" class="{{ $input }} uppercase">
                        @error('country_code') <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label for="city" class="{{ $label }}">City</label>
                    <input id="city" name="city" type="text" maxlength="255" required value="{{ old('city') }}" placeholder="Jakarta" class="{{ $input }}">
                    @error('city') <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="latitude" class="{{ $label }}">Latitude</label>
                        <input id="latitude" name="latitude" type="number" step="0.0001" min="-90" max="90" required value="{{ old('latitude') }}" placeholder="-6.1067" class="{{ $input }}">
                        @error('latitude') <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="longitude" class="{{ $label }}">Longitude</label>
                        <input id="longitude" name="longitude" type="number" step="0.0001" min="-180" max="180" required value="{{ old('longitude') }}" placeholder="106.8800" class="{{ $input }}">
                        @error('longitude') <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                <button type="submit" class="hover-lift w-full rounded-full bg-sky-600 px-5 py-2.5 text-sm font-extrabold text-white hover:bg-sky-700">
                    Create location
                </button>
            </form>
        </section>

        <section class="space-y-4">
            <form method="GET" action="{{ route('admin.locations.index') }}" class="flex flex-wrap items-center gap-2 rounded-2xl border-2 border-slate-200 bg-white p-3">
                <input type="text" name="search" value="{{ $search }}" placeholder="Search port name, code, city, or country..." class="{{ $input }} flex-1">
                <button type="submit" class="rounded-full bg-sky-600 px-4 py-2 text-sm font-extrabold text-white hover:bg-sky-700">Search</button>
                @if ($search !== '')
                    <a href="{{ route('admin.locations.index') }}" class="rounded-full border-2 border-slate-200 px-4 py-2 text-sm font-bold text-slate-700 hover:bg-slate-100">Reset</a>
                @endif
            </form>

            <div class="overflow-x-auto rounded-2xl border-2 border-slate-200 bg-white">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-100 text-left text-xs font-bold uppercase tracking-wide text-slate-600">
                        <tr>
                            <th class="px-4 py-3">Port / Location</th>
                            <th class="px-4 py-3">Code</th>
                            <th class="px-4 py-3">City / Country</th>
                            <th class="px-4 py-3">Coordinates</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($locations as $location)
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3 font-bold text-slate-900">{{ $location->name }}</td>
                                <td class="px-4 py-3 font-mono text-xs font-bold text-slate-600">{{ $location->code }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $location->city }}, {{ $location->country_code }}</td>
                                <td class="px-4 py-3 font-mono text-xs text-slate-500">
                                    {{ number_format($location->latitude, 4) }}, {{ number_format($location->longitude, 4) }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <a href="{{ route('admin.locations.edit', $location) }}" class="rounded-full border-2 border-slate-200 px-3 py-1 text-xs font-bold text-slate-700 hover:bg-slate-100">Edit</a>
                                        <form method="POST" action="{{ route('admin.locations.destroy', $location) }}" onsubmit="return confirm('Delete location {{ addslashes($location->name) }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-full border-2 border-red-200 px-3 py-1 text-xs font-bold text-red-700 hover:bg-red-50">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-slate-500">No locations found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($locations->hasPages())
                <div>{{ $locations->links() }}</div>
            @endif
        </section>
    </div>
@endsection
