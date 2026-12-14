<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', $title ?? config('app.name', 'Menu Teras'))</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-screen bg-stone-50 text-stone-900 antialiased">
    <div class="min-h-screen flex flex-col">
        <header class="bg-white border-b border-stone-200 sticky top-0 z-30">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-14 flex items-center justify-between gap-4">
                <div class="flex items-center gap-4">
                    <a href="{{ auth()->check() ? route(auth()->user()->role->ruteBeranda()) : url('/') }}"
                       class="font-semibold text-base tracking-tight text-stone-900">
                        {{ config('app.name', 'Menu Teras') }}
                    </a>

                    @auth
                        <nav class="hidden sm:flex items-center gap-3 text-sm text-stone-600">
                            <a href="{{ route(auth()->user()->role->ruteBeranda()) }}" class="hover:text-stone-900">
                                Beranda
                            </a>

                            @if (in_array(auth()->user()->role->value, ['kasir', 'owner'], true))
                                <a href="{{ route('pos.index') }}" class="hover:text-stone-900">
                                    POS Kasir
                                </a>
                                <a href="{{ route('kas.index') }}" class="hover:text-stone-900">
                                    Kas Laci
                                </a>
                                <a href="{{ route('sewa.index') }}" class="hover:text-stone-900">
                                    Sewa Tempat
                                </a>
                            @endif

                            <a href="{{ route('checklist.index') }}" class="hover:text-stone-900">
                                Checklist
                            </a>

                            @if (in_array(auth()->user()->role->value, ['bukti', 'kasir', 'owner'], true))
                                <a href="{{ route('bukti.index') }}" class="hover:text-stone-900">
                                    Bukti Transfer
                                </a>
                            @endif

                            @if (in_array(auth()->user()->role->value, ['barista', 'kitchen', 'owner'], true))
                                <a href="{{ route('dapur.index') }}" class="hover:text-stone-900">
                                    Layar Dapur
                                </a>
                            @endif

                            @if (in_array(auth()->user()->role->value, ['pramusaji', 'owner'], true))
                                <a href="{{ route('antar.index') }}" class="hover:text-stone-900">
                                    Antrean Antar
                                </a>
                            @endif

                            @if (auth()->user()->role->value === 'owner')
                                <a href="{{ route('menu.index') }}" class="hover:text-stone-900">
                                    Kelola Menu
                                </a>
                                <a href="{{ route('stok.index') }}" class="hover:text-stone-900">
                                    Stok & Resep
                                </a>
                                <a href="{{ route('keuangan.index') }}" class="hover:text-stone-900">
                                    Keuangan
                                </a>
                                <a href="{{ route('laporan.index') }}" class="hover:text-stone-900">
                                    Laporan
                                </a>
                                <a href="{{ route('pengaturan.index') }}" class="hover:text-stone-900">
                                    Pengaturan
                                </a>
                                <a href="{{ route('log.index') }}" class="hover:text-stone-900">
                                    Log & Troubleshooting
                                </a>
                            @endif

                            @can('owner-utama')
                                <a href="{{ route('akun.index') }}" class="hover:text-stone-900">
                                    Kelola Akun
                                </a>
                                <a href="{{ route('data-uji.index') }}" class="hover:text-stone-900">
                                    Data Uji
                                </a>
                            @endcan

                            @can('akses-villa')
                                <a href="{{ route('villa.index') }}" class="hover:text-stone-900">
                                    Modul Villa
                                </a>
                            @endcan
                        </nav>
                    @endauth

                    @yield('header-extra')
                </div>

                <div class="flex items-center gap-3 text-sm">
                    @yield('header-actions')

                    @auth
                        <span class="hidden md:inline text-stone-600">
                            {{ auth()->user()->nama }} ({{ auth()->user()->role->label() }})
                        </span>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit"
                                    class="rounded-md border border-stone-300 px-3 py-1.5 text-xs font-medium text-stone-700 hover:bg-stone-100">
                                Keluar
                            </button>
                        </form>
                    @endauth
                </div>
            </div>
        </header>

        <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6">
            @if (session('sukses'))
                <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    {{ session('sukses') }}
                </div>
            @endif

            @if (session('galat'))
                <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    {{ session('galat') }}
                </div>
            @endif

            @yield('content')
            {{ $slot ?? '' }}
        </main>
    </div>

    @stack('scripts')
</body>
</html>
