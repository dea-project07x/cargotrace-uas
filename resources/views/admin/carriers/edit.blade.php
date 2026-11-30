@extends('layouts.app')

@section('title', 'Edit carrier · '.$carrier->name)

@section('content')
    @php
        $input = 'block w-full rounded-xl border-2 border-slate-200 bg-white px-3 py-2 text-sm focus:border-sky-400 focus:outline-none focus:ring-2 focus:ring-sky-200';
        $label = 'mb-1 block text-sm font-bold text-slate-700';
    @endphp

    <a href="{{ route('admin.carriers.index') }}" class="text-sm font-bold text-sky-700 hover:underline">&larr; Back to carriers</a>

    <div class="mb-6 mt-2 flex items-center gap-3">
        <x-kawaii.box class="kawaii-bob h-12 w-12" />
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900">Edit carrier</h1>
            <p class="text-sm text-slate-500">{{ $carrier->name }} ({{ $carrier->code }})</p>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.carriers.update', $carrier) }}" class="max-w-xl space-y-4 rounded-2xl border-2 border-slate-200 bg-white p-6">
        @csrf
        @method('PUT')

        <div>
            <label for="name" class="{{ $label }}">Name</label>
            <input id="name" name="name" type="text" maxlength="255" required value="{{ old('name', $carrier->name) }}" class="{{ $input }}">
            @error('name') <p class="mt-1 text-sm font-semibold text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="code" class="{{ $label }}">Code</label>
            <input id="code" name="code" type="text" maxlength="10" required value="{{ old('code', $carrier->code) }}" class="{{ $input }} uppercase">
            @error('code') <p class="mt-1 text-sm font-semibold text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="contact_email" class="{{ $label }}">Contact email (optional)</label>
            <input id="contact_email" name="contact_email" type="email" maxlength="255" value="{{ old('contact_email', $carrier->contact_email) }}" class="{{ $input }}">
            @error('contact_email') <p class="mt-1 text-sm font-semibold text-red-600">{{ $message }}</p> @enderror
        </div>

        <label class="flex items-center gap-2 text-sm font-bold text-slate-700">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $carrier->is_active)) class="h-4 w-4 rounded border-slate-300 text-sky-600 focus:ring-sky-500">
            Active for new shipments
        </label>

        <div class="flex flex-wrap items-center gap-3 pt-2">
            <button type="submit" class="hover-lift rounded-full bg-sky-600 px-6 py-2.5 text-sm font-extrabold text-white hover:bg-sky-700">Save changes</button>
            <a href="{{ route('admin.carriers.index') }}" class="rounded-full border-2 border-slate-200 px-6 py-2.5 text-sm font-bold text-slate-700 hover:bg-slate-100">Cancel</a>
        </div>
    </form>
@endsection
