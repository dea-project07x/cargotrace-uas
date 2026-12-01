@extends('layouts.app')

@section('title', __('Master data'))

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <x-kawaii.box class="kawaii-bob h-14 w-14" />
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900">{{ __('Master data') }}</h1>
                <p class="text-sm text-slate-500">{{ __('Central reference data for carriers, ports, and user accounts.') }}</p>
            </div>
        </div>
    </div>

    <div class="grid gap-6 md:grid-cols-3">
        <section class="flex flex-col justify-between rounded-2xl border-2 border-slate-200 bg-white p-6">
            <div>
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-extrabold text-slate-900">{{ __('Carriers') }}</h2>
                    <x-kawaii.box class="h-10 w-10" />
                </div>
                <p class="mt-1 text-sm text-slate-500">{{ __('Shipping lines and logistics partners available on shipments.') }}</p>

                <dl class="mt-4 grid grid-cols-3 gap-2 rounded-xl bg-slate-50 p-3 text-center">
                    <div>
                        <dt class="text-xs font-bold uppercase text-slate-400">{{ __('Total') }}</dt>
                        <dd class="text-xl font-extrabold text-slate-900">{{ $carriers['total'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-bold uppercase text-green-600">{{ __('Active') }}</dt>
                        <dd class="text-xl font-extrabold text-green-700">{{ $carriers['active'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-bold uppercase text-slate-400">{{ __('Inactive') }}</dt>
                        <dd class="text-xl font-extrabold text-slate-600">{{ $carriers['inactive'] }}</dd>
                    </div>
                </dl>
            </div>

            <div class="mt-5 flex flex-wrap gap-2">
                <a href="{{ route('admin.carriers.index') }}" class="rounded-full border-2 border-slate-200 px-4 py-2 text-sm font-bold text-slate-700 hover:bg-slate-100">{{ __('Manage carriers') }}</a>
                <a href="{{ route('admin.carriers.create') }}" class="rounded-full bg-sky-600 px-4 py-2 text-sm font-extrabold text-white hover:bg-sky-700">{{ __('New carrier') }}</a>
            </div>
        </section>

        <section class="flex flex-col justify-between rounded-2xl border-2 border-slate-200 bg-white p-6">
            <div>
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-extrabold text-slate-900">{{ __('Ports') }}</h2>
                    <x-kawaii.pumpkin class="h-10 w-10" />
                </div>
                <p class="mt-1 text-sm text-slate-500">{{ __('Origin and destination ports with map coordinates.') }}</p>

                <dl class="mt-4 grid grid-cols-2 gap-2 rounded-xl bg-slate-50 p-3 text-center">
                    <div>
                        <dt class="text-xs font-bold uppercase text-slate-400">{{ __('Total ports') }}</dt>
                        <dd class="text-xl font-extrabold text-slate-900">{{ $locations['total'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-bold uppercase text-sky-600">{{ __('Countries') }}</dt>
                        <dd class="text-xl font-extrabold text-sky-700">{{ $locations['countries'] }}</dd>
                    </div>
                </dl>
            </div>

            <div class="mt-5 flex flex-wrap gap-2">
                <a href="{{ route('admin.locations.index') }}" class="rounded-full border-2 border-slate-200 px-4 py-2 text-sm font-bold text-slate-700 hover:bg-slate-100">{{ __('Manage ports') }}</a>
                <a href="{{ route('admin.locations.create') }}" class="rounded-full bg-sky-600 px-4 py-2 text-sm font-extrabold text-white hover:bg-sky-700">{{ __('New port') }}</a>
            </div>
        </section>

        <section class="flex flex-col justify-between rounded-2xl border-2 border-slate-200 bg-white p-6">
            <div>
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-extrabold text-slate-900">{{ __('Users') }}</h2>
                    <x-kawaii.acorn class="h-10 w-10" />
                </div>
                <p class="mt-1 text-sm text-slate-500">{{ __('Admin, operator, and customer accounts.') }}</p>

                <dl class="mt-4 grid grid-cols-3 gap-2 rounded-xl bg-slate-50 p-3 text-center">
                    <div>
                        <dt class="text-xs font-bold uppercase text-slate-400">{{ __('Total') }}</dt>
                        <dd class="text-xl font-extrabold text-slate-900">{{ $users['total'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-bold uppercase text-blue-600">{{ __('Staff') }}</dt>
                        <dd class="text-xl font-extrabold text-blue-700">{{ $users['admins'] + $users['operators'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-bold uppercase text-green-600">{{ __('Customers') }}</dt>
                        <dd class="text-xl font-extrabold text-green-700">{{ $users['customers'] }}</dd>
                    </div>
                </dl>
            </div>

            <div class="mt-5 flex flex-wrap gap-2">
                <a href="{{ route('admin.users.index') }}" class="rounded-full border-2 border-slate-200 px-4 py-2 text-sm font-bold text-slate-700 hover:bg-slate-100">{{ __('Manage users') }}</a>
                <a href="{{ route('admin.users.create') }}" class="rounded-full bg-sky-600 px-4 py-2 text-sm font-extrabold text-white hover:bg-sky-700">{{ __('New user') }}</a>
            </div>
        </section>
    </div>
@endsection
