@extends('layouts.publik')

@section('title', 'Masuk Staf — ' . config('app.name', 'Menu Teras'))

@section('content')
    <div class="py-6">
        <div class="mb-6 space-y-1">
            <h1 class="text-xl font-semibold text-stone-900">Masuk Staf</h1>
            <p class="text-sm text-stone-600">Masukkan username dan PIN Anda untuk melanjutkan.</p>
        </div>

        <form method="POST" action="{{ route('login.store') }}" class="space-y-4">
            @csrf

            <div>
                <label for="username" class="block text-sm font-medium text-stone-700 mb-1">
                    Username
                </label>
                <input
                    id="username"
                    name="username"
                    type="text"
                    value="{{ old('username') }}"
                    required
                    autofocus
                    autocomplete="username"
                    class="w-full rounded-lg border border-stone-300 px-3.5 py-2.5 text-sm text-stone-900 focus:border-stone-900 focus:outline-none"
                    placeholder="contoh: kasir"
                >
                @error('username')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="pin" class="block text-sm font-medium text-stone-700 mb-1">
                    PIN
                </label>
                <input
                    id="pin"
                    name="pin"
                    type="password"
                    inputmode="numeric"
                    required
                    autocomplete="current-password"
                    class="w-full rounded-lg border border-stone-300 px-3.5 py-2.5 text-sm text-stone-900 focus:border-stone-900 focus:outline-none"
                    placeholder="Masukkan PIN"
                >
                @error('pin')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <button
                type="submit"
                class="w-full rounded-lg bg-stone-900 px-4 py-2.5 text-sm font-medium text-white hover:bg-stone-800 transition"
            >
                Masuk
            </button>
        </form>
    </div>
@endsection
