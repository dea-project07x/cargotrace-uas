@extends('layouts.app')

@section('title', 'Admin · Carriers')

@section('content')
    @php
        $input = 'block w-full rounded-xl border-2 border-slate-200 bg-white px-3 py-2 text-sm focus:border-sky-400 focus:outline-none focus:ring-2 focus:ring-sky-200';
        $label = 'mb-1 block text-xs font-bold uppercase tracking-wide text-slate-500';
    @endphp

    @include('admin._nav', [
        'heading' => 'Manage carriers',
        'subtitle' => 'Shipping lines and freight carriers available when creating shipments.',
    ])

    <div class="grid gap-6 lg:grid-cols-[22rem_minmax(0,1fr)]">
        <section class="self-start rounded-2xl border-2 border-slate-200 bg-white p-5">
            <h2 class="mb-4 text-base font-extrabold text-slate-900">Add carrier</h2>
            <form method="POST" action="{{ route('admin.carriers.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="name" class="{{ $label }}">Name</label>
                    <input id="name" name="name" type="text" maxlength="255" required value="{{ old('name') }}" placeholder="e.g. Nusantara Cargo" class="{{ $input }}">
                    @error('name') <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="code" class="{{ $label }}">Code</label>
                    <input id="code" name="code" type="text" maxlength="10" required value="{{ old('code') }}" placeholder="e.g. NSC" class="{{ $input }} uppercase">
                    @error('code') <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="contact_email" class="{{ $label }}">Contact email (optional)</label>
                    <input id="contact_email" name="contact_email" type="email" maxlength="255" value="{{ old('contact_email') }}" placeholder="ops@carrier.example" class="{{ $input }}">
                    @error('contact_email') <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p> @enderror
                </div>

                <label class="flex items-center gap-2 text-sm font-bold text-slate-700">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', true)) class="h-4 w-4 rounded border-slate-300 text-sky-600 focus:ring-sky-500">
                    Active for new shipments
                </label>

                <button type="submit" class="hover-lift w-full rounded-full bg-sky-600 px-5 py-2.5 text-sm font-extrabold text-white hover:bg-sky-700">
                    Create carrier
                </button>
            </form>
        </section>

        <section class="space-y-4">
            <form method="GET" action="{{ route('admin.carriers.index') }}" class="flex flex-wrap items-center gap-2 rounded-2xl border-2 border-slate-200 bg-white p-3">
                <input type="text" name="search" value="{{ $search }}" placeholder="Search carrier name or code..." class="{{ $input }} flex-1">
                <button type="submit" class="rounded-full bg-sky-600 px-4 py-2 text-sm font-extrabold text-white hover:bg-sky-700">Search</button>
                @if ($search !== '')
                    <a href="{{ route('admin.carriers.index') }}" class="rounded-full border-2 border-slate-200 px-4 py-2 text-sm font-bold text-slate-700 hover:bg-slate-100">Reset</a>
                @endif
            </form>

            <div class="overflow-x-auto rounded-2xl border-2 border-slate-200 bg-white">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-100 text-left text-xs font-bold uppercase tracking-wide text-slate-600">
                        <tr>
                            <th class="px-4 py-3">Carrier</th>
                            <th class="px-4 py-3">Code</th>
                            <th class="px-4 py-3">Contact</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Shipments</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($carriers as $carrier)
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3 font-bold text-slate-900">{{ $carrier->name }}</td>
                                <td class="px-4 py-3 font-mono text-xs font-bold text-slate-600">{{ $carrier->code }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $carrier->contact_email ?: '-' }}</td>
                                <td class="px-4 py-3">
                                    @if ($carrier->is_active)
                                        <span class="rounded-full bg-green-50 px-2.5 py-0.5 text-xs font-bold text-green-700 ring-1 ring-inset ring-green-600/20">Active</span>
                                    @else
                                        <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-bold text-slate-600 ring-1 ring-inset ring-slate-400/30">Inactive</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-slate-600">{{ $carrier->shipments_count }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <a href="{{ route('admin.carriers.edit', $carrier) }}" class="rounded-full border-2 border-slate-200 px-3 py-1 text-xs font-bold text-slate-700 hover:bg-slate-100">Edit</a>
                                        @if ($carrier->shipments_count === 0)
                                            <form method="POST" action="{{ route('admin.carriers.destroy', $carrier) }}" onsubmit="return confirm('Delete carrier {{ addslashes($carrier->name) }}?');">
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
                                <td colspan="6" class="px-4 py-8 text-center text-slate-500">No carriers found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($carriers->hasPages())
                <div>{{ $carriers->links() }}</div>
            @endif
        </section>
    </div>
@endsection
