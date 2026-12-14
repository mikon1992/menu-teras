@extends('layouts.app')

@section('title', 'Dashboard Owner — ' . config('app.name', 'Menu Teras'))

@section('content')
    <div class="space-y-6">
        <div>
            <h1 class="text-xl font-semibold text-stone-900">Dashboard Owner</h1>
            <p class="text-sm text-stone-600">Ringkasan operasional Menu Teras.</p>
        </div>

        @if ($bahanMenipis->isNotEmpty())
            <section class="rounded-xl border border-amber-300 bg-amber-50 p-5 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-sm font-semibold text-amber-900">
                        Peringatan Stok Menipis ({{ $bahanMenipis->count() }} bahan)
                    </h2>
                    <a href="{{ route('stok.index') }}" class="text-xs font-semibold underline text-amber-900">
                        Kelola Stok
                    </a>
                </div>
                <div class="flex flex-wrap gap-2 text-xs">
                    @foreach ($bahanMenipis as $b)
                        <span class="rounded-lg border border-amber-300 bg-white px-3 py-1 font-medium text-amber-900">
                            {{ $b->nama }}: {{ (float) $b->stok }} {{ $b->satuan }} (min {{ (float) $b->stok_minimum }})
                        </span>
                    @endforeach
                </div>
            </section>
        @endif

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-sm">
            <a href="{{ route('stok.index') }}" class="rounded-xl border border-stone-200 bg-white p-4 hover:border-stone-400">
                <div class="font-semibold text-stone-900">Stok & Resep</div>
                <div class="text-xs text-stone-500 mt-1">Kelola bahan baku, resep, dan HPP menu.</div>
            </a>
            <a href="{{ route('keuangan.index') }}" class="rounded-xl border border-stone-200 bg-white p-4 hover:border-stone-400">
                <div class="font-semibold text-stone-900">Keuangan</div>
                <div class="text-xs text-stone-500 mt-1">
                    @if ($saldoLaci !== null)
                        Saldo laci: Rp {{ number_format($saldoLaci, 0, ',', '.') }}
                    @else
                        Belum ada sesi kas terbuka.
                    @endif
                </div>
            </a>
            <a href="{{ route('menu.index') }}" class="rounded-xl border border-stone-200 bg-white p-4 hover:border-stone-400">
                <div class="font-semibold text-stone-900">Kelola Menu</div>
                <div class="text-xs text-stone-500 mt-1">Kategori, item, varian, harga, jam buka.</div>
            </a>
            <a href="{{ route('log.index') }}" class="rounded-xl border border-stone-200 bg-white p-4 hover:border-stone-400">
                <div class="font-semibold text-stone-900">Log & Troubleshooting</div>
                <div class="text-xs text-stone-500 mt-1">Audit aktivitas & pesanan nyangkut.</div>
            </a>
        </div>
    </div>
@endsection
