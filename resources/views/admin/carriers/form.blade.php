@extends('layouts.app')

@php $editing = $carrier !== null; @endphp

@section('title', $editing ? 'Edit carrier' : 'New carrier')

@section('content')
    <a href="{{ route('admin.carriers.index') }}" class="text-sm font-bold text-sky-700 hover:underline">&larr; Back to carriers</a>

    <div class="mb-6 mt-2 flex items-center gap-3">
        <x-kawaii.box class="kawaii-bob h-14 w-14" />
        <h1 class="text-2xl font-extrabold text-slate-900">{{ $editing ? 'Edit carrier' : 'New carrier' }}</h1>
    </div>

    <form method="POST" action="{{ $editing ? route('admin.carriers.update', $carrier) : route('admin.carriers.store') }}"
          class="max-w-xl space-y-4 rounded-2xl border-2 border-slate-200 bg-white p-5">
        @csrf
        @if ($editing) @method('PUT') @endif

        <x-field name="name" label="Name" :value="$carrier?->name" required maxlength="255" />
        <x-field name="code" label="Code" :value="$carrier?->code" required maxlength="10" hint="Short unique code, for example PBL." />
        <x-field name="contact_email" label="Contact email (optional)" type="email" :value="$carrier?->contact_email" maxlength="255" />

        <label class="flex items-start gap-2 text-sm font-bold text-slate-700">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1" class="mt-0.5 rounded border-slate-300 accent-sky-600" @checked(old('is_active', $carrier?->is_active ?? true))>
            <span>Active <span class="block text-xs font-normal text-slate-500">Inactive carriers cannot be chosen for new shipments.</span></span>
        </label>

        <div class="flex flex-wrap gap-3">
            <button type="submit" class="hover-lift rounded-full bg-sky-600 px-6 py-2.5 text-sm font-extrabold text-white hover:bg-sky-700">{{ $editing ? 'Save changes' : 'Create carrier' }}</button>
            <a href="{{ route('admin.carriers.index') }}" class="rounded-full border-2 border-slate-200 px-6 py-2.5 text-sm font-bold text-slate-700 hover:bg-slate-100">Cancel</a>
        </div>
    </form>
@endsection
