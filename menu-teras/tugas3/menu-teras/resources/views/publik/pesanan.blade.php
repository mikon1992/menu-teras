@extends('layouts.publik')

@section('title', 'Pesanan ' . $pesanan->nomor_pesanan)

@section('content')
    <div class="space-y-5">
        <div class="rounded-xl border border-stone-200 bg-stone-50 p-4 space-y-2">
            <div class="flex items-center justify-between">
                <span class="text-xs text-stone-500">Nomor Pesanan</span>
                <span class="font-mono text-sm font-bold text-stone-900">{{ $pesanan->nomor_pesanan }}</span>
            </div>
            <div class="flex items-center justify-between text-sm">
                <span class="text-stone-500">Meja</span>
                <span class="font-medium text-stone-900">Meja {{ $pesanan->meja->nomor }}</span>
            </div>
            <div class="flex items-center justify-between text-sm">
                <span class="text-stone-500">Pemesan</span>
                <span class="font-medium text-stone-900">{{ $pesanan->nama_pemesan }}</span>
            </div>
            <div class="flex items-center justify-between text-sm">
                <span class="text-stone-500">Status</span>
                <span class="rounded-full bg-white border border-stone-200 px-2.5 py-0.5 text-xs font-medium text-stone-800">
                    {{ str_replace('_', ' ', ucfirst($pesanan->status->value)) }}
                </span>
            </div>
        </div>

        <div class="rounded-xl border border-stone-200 bg-white p-4 space-y-3">
            <h2 class="text-sm font-semibold text-stone-900">Rincian Item</h2>
            <div class="divide-y divide-stone-100 text-sm">
                @foreach ($pesanan->itemPesanan as $item)
                    <div class="py-2 flex items-start justify-between gap-3">
                        <div>
                            <div class="font-medium text-stone-900">
                                {{ $item->nama_item }}
                                @if ($item->nama_varian)
                                    <span class="text-stone-500">({{ $item->nama_varian }})</span>
                                @endif
                            </div>
                            <div class="text-xs text-stone-500">
                                {{ $item->jumlah }} x Rp {{ number_format($item->harga_satuan, 0, ',', '.') }}
                            </div>
                            @if ($item->catatan)
                                <div class="text-xs text-stone-400">Catatan: {{ $item->catatan }}</div>
                            @endif
                        </div>
                        <div class="font-medium text-stone-900">
                            Rp {{ number_format($item->jumlah * $item->harga_satuan, 0, ',', '.') }}
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="border-t border-stone-200 pt-2.5 flex items-center justify-between font-semibold text-stone-900">
                <span>Total</span>
                <span>Rp {{ number_format($pesanan->total, 0, ',', '.') }}</span>
            </div>
        </div>

        @if ($bolehUbahAtauBatal)
            <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 space-y-3">
                <div class="text-xs text-amber-800">
                    Anda dapat membatalkan pesanan dalam 1 menit setelah dikirim selama tiket belum diterima dapur.
                </div>

                <form method="POST" action="{{ route('publik.pesanan.batal', $pesanan) }}">
                    @csrf
                    <button type="submit"
                            class="w-full rounded-lg border border-rose-300 bg-white px-4 py-2 text-sm font-medium text-rose-700 hover:bg-rose-50">
                        Batalkan Pesanan
                    </button>
                </form>
            </div>
        @endif

        <div class="pt-2">
            <a href="{{ route('home', ['meja' => $pesanan->meja->kode_qr]) }}"
               class="block w-full text-center rounded-lg border border-stone-300 px-4 py-2 text-sm font-medium text-stone-700 hover:bg-stone-100">
                Kembali ke Menu Meja {{ $pesanan->meja->nomor }}
            </a>
        </div>
    </div>
    </div>
    @if (session('token_pesanan'))
    <script>
    localStorage.setItem('mt_pesanan_token', @json(session('token_pesanan')));
    </script>
    @endif
    @endsection
