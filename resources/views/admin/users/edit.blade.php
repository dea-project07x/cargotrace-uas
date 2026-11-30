@extends('layouts.app')

@section('title', 'Edit user · '.$user->name)

@section('content')
    @php
        $input = 'block w-full rounded-xl border-2 border-slate-200 bg-white px-3 py-2 text-sm focus:border-sky-400 focus:outline-none focus:ring-2 focus:ring-sky-200';
        $label = 'mb-1 block text-sm font-bold text-slate-700';
    @endphp

    <a href="{{ route('admin.users.index') }}" class="text-sm font-bold text-sky-700 hover:underline">&larr; Back to users</a>

    <div class="mb-6 mt-2 flex items-center gap-3">
        <x-kawaii.acorn class="kawaii-bob h-12 w-12" />
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900">Edit user</h1>
            <p class="text-sm text-slate-500">{{ $user->email }}</p>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.users.update', $user) }}" class="max-w-xl space-y-4 rounded-2xl border-2 border-slate-200 bg-white p-6">
        @csrf
        @method('PUT')

        <div>
            <label for="name" class="{{ $label }}">Full name</label>
            <input id="name" name="name" type="text" maxlength="255" required value="{{ old('name', $user->name) }}" class="{{ $input }}">
            @error('name') <p class="mt-1 text-sm font-semibold text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="email" class="{{ $label }}">Email</label>
            <input id="email" name="email" type="email" maxlength="255" required value="{{ old('email', $user->email) }}" class="{{ $input }}">
            @error('email') <p class="mt-1 text-sm font-semibold text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="role" class="{{ $label }}">Role</label>
            <select id="role" name="role" required class="{{ $input }}">
                @foreach ($roles as $role)
                    <option value="{{ $role->value }}" @selected(old('role', $user->role->value) === $role->value)>{{ ucfirst(strtolower($role->value)) }}</option>
                @endforeach
            </select>
            @error('role') <p class="mt-1 text-sm font-semibold text-red-600">{{ $message }}</p> @enderror
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="password" class="{{ $label }}">New password (optional)</label>
                <input id="password" name="password" type="password" minlength="8" class="{{ $input }}" placeholder="Leave blank to keep current">
                @error('password') <p class="mt-1 text-sm font-semibold text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="password_confirmation" class="{{ $label }}">Confirm new password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" minlength="8" class="{{ $input }}">
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-3 pt-2">
            <button type="submit" class="hover-lift rounded-full bg-sky-600 px-6 py-2.5 text-sm font-extrabold text-white hover:bg-sky-700">Save changes</button>
            <a href="{{ route('admin.users.index') }}" class="rounded-full border-2 border-slate-200 px-6 py-2.5 text-sm font-bold text-slate-700 hover:bg-slate-100">Cancel</a>
        </div>
    </form>
@endsection
