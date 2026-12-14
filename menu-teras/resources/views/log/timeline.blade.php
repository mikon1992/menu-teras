@extends('layouts.app')

@section('title', 'Timeline ' . $pesanan->nomor_pesanan . ' — ' . config('app.name', 'Menu Teras'))

@section('content')
    <div class="max-w-3xl mx-auto space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-xl font-semibold text-stone-900">Timeline Pesanan {{ $pesanan->nomor_pesanan }}</h1>
                <p class="text-sm text-stone-600">
                    Meja {{ $pesanan->meja?->nomor ?? '-' }} · {{ $pesanan->nama_pemesan }} · Status: {{ $pesanan->status->value }}
                </p>
            </div>
            <a href="{{ route('log.index', ['nomor_pesanan' => $pesanan->nomor_pesanan]) }}"
               class="rounded-lg border border-stone-300 px-3 py-1.5 text-sm font-medium text-stone-700 hover:bg-stone-100">
                Kembali ke Log
            </a>
        </div>

        <div class="rounded-xl border border-stone-200 bg-white p-6 space-y-4">
            @forelse ($timeline as $item)
                <div class="border-l-2 border-stone-300 pl-4 pb-4 last:pb-0 space-y-1">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="font-mono text-xs font-semibold text-stone-900">{{ $item->aksi }}</span>
                        <span class="font-mono text-xs text-stone-500">
                            {{ $item->waktu->timezone('Asia/Jakarta')->format('d/m/Y H:i:s') }} WIB
                        </span>
                    </div>
                    <div class="text-xs text-stone-700">
                        Pelaku: <span class="font-medium">{{ $item->pengguna?->nama ?? 'Pelanggan / Sistem' }}</span>
                    </div>
                    @if (! empty($item->detail))
                        <div class="font-mono text-xs text-stone-500">
                            {{ json_encode($item->detail, JSON_UNESCAPED_UNICODE) }}
                        </div>
                    @endif
                </div>
            @empty
                <p class="text-sm text-stone-500">Belum ada aktivitas tercatat untuk pesanan ini.</p>
            @endforelse
        </div>
    </div>
@endsection
