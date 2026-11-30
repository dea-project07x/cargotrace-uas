<!DOCTYPE html>
<html lang="en">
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
    @endphp

    <header class="sticky top-0 z-50 border-b-2 border-slate-200 bg-white/85 backdrop-blur">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-2 px-4 py-2.5 sm:px-6">
            <a href="{{ route('tracking.index') }}" class="group flex items-center gap-2 text-xl font-extrabold tracking-tight text-slate-900">
                <x-kawaii.box class="wiggle-on-hover h-10 w-10" />
                <span class="hidden sm:inline">Cargo<span class="text-sky-600">Trace</span></span>
            </a>

            @php
                $unreadNotifications = auth()->user()->unreadNotifications()->count();
            @endphp

            <nav class="flex flex-wrap items-center gap-1 text-sm sm:gap-2">
                <a href="{{ route('dashboard.index') }}" class="rounded-full px-3 py-1.5 font-bold {{ $navLink('dashboard.*') }}">Dashboard</a>
                <a href="{{ route('tracking.index') }}" class="rounded-full px-3 py-1.5 font-bold {{ $navLink('tracking.*') }}">Live map</a>
                <a href="{{ route('shipments.index') }}" class="rounded-full px-3 py-1.5 font-bold {{ $navLink('shipments.*') }}">Shipments</a>
                <a href="{{ route('notifications.index') }}" class="inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 font-bold {{ $navLink('notifications.*') }}">
                    Notifications
                    @if ($unreadNotifications > 0)
                        <span class="rounded-full bg-red-600 px-1.5 py-0.5 text-[11px] font-extrabold leading-none text-white">
                            {{ $unreadNotifications > 99 ? '99+' : $unreadNotifications }}
                        </span>
                    @endif
                </a>
                @if (auth()->user()->isAdmin())
                    <a href="{{ route('admin.carriers.index') }}" class="rounded-full px-3 py-1.5 font-bold {{ $navLink('admin.*') }}">Admin</a>
                @endif

                <span class="ms-2 hidden items-center text-slate-500 lg:inline-flex">
                    {{ auth()->user()->name }}
                    <span class="ml-2 rounded-full bg-green-50 px-2 py-0.5 text-xs font-bold uppercase text-green-700 ring-1 ring-inset ring-green-600/20">
                        {{ auth()->user()->role->value }}
                    </span>
                </span>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="rounded-full border-2 border-slate-200 px-3 py-1.5 font-bold text-slate-700 hover:bg-slate-100">
                        Sign out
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
