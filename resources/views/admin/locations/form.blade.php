@extends('layouts.app')

@php $editing = $location !== null; @endphp

@section('title', $editing ? 'Edit port' : 'New port')

@section('content')
    <a href="{{ route('admin.locations.index') }}" class="text-sm font-bold text-sky-700 hover:underline">&larr; Back to ports</a>

    <div class="mb-6 mt-2 flex items-center gap-3">
        <x-kawaii.pumpkin class="kawaii-bob h-14 w-14" />
        <h1 class="text-2xl font-extrabold text-slate-900">{{ $editing ? 'Edit port' : 'New port' }}</h1>
    </div>

    <form method="POST" action="{{ $editing ? route('admin.locations.update', $location) : route('admin.locations.store') }}"
          class="max-w-xl space-y-4 rounded-2xl border-2 border-slate-200 bg-white p-5">
        @csrf
        @if ($editing) @method('PUT') @endif

        <x-field name="name" label="Name" :value="$location?->name" required maxlength="255" />
        <div class="grid gap-4 sm:grid-cols-2">
            <x-field name="code" label="Code" :value="$location?->code" required maxlength="10" hint="Unique, for example IDJKT." />
            <x-field name="country_code" label="Country code" :value="$location?->country_code" required maxlength="2" hint="Two letters, for example ID." />
        </div>
        <x-field name="city" label="City" :value="$location?->city" required maxlength="255" />
        <div class="grid gap-4 sm:grid-cols-2">
            <x-field name="latitude" label="Latitude" type="number" step="any" min="-90" max="90" :value="$location?->latitude" required />
            <x-field name="longitude" label="Longitude" type="number" step="any" min="-180" max="180" :value="$location?->longitude" required />
        </div>

        <div class="flex flex-wrap gap-3">
            <button type="submit" class="hover-lift rounded-full bg-sky-600 px-6 py-2.5 text-sm font-extrabold text-white hover:bg-sky-700">{{ $editing ? 'Save changes' : 'Create port' }}</button>
            <a href="{{ route('admin.locations.index') }}" class="rounded-full border-2 border-slate-200 px-6 py-2.5 text-sm font-bold text-slate-700 hover:bg-slate-100">Cancel</a>
        </div>
    </form>
@endsection
