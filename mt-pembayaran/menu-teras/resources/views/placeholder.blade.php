@extends('layouts.app')

@section('title', $judul . ' — ' . config('app.name', 'Menu Teras'))

@section('content')
    <div class="rounded-xl border border-stone-200 bg-white p-6 space-y-2">
        <h1 class="text-xl font-semibold text-stone-900">{{ $judul }}</h1>
        <p class="text-sm text-stone-600">{{ $deskripsi }}</p>
        <p class="text-xs text-stone-400">Halaman placeholder — akan dilengkapi pada modul berikutnya.</p>
    </div>
@endsection
