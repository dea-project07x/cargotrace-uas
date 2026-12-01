<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#bd5220">
    <title>@yield('title', 'CargoTrace') | CargoTrace</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-800 antialiased">
    @php
        $navLink = fn (string $pattern) => request()->routeIs($pattern) ? 'bg-sky-100 text-sky-800' : 'text-slate-600 hover:bg-slate-100';
        $unread = auth()->user()->unreadNotifications()->count();
    @endphp

    <header class="sticky top-0 z-50 border-b-2 border-slate-200 bg-white/85 backdrop-blur">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-2 px-4 py-2.5 sm:px-6">
            <a href="{{ route('tracking.index') }}" class="group flex items-center gap-2 text-xl font-extrabold tracking-tight text-slate-900">
                <x-kawaii.box class="wiggle-on-hover h-10 w-10" />
                <span class="hidden sm:inline">Cargo<span class="text-sky-600">Trace</span></span>
            </a>

            <nav class="flex items-center gap-1 text-sm sm:gap-2">
                <a href="{{ route('dashboard.index') }}" class="rounded-full px-3 py-1.5 font-bold {{ $navLink('dashboard.*') }}">{{ __('Dashboard') }}</a>
                <a href="{{ route('tracking.index') }}" class="rounded-full px-3 py-1.5 font-bold {{ $navLink('tracking.*') }}">{{ __('Live map') }}</a>
                <a href="{{ route('shipments.index') }}" class="rounded-full px-3 py-1.5 font-bold {{ $navLink('shipments.*') }}">{{ __('Shipments') }}</a>
                <a href="{{ route('exceptions.index') }}" class="rounded-full px-3 py-1.5 font-bold {{ $navLink('exceptions.*') }}">{{ __('Exceptions') }}</a>

                @can('manage-users')
                    <details class="relative">
                        <summary class="cursor-pointer list-none rounded-full px-3 py-1.5 font-bold [&::-webkit-details-marker]:hidden {{ $navLink('admin.*') }}">{{ __('Admin') }}</summary>
                        <div class="absolute right-0 z-50 mt-2 w-48 space-y-1 rounded-2xl border-2 border-slate-200 bg-white p-2 shadow-xl">
                            <a href="{{ route('admin.master-data.index') }}" class="block rounded-xl px-3 py-2 font-bold hover:bg-slate-100 {{ request()->routeIs('admin.master-data.*') ? 'text-sky-800' : 'text-slate-700' }}">{{ __('Master data') }}</a>
                            <a href="{{ route('admin.carriers.index') }}" class="block rounded-xl px-3 py-2 font-bold hover:bg-slate-100 {{ request()->routeIs('admin.carriers.*') ? 'text-sky-800' : 'text-slate-700' }}">{{ __('Carriers') }}</a>
                            <a href="{{ route('admin.locations.index') }}" class="block rounded-xl px-3 py-2 font-bold hover:bg-slate-100 {{ request()->routeIs('admin.locations.*') ? 'text-sky-800' : 'text-slate-700' }}">{{ __('Ports') }}</a>
                            <a href="{{ route('admin.users.index') }}" class="block rounded-xl px-3 py-2 font-bold hover:bg-slate-100 {{ request()->routeIs('admin.users.*') ? 'text-sky-800' : 'text-slate-700' }}">{{ __('Users') }}</a>
                            <a href="{{ route('admin.audit-logs.index') }}" class="block rounded-xl px-3 py-2 font-bold hover:bg-slate-100 {{ request()->routeIs('admin.audit-logs.*') ? 'text-sky-800' : 'text-slate-700' }}">{{ __('Audit log') }}</a>
                        </div>
                    </details>
                @endcan

                <a href="{{ route('notifications.index') }}"
                   class="relative rounded-full p-2 {{ $navLink('notifications.*') }}"
                   aria-label="{{ $unread > 0 ? $unread.' unread notifications' : 'Notifications' }}">
                    <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>
                    </svg>
                    @if ($unread > 0)
                        <span class="absolute -right-0.5 -top-0.5 flex h-5 min-w-5 items-center justify-center rounded-full bg-red-600 px-1 text-[0.65rem] font-extrabold text-white">{{ $unread > 99 ? '99+' : $unread }}</span>
                    @endif
                </a>

                <span class="ms-2 hidden items-center text-slate-500 lg:inline-flex">
                    {{ auth()->user()->name }}
                    <span class="ml-2 rounded-full bg-green-50 px-2 py-0.5 text-xs font-bold uppercase text-green-700 ring-1 ring-inset ring-green-600/20">
                        {{ auth()->user()->role->value }}
                    </span>
                </span>

                <div class="flex items-center rounded-full border-2 border-slate-200 bg-slate-50 p-0.5 text-xs font-extrabold" role="group" aria-label="Language">
                    @foreach (config('app.supported_locales', ['en' => 'English', 'id' => 'Bahasa Indonesia']) as $code => $label)
                        <form method="POST" action="{{ route('locale.update') }}">
                            @csrf
                            <input type="hidden" name="locale" value="{{ $code }}">
                            <button type="submit"
                                    title="{{ $label }}"
                                    class="rounded-full px-2 py-1 uppercase transition {{ app()->getLocale() === $code ? 'bg-sky-600 text-white' : 'text-slate-600 hover:text-slate-900' }}">
                                {{ $code }}
                            </button>
                        </form>
                    @endforeach
                </div>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="rounded-full border-2 border-slate-200 px-3 py-1.5 font-bold text-slate-700 hover:bg-slate-100">
                        {{ __('Sign out') }}
                    </button>
                </form>
            </nav>
        </div>
    </header>

    @if (session('status') || $errors->any())
        <div class="mx-auto max-w-7xl px-4 pt-4 sm:px-6">
            @if (session('status'))
                <div class="mb-4 rounded-2xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800" role="status">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-4 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                    <ul class="list-disc space-y-1 ps-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    @endif

    @hasSection('fullscreen')
        <main>
            @yield('content')
        </main>
    @else
        <main class="mx-auto max-w-7xl px-4 py-6 sm:px-6">
            @yield('content')
        </main>

        <footer class="mx-auto flex max-w-7xl items-center gap-2 px-4 pb-8 text-xs text-slate-500 sm:px-6">
            <x-kawaii.pumpkin class="h-6 w-6" />
            CargoTrace &middot; Web Programming 2 final project
        </footer>
    @endif
</body>
</html>
