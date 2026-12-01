@extends('layouts.app')

@section('title', 'Users')

@section('content')
    @php
        $roleClasses = [
            'admin' => 'bg-red-50 text-red-700 ring-red-600/20',
            'operator' => 'bg-blue-50 text-blue-700 ring-blue-600/20',
            'customer' => 'bg-green-50 text-green-700 ring-green-600/20',
        ];
        $input = 'rounded-xl border-2 border-slate-200 bg-white px-3 py-2 text-sm focus:border-sky-400 focus:outline-none focus:ring-2 focus:ring-sky-200';
    @endphp

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <x-kawaii.acorn class="kawaii-bob h-14 w-14" />
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900">Users</h1>
                <p class="text-sm text-slate-500">{{ $users->total() }} accounts</p>
            </div>
        </div>
        <a href="{{ route('admin.users.create') }}" class="hover-lift rounded-full bg-sky-600 px-5 py-2.5 text-sm font-extrabold text-white hover:bg-sky-700">New user</a>
    </div>

    <form method="GET" action="{{ route('admin.users.index') }}" class="mb-4 flex flex-wrap gap-2 rounded-2xl border-2 border-slate-200 bg-white p-3">
        <label for="search" class="sr-only">Search users</label>
        <input id="search" name="search" type="search" value="{{ $filters['search'] ?? '' }}" placeholder="Name or email" class="min-w-0 flex-1 {{ $input }}">

        <label for="role" class="sr-only">Role</label>
        <select id="role" name="role" class="{{ $input }}">
            <option value="">All roles</option>
            @foreach ($roles as $role)
                <option value="{{ $role->value }}" @selected(($filters['role'] ?? '') === $role->value)>{{ ucfirst($role->value) }}</option>
            @endforeach
        </select>

        <button type="submit" class="rounded-full bg-sky-600 px-5 py-2 text-sm font-extrabold text-white hover:bg-sky-700">Filter</button>
        <a href="{{ route('admin.users.index') }}" class="rounded-full border-2 border-slate-200 px-5 py-2 text-sm font-bold text-slate-700 hover:bg-slate-100">Reset</a>
    </form>

    <div class="overflow-x-auto rounded-2xl border-2 border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-100 text-left text-xs font-bold uppercase tracking-wide text-slate-600">
                <tr>
                    <th class="px-4 py-3">Name</th>
                    <th class="px-4 py-3">Email</th>
                    <th class="px-4 py-3">Role</th>
                    <th class="px-4 py-3">Shipments</th>
                    <th class="px-4 py-3"><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($users as $user)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-bold text-slate-800">
                            {{ $user->name }}
                            @if ($user->is(auth()->user())) <span class="ms-1 text-xs font-bold text-slate-400">(you)</span> @endif
                        </td>
                        <td class="px-4 py-3">{{ $user->email }}</td>
                        <td class="px-4 py-3">
                            <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-bold uppercase ring-1 ring-inset {{ $roleClasses[$user->role->value] ?? '' }}">{{ $user->role->value }}</span>
                        </td>
                        <td class="px-4 py-3">{{ $user->role->value === 'customer' ? $user->shipments_count : '-' }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right">
                            <a href="{{ route('admin.users.edit', $user) }}" class="font-bold text-sky-700 hover:underline">Edit</a>
                            @if (! $user->is(auth()->user()) && $user->shipments_count === 0)
                                <form method="POST" action="{{ route('admin.users.destroy', $user) }}" class="ms-3 inline" onsubmit="return confirm('Delete user {{ $user->name }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="font-bold text-red-600 hover:underline">Delete</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-10 text-center text-slate-500">No users match your filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $users->links() }}</div>
@endsection
