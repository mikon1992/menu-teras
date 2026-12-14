@extends('layouts.app')

@section('title', 'Data Uji — ' . config('app.name', 'Menu Teras'))

@section('content')
    <div class="space-y-6">
        <div>
            <h1 class="text-xl font-semibold text-stone-900">Data Uji</h1>
            <p class="mt-1 text-sm text-stone-600">
                Hapus pesanan uji (is_uji=true) bersama item pesanan dan tiketnya. Data riil tidak tersentuh.
            </p>
        </div>

        <section class="rounded-xl border border-stone-200 bg-white p-5">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <p class="text-sm font-medium text-stone-700">Jumlah pesanan uji</p>
                    <p class="mt-1 text-2xl font-semibold text-stone-900" data-testid="jumlah-pesanan-uji">
                        {{ $jumlahPesananUji }}
                    </p>
                </div>
                <span class="rounded-full bg-stone-100 px-3 py-1 text-xs font-medium text-stone-700">
                    Hanya pesanan is_uji=true
                </span>
            </div>

            <p class="mt-3 text-xs text-stone-600">
                Per penghapusan, sistem menghapus pesanan uji, item pesanan, dan tiketnya dalam satu transaksi,
                lalu memberi tahu sinkronisasi Apps Script. Pesanan dengan is_uji=false tidak tersentuh.
            </p>
        </section>

        <section class="rounded-xl border border-rose-200 bg-rose-50 p-5">
            <h2 class="text-sm font-semibold text-rose-900">Hapus data uji</h2>
            <p class="mt-1 text-sm text-rose-800">
                Tindakan ini permanen untuk pesanan uji. Ketik HAPUS pada kotak di bawah untuk mengonfirmasi.
            </p>

            <form method="POST" action="{{ route('data-uji.hapus') }}" class="mt-4 space-y-3">
                @csrf

                <div>
                    <label for="konfirmasi" class="mb-1 block text-sm font-medium text-rose-900">
                        Konfirmasi (ketik HAPUS)
                    </label>
                    <input id="konfirmasi" name="konfirmasi" type="text" required
                           value="{{ old('konfirmasi') }}" placeholder="HAPUS" autocomplete="off"
                           class="w-full rounded-lg border border-rose-300 bg-white px-3.5 py-2 text-sm text-stone-900 focus:border-rose-600 focus:outline-none">
                    @error('konfirmasi')
                        <p class="mt-1 text-xs text-rose-700">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit"
                        class="inline-flex items-center rounded-lg bg-rose-700 px-4 py-2 text-sm font-medium text-white hover:bg-rose-800">
                    Hapus data uji
                </button>
            </form>
        </section>
    </div>
@endsection