@extends('layouts.app')

@section('title', 'Admin · Users')

@section('content')
    @php
        $input = 'block w-full rounded-xl border-2 border-slate-200 bg-white px-3 py-2 text-sm focus:border-sky-400 focus:outline-none focus:ring-2 focus:ring-sky-200';
        $label = 'mb-1 block text-xs font-bold uppercase tracking-wide text-slate-500';
        $roleBadge = fn (string $role) => match ($role) {
            'admin' => 'bg-green-50 text-green-700 ring-green-600/20',
            'operator' => 'bg-sky-50 text-sky-700 ring-sky-600/20',
            default => 'bg-slate-100 text-slate-700 ring-slate-400/30',
        };
    @endphp

    @include('admin._nav', [
        'heading' => 'Manage users',
        'subtitle' => 'Create accounts and manage roles for administrators, operators, and customers.',
    ])

    <div class="grid gap-6 lg:grid-cols-[22rem_minmax(0,1fr)]">
        <section class="self-start rounded-2xl border-2 border-slate-200 bg-white p-5">
            <h2 class="mb-4 text-base font-extrabold text-slate-900">Add user</h2>
            <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="name" class="{{ $label }}">Full name</label>
                    <input id="name" name="name" type="text" maxlength="255" required value="{{ old('name') }}" placeholder="e.g. PT Nusantara Express" class="{{ $input }}">
                    @error('name') <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="email" class="{{ $label }}">Email</label>
                    <input id="email" name="email" type="email" maxlength="255" required value="{{ old('email') }}" placeholder="user@cargotrace.test" class="{{ $input }}">
                    @error('email') <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="role" class="{{ $label }}">Role</label>
                    <select id="role" name="role" required class="{{ $input }}">
                        @foreach ($roles as $role)
                            <option value="{{ $role->value }}" @selected(old('role', \App\Enums\UserRole::Customer->value) === $role->value)>{{ ucfirst(strtolower($role->value)) }}</option>
                        @endforeach
                    </select>
                    @error('role') <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="password" class="{{ $label }}">Password</label>
                    <input id="password" name="password" type="password" minlength="8" required class="{{ $input }}">
                    @error('password') <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="{{ $label }}">Confirm password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" minlength="8" required class="{{ $input }}">
                </div>

                <button type="submit" class="hover-lift w-full rounded-full bg-sky-600 px-5 py-2.5 text-sm font-extrabold text-white hover:bg-sky-700">
                    Create user
                </button>
            </form>
        </section>

        <section class="space-y-4">
            <form method="GET" action="{{ route('admin.users.index') }}" class="flex flex-wrap items-center gap-2 rounded-2xl border-2 border-slate-200 bg-white p-3">
                <input type="text" name="search" value="{{ $search }}" placeholder="Search name or email..." class="{{ $input }} min-w-[12rem] flex-1">
                <select name="role" class="{{ $input }} w-auto">
                    <option value="">All roles</option>
                    @foreach ($roles as $role)
                        <option value="{{ $role->value }}" @selected($roleFilter === $role->value)>{{ ucfirst(strtolower($role->value)) }}</option>
                    @endforeach
                </select>
                <button type="submit" class="rounded-full bg-sky-600 px-4 py-2 text-sm font-extrabold text-white hover:bg-sky-700">Filter</button>
                @if ($search !== '' || $roleFilter !== '')
                    <a href="{{ route('admin.users.index') }}" class="rounded-full border-2 border-slate-200 px-4 py-2 text-sm font-bold text-slate-700 hover:bg-slate-100">Reset</a>
                @endif
            </form>

            <div class="overflow-x-auto rounded-2xl border-2 border-slate-200 bg-white">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-100 text-left text-xs font-bold uppercase tracking-wide text-slate-600">
                        <tr>
                            <th class="px-4 py-3">User</th>
                            <th class="px-4 py-3">Role</th>
                            <th class="px-4 py-3">Shipments</th>
                            <th class="px-4 py-3">Joined</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($users as $account)
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3">
                                    <div class="font-bold text-slate-900">
                                        {{ $account->name }}
                                        @if ($account->id === auth()->id())
                                            <span class="ml-1 text-xs font-semibold text-slate-400">(you)</span>
                                        @endif
                                    </div>
                                    <div class="text-xs text-slate-500">{{ $account->email }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-bold uppercase ring-1 ring-inset {{ $roleBadge($account->role->value) }}">
                                        {{ $account->role->value }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-slate-600">{{ $account->shipments_count }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-xs text-slate-500">{{ $account->created_at?->format('d M Y') }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <a href="{{ route('admin.users.edit', $account) }}" class="rounded-full border-2 border-slate-200 px-3 py-1 text-xs font-bold text-slate-700 hover:bg-slate-100">Edit</a>
                                        @if ($account->id !== auth()->id() && $account->shipments_count === 0)
                                            <form method="POST" action="{{ route('admin.users.destroy', $account) }}" onsubmit="return confirm('Delete user {{ addslashes($account->name) }}?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="rounded-full border-2 border-red-200 px-3 py-1 text-xs font-bold text-red-700 hover:bg-red-50">Delete</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-slate-500">No users found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($users->hasPages())
                <div>{{ $users->links() }}</div>
            @endif
        </section>
    </div>
@endsection
