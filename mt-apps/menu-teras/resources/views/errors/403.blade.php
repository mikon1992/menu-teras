@extends('layouts.publik')

@section('title', '403 — Akses Ditolak')

@section('content')
    <div class="py-10 text-center space-y-4">
        <div class="inline-flex h-12 w-12 items-center justify-center rounded-full bg-rose-100 text-rose-700 font-semibold">
            403
        </div>
        <h1 class="text-xl font-semibold text-stone-900">Akses Ditolak</h1>
        <p class="text-sm text-stone-600">
            {{ $exception->getMessage() ?: 'Anda tidak memiliki hak akses untuk membuka halaman ini.' }}
        </p>

        @auth
            <div class="pt-2">
                <a href="{{ route(auth()->user()->role->ruteBeranda()) }}"
                   class="inline-flex items-center rounded-lg bg-stone-900 px-4 py-2 text-sm font-medium text-white hover:bg-stone-800">
                    Kembali ke Beranda
                </a>
            </div>
        @endauth
    </div>
@endsection
