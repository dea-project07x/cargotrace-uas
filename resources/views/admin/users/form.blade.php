@extends('layouts.app')

@php $editing = $user !== null; @endphp

@section('title', $editing ? 'Edit user' : 'New user')

@section('content')
    <a href="{{ route('admin.users.index') }}" class="text-sm font-bold text-sky-700 hover:underline">&larr; Back to users</a>

    <div class="mb-6 mt-2 flex items-center gap-3">
        <x-kawaii.acorn class="kawaii-bob h-14 w-14" />
        <h1 class="text-2xl font-extrabold text-slate-900">{{ $editing ? 'Edit user' : 'New user' }}</h1>
    </div>

    <form method="POST" action="{{ $editing ? route('admin.users.update', $user) : route('admin.users.store') }}"
          class="max-w-xl space-y-4 rounded-2xl border-2 border-slate-200 bg-white p-5">
        @csrf
        @if ($editing) @method('PUT') @endif

        <x-field name="name" label="Name" :value="$user?->name" required maxlength="255" />
        <x-field name="email" label="Email" type="email" :value="$user?->email" required maxlength="255" />

        <div>
            <label for="role" class="mb-1 block text-sm font-bold text-slate-700">Role</label>
            <select id="role" name="role" required class="block w-full rounded-xl border-2 border-slate-200 bg-white px-3 py-2 text-sm focus:border-sky-400 focus:outline-none focus:ring-2 focus:ring-sky-200">
                @foreach ($roles as $role)
                    <option value="{{ $role->value }}" @selected(old('role', $user?->role?->value ?? 'customer') === $role->value)>{{ ucfirst($role->value) }}</option>
                @endforeach
            </select>
            <p class="mt-1 text-xs text-slate-500">Admin manages everything, Operator manages shipments, Customer only sees their own shipments.</p>
            @error('role') <p class="mt-1 text-sm font-semibold text-red-600">{{ $message }}</p> @enderror
        </div>

        <x-field name="password" label="{{ $editing ? 'New password (optional)' : 'Password' }}" type="password" :required="! $editing" minlength="8"
                 :hint="$editing ? 'Leave blank to keep the current password.' : 'At least 8 characters.'" autocomplete="new-password" />
        <x-field name="password_confirmation" label="Confirm password" type="password" :required="! $editing" minlength="8" autocomplete="new-password" />

        <div class="flex flex-wrap gap-3">
            <button type="submit" class="hover-lift rounded-full bg-sky-600 px-6 py-2.5 text-sm font-extrabold text-white hover:bg-sky-700">{{ $editing ? 'Save changes' : 'Create user' }}</button>
            <a href="{{ route('admin.users.index') }}" class="rounded-full border-2 border-slate-200 px-6 py-2.5 text-sm font-bold text-slate-700 hover:bg-slate-100">Cancel</a>
        </div>
    </form>
@endsection
