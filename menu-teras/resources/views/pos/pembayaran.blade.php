@extends('layouts.app')

@section('title', 'Pembayaran ' . $pesanan->nomor_pesanan)

@section('content')
    <div class="mx-auto max-w-xl space-y-5">
        <div>
            <h1 class="text-xl font-semibold text-stone-900">Terima Pembayaran</h1>
            <p class="mt-1 text-sm text-stone-600">
                {{ $pesanan->nomor_pesanan }} · {{ $pesanan->nama_pemesan }}
                @if ($pesanan->meja)
                    · Meja {{ $pesanan->meja?->nomor ?? '-' }}
                @endif
            </p>
        </div>

        @if ($errors->any())
            <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <section class="rounded-xl border border-stone-200 bg-white p-5">
            <div class="divide-y divide-stone-100">
                @foreach ($pesanan->itemPesanan as $item)
                    <div class="flex justify-between gap-3 py-2 text-sm">
                        <span>{{ $item->jumlah }} × {{ $item->nama_item }}{{ $item->nama_varian ? ' (' . $item->nama_varian . ')' : '' }}</span>
                        <span class="whitespace-nowrap">Rp {{ number_format($item->jumlah * $item->harga_satuan, 0, ',', '.') }}</span>
                    </div>
                @endforeach
            </div>
            <div class="mt-3 flex justify-between border-t border-stone-200 pt-3 font-semibold">
                <span>Total</span>
                <span>Rp {{ number_format($pesanan->total, 0, ',', '.') }}</span>
            </div>
        </section>

        <form method="POST" action="{{ route('pos.pesanan.bayar', $pesanan) }}" class="rounded-xl border border-stone-200 bg-white p-5 space-y-4">
            @csrf
            <input type="hidden" name="versi" value="{{ $pesanan->versi }}">

            <div>
                <label for="metode_bayar" class="mb-1 block text-sm font-medium text-stone-800">Metode Pembayaran</label>
                <select id="metode_bayar" name="metode_bayar" required class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm">
                    @foreach (\App\Enums\MetodeBayar::cases() as $metode)
                        <option value="{{ $metode->value }}">{{ ucfirst($metode->value) }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="uang_diterima" class="mb-1 block text-sm font-medium text-stone-800">Uang Tunai Diterima (jika tunai)</label>
                <input id="uang_diterima" name="uang_diterima" type="number" min="{{ $pesanan->total }}" step="1"
                       class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
            </div>

            <button type="submit" class="w-full rounded-lg bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-800">
                Terima Pembayaran
            </button>
        </form>
    </div>
@endsection
