@extends('layouts.app')

@section('title', 'Pindai Pesanan')

@section('content')
    <div class="mx-auto max-w-xl space-y-5">
        <div>
            <h1 class="text-xl font-semibold text-stone-900">Pindai Pesanan</h1>
            <p class="mt-1 text-sm text-stone-600">Pindai QR pelanggan atau masukkan kode 6 karakter.</p>
        </div>

        @if ($errors->any())
            <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <section class="rounded-xl border border-stone-200 bg-white p-5 space-y-3">
            <div id="qr-reader" class="overflow-hidden rounded-lg"></div>
            <p id="qr-scan-message" class="text-sm text-stone-600" aria-live="polite">
                Izinkan akses kamera untuk memindai QR.
            </p>
        </section>

        <form method="POST" action="{{ route('pos.scan.kode') }}" class="rounded-xl border border-stone-200 bg-white p-5 space-y-3">
            @csrf
            <label for="kode_pendek" class="block text-sm font-medium text-stone-800">Kode Pesanan</label>
            <div class="flex gap-2">
                <input id="kode_pendek" name="kode_pendek" type="text" maxlength="6" minlength="6"
                       value="{{ old('kode_pendek') }}" autocomplete="off" autocapitalize="characters" required
                       class="min-w-0 flex-1 rounded-lg border border-stone-300 px-3 py-2 font-mono uppercase tracking-widest">
                <button type="submit" class="rounded-lg bg-stone-900 px-4 py-2 text-sm font-medium text-white">
                    Cari
                </button>
            </div>
        </form>

        <a href="{{ route('pos.index') }}" class="inline-block text-sm text-stone-600 hover:text-stone-900">Kembali ke POS</a>
    </div>
@endsection
