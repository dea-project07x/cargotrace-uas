<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#bd5220">
    <title>{{ __('Sign in') }} | CargoTrace</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="relative min-h-screen overflow-x-hidden bg-slate-50 text-slate-800 antialiased">
    {{-- Falling autumn leaves (decorative) --}}
    <div aria-hidden="true" class="pointer-events-none absolute inset-0 overflow-hidden">
        @foreach ([
            ['left' => 4, 'dur' => 14, 'delay' => 0, 'size' => 'h-6 w-6', 'color' => 'text-sky-500'],
            ['left' => 14, 'dur' => 18, 'delay' => 6, 'size' => 'h-8 w-8', 'color' => 'text-orange-500'],
            ['left' => 27, 'dur' => 12, 'delay' => 3, 'size' => 'h-5 w-5', 'color' => 'text-yellow-500'],
            ['left' => 41, 'dur' => 16, 'delay' => 9, 'size' => 'h-7 w-7', 'color' => 'text-red-600'],
            ['left' => 55, 'dur' => 13, 'delay' => 1, 'size' => 'h-6 w-6', 'color' => 'text-green-600'],
            ['left' => 68, 'dur' => 17, 'delay' => 7, 'size' => 'h-8 w-8', 'color' => 'text-sky-400'],
            ['left' => 79, 'dur' => 15, 'delay' => 4, 'size' => 'h-5 w-5', 'color' => 'text-orange-500'],
            ['left' => 90, 'dur' => 19, 'delay' => 10, 'size' => 'h-7 w-7', 'color' => 'text-yellow-600'],
        ] as $leaf)
            <span class="leaf-fall {{ $leaf['color'] }}"
                  style="left: {{ $leaf['left'] }}%; animation-duration: {{ $leaf['dur'] }}s; animation-delay: -{{ $leaf['delay'] }}s;">
                <x-kawaii.leaf class="{{ $leaf['size'] }}" />
            </span>
        @endforeach
    </div>

    <main class="relative mx-auto grid min-h-screen max-w-5xl items-center gap-10 px-4 py-10 lg:grid-cols-2">
        {{-- Mascots --}}
        <section class="text-center lg:text-left">
            <h1 class="text-4xl font-extrabold tracking-tight text-slate-900 sm:text-5xl">
                Cargo<span class="text-sky-600">Trace</span>
            </h1>
            <p class="mt-2 text-lg font-semibold text-slate-600">Follow every parcel on its cozy autumn journey.</p>

            <div class="relative mx-auto mt-8 flex h-52 w-72 items-end justify-center lg:mx-0">
                <x-kawaii.pumpkin class="kawaii-bob absolute bottom-0 left-0 h-24 w-24 [animation-delay:-1.2s]" />
                <x-kawaii.box class="kawaii-bob relative z-10 h-44 w-44" />
                <x-kawaii.acorn class="kawaii-bob absolute bottom-0 right-0 h-20 w-20 [animation-delay:-2.4s]" />
            </div>

            <p class="mt-4 text-sm text-slate-500">Real-time tracking, delay detection and exception handling for your shipments.</p>
        </section>

        {{-- Form --}}
        <section class="pop-in">
            <div class="mb-3 flex justify-end">
                <div class="flex items-center rounded-full border-2 border-slate-200 bg-white/90 p-0.5 text-xs font-extrabold shadow-sm" role="group" aria-label="Language">
                    @foreach (config('app.supported_locales', ['en' => 'English', 'id' => 'Bahasa Indonesia']) as $code => $label)
                        <form method="POST" action="{{ route('locale.update') }}">
                            @csrf
                            <input type="hidden" name="locale" value="{{ $code }}">
                            <button type="submit"
                                    title="{{ $label }}"
                                    class="rounded-full px-2.5 py-1 uppercase transition {{ app()->getLocale() === $code ? 'bg-sky-600 text-white' : 'text-slate-600 hover:text-slate-900' }}">
                                {{ $code }}
                            </button>
                        </form>
                    @endforeach
                </div>
            </div>

            <form id="login-form" method="POST" action="{{ route('login') }}"
                  class="space-y-4 rounded-3xl border-2 border-slate-200 bg-white/90 p-6 shadow-xl shadow-sky-900/5 backdrop-blur">
                @csrf

                <h2 class="text-xl font-extrabold text-slate-900">{{ __('Sign in') }}</h2>

                <div>
                    <label for="email" class="mb-1 block text-sm font-bold text-slate-700">{{ __('Email') }}</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="off"
                           class="block w-full rounded-xl border-2 border-slate-200 bg-white px-3 py-2 text-sm focus:border-sky-400 focus:outline-none focus:ring-2 focus:ring-sky-200">
                    @error('email')
                        <p class="mt-1 text-sm font-semibold text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="mb-1 block text-sm font-bold text-slate-700">{{ __('Password') }}</label>
                    <input id="password" type="password" name="password" required autocomplete="new-password"
                           class="block w-full rounded-xl border-2 border-slate-200 bg-white px-3 py-2 text-sm focus:border-sky-400 focus:outline-none focus:ring-2 focus:ring-sky-200">
                    @error('password')
                        <p class="mt-1 text-sm font-semibold text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <label class="flex items-center gap-2 text-sm text-slate-600">
                    <input type="checkbox" name="remember" value="1" class="rounded border-slate-300 accent-sky-600">
                    {{ __('Remember me') }}
                </label>

                <button id="login-submit" type="submit" class="hover-lift w-full rounded-full bg-sky-600 px-4 py-2.5 text-sm font-extrabold text-white hover:bg-sky-700">
                    {{ __('Sign in') }}
                </button>
            </form>

            @if (count($demoAccounts) > 0)
                <div class="mt-5 rounded-3xl border-2 border-dashed border-slate-300 bg-white/70 p-4">
                    <h2 class="text-sm font-extrabold uppercase tracking-wide text-slate-700">Quick demo login</h2>
                    <p class="mb-3 text-xs text-slate-500">Tap an account to fill in the form above, then press Sign in. Demo data only.</p>

                    <div class="grid gap-3 sm:grid-cols-2">
                        @foreach ($demoAccounts as $account)
                            {{-- Without JavaScript this form signs in directly; with JavaScript it only fills the form above. --}}
                            <form method="POST" action="{{ route('login') }}" data-demo-card
                                  data-role="{{ $account['role'] }}" data-email="{{ $account['email'] }}" data-password="{{ $demoPassword }}">
                                @csrf
                                <input type="hidden" name="email" value="{{ $account['email'] }}">
                                <input type="hidden" name="password" value="{{ $demoPassword }}">

                                <button type="submit"
                                        class="hover-lift group flex w-full items-center gap-3 rounded-2xl border-2 border-slate-200 bg-slate-50 p-3 text-left hover:border-sky-300 hover:bg-sky-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-sky-500">
                                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-white">
                                        @switch($account['icon'])
                                            @case('acorn') <x-kawaii.acorn class="wiggle-on-hover h-10 w-10" /> @break
                                            @case('box') <x-kawaii.box class="wiggle-on-hover h-10 w-10" /> @break
                                            @case('pumpkin') <x-kawaii.pumpkin class="wiggle-on-hover h-10 w-10" /> @break
                                            @default <x-kawaii.leaf class="wiggle-on-hover h-9 w-9 text-sky-500" />
                                        @endswitch
                                    </span>
                                    <span class="min-w-0">
                                        <span class="sr-only">Use account </span>
                                        <span class="block text-sm font-extrabold text-slate-900">{{ $account['role'] }}</span>
                                        <span class="block truncate text-xs text-slate-600">{{ $account['name'] }}</span>
                                        <span class="block truncate text-xs text-slate-500">{{ $account['email'] }}</span>
                                        <span class="mt-0.5 block text-xs font-bold text-sky-700">{{ $account['hint'] }}</span>
                                    </span>
                                </button>
                            </form>
                        @endforeach
                    </div>

                    <p id="demo-status" class="mt-3 min-h-5 text-sm font-bold text-sky-700" role="status" aria-live="polite"></p>
                </div>
            @endif
        </section>
    </main>

    <script>
        // Tap a demo card: fill the sign-in form (email + password become visible) and highlight the card.
        (function () {
            var email = document.getElementById('email');
            var password = document.getElementById('password');
            var submit = document.getElementById('login-submit');
            var status = document.getElementById('demo-status');
            var cards = document.querySelectorAll('[data-demo-card]');
            var selectedClasses = ['border-sky-400', 'bg-sky-100', 'ring-2', 'ring-sky-300'];

            cards.forEach(function (card) {
                card.addEventListener('submit', function (event) {
                    event.preventDefault();

                    email.value = card.dataset.email;
                    password.value = card.dataset.password;

                    cards.forEach(function (other) {
                        var button = other.querySelector('button');
                        selectedClasses.forEach(function (name) { button.classList.remove(name); });
                        button.removeAttribute('aria-pressed');
                    });

                    var chosen = card.querySelector('button');
                    selectedClasses.forEach(function (name) { chosen.classList.add(name); });
                    chosen.setAttribute('aria-pressed', 'true');

                    status.textContent = 'Selected: ' + card.dataset.role + ' (' + card.dataset.email + '). Now press Sign in.';
                    submit.focus();
                });
            });
        })();
    </script>
</body>
</html>
