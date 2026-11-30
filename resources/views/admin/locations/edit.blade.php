@extends('layouts.app')

@section('title', 'Edit location · '.$location->code)

@section('content')
    @php
        $input = 'block w-full rounded-xl border-2 border-slate-200 bg-white px-3 py-2 text-sm focus:border-sky-400 focus:outline-none focus:ring-2 focus:ring-sky-200';
        $label = 'mb-1 block text-sm font-bold text-slate-700';
    @endphp

    <a href="{{ route('admin.locations.index') }}" class="text-sm font-bold text-sky-700 hover:underline">&larr; Back to locations</a>

    <div class="mb-6 mt-2 flex items-center gap-3">
        <x-kawaii.box class="kawaii-bob h-12 w-12" />
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900">Edit location</h1>
            <p class="text-sm text-slate-500">{{ $location->name }} ({{ $location->code }})</p>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.locations.update', $location) }}" class="max-w-xl space-y-4 rounded-2xl border-2 border-slate-200 bg-white p-6">
        @csrf
        @method('PUT')

        <div>
            <label for="name" class="{{ $label }}">Port / location name</label>
            <input id="name" name="name" type="text" maxlength="255" required value="{{ old('name', $location->name) }}" class="{{ $input }}">
            @error('name') <p class="mt-1 text-sm font-semibold text-red-600">{{ $message }}</p> @enderror
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="code" class="{{ $label }}">Code (UN/LOCODE)</label>
                <input id="code" name="code" type="text" maxlength="10" required value="{{ old('code', $location->code) }}" class="{{ $input }} uppercase">
                @error('code') <p class="mt-1 text-sm font-semibold text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="country_code" class="{{ $label }}">Country (ISO 2)</label>
                <input id="country_code" name="country_code" type="text" maxlength="2" required value="{{ old('country_code', $location->country_code) }}" class="{{ $input }} uppercase">
                @error('country_code') <p class="mt-1 text-sm font-semibold text-red-600">{{ $message }}</p> @enderror
            </div>
        </div>

        <div>
            <label for="city" class="{{ $label }}">City</label>
            <input id="city" name="city" type="text" maxlength="255" required value="{{ old('city', $location->city) }}" class="{{ $input }}">
            @error('city') <p class="mt-1 text-sm font-semibold text-red-600">{{ $message }}</p> @enderror
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="latitude" class="{{ $label }}">Latitude</label>
                <input id="latitude" name="latitude" type="number" step="0.0001" min="-90" max="90" required value="{{ old('latitude', $location->latitude) }}" class="{{ $input }}">
                @error('latitude') <p class="mt-1 text-sm font-semibold text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="longitude" class="{{ $label }}">Longitude</label>
                <input id="longitude" name="longitude" type="number" step="0.0001" min="-180" max="180" required value="{{ old('longitude', $location->longitude) }}" class="{{ $input }}">
                @error('longitude') <p class="mt-1 text-sm font-semibold text-red-600">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-3 pt-2">
            <button type="submit" class="hover-lift rounded-full bg-sky-600 px-6 py-2.5 text-sm font-extrabold text-white hover:bg-sky-700">Save changes</button>
            <a href="{{ route('admin.locations.index') }}" class="rounded-full border-2 border-slate-200 px-6 py-2.5 text-sm font-bold text-slate-700 hover:bg-slate-100">Cancel</a>
        </div>
    </form>
@endsection
