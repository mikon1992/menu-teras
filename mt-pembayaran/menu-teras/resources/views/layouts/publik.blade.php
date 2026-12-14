<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', $title ?? config('app.name', 'Menu Teras'))</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-screen bg-stone-50 text-stone-900 antialiased">
    <div class="min-h-screen max-w-lg mx-auto flex flex-col bg-white shadow-xs">
        <header class="sticky top-0 z-30 bg-white/95 backdrop-blur-xs border-b border-stone-200 px-4 py-3 flex items-center justify-between">
            <span class="font-semibold text-base tracking-tight text-stone-900">
                {{ config('app.name', 'Menu Teras') }}
            </span>
            @yield('header-right')
        </header>

        <main class="flex-1 px-4 py-4">
            @if (session('sukses'))
                <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-sm text-emerald-800">
                    {{ session('sukses') }}
                </div>
            @endif

            @if (session('galat'))
                <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-sm text-rose-800">
                    {{ session('galat') }}
                </div>
            @endif

            @yield('content')
            {{ $slot ?? '' }}
        </main>

        @hasSection('footer')
            <footer class="sticky bottom-0 z-30 bg-white border-t border-stone-200 px-4 py-3">
                @yield('footer')
            </footer>
        @endif
    </div>

    @stack('scripts')
</body>
</html>
