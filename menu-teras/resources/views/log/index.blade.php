@extends('layouts.app')

@section('title', 'Log Aktivitas & Troubleshooting — ' . config('app.name', 'Menu Teras'))

@section('content')
    <div class="space-y-8">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-xl font-semibold text-stone-900">Log Aktivitas & Penanganan Pesanan Nyangkut</h1>
                <p class="text-sm text-stone-600">Audit seluruh kejadian sistem (append-only) dan penanganan pesanan yang tiketnya tertahan.</p>
            </div>

            <form method="POST" action="{{ route('log.ambang') }}" class="flex items-center gap-2">
                @csrf
                @method('PUT')
                <label for="ambang_pesanan_nyangkut" class="text-xs font-medium text-stone-600">Ambang Nyangkut (mnt)</label>
                <input id="ambang_pesanan_nyangkut" name="ambang_pesanan_nyangkut" type="number" min="1" max="1440"
                       value="{{ old('ambang_pesanan_nyangkut', $ambangNyangkut) }}" required
                       class="w-20 rounded-lg border border-stone-300 bg-white px-2.5 py-1.5 text-sm">
                <button type="submit" class="rounded-lg bg-stone-900 px-3 py-1.5 text-xs font-medium text-white hover:bg-stone-800">
                    Simpan
                </button>
            </form>
        </div>

        @if ($errors->any())
            <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 space-y-1">
                @foreach ($errors->all() as $err)
                    <div>{{ $err }}</div>
                @endforeach
            </div>
        @endif

        <section class="rounded-xl border border-stone-200 bg-white p-5 space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-semibold text-stone-900">
                    Troubleshooting: Pesanan Nyangkut (&gt; {{ $ambangNyangkut }} menit)
                </h2>
                <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800">
                    {{ $pesananNyangkut->count() }} pesanan
                </span>
            </div>

            @if ($pesananNyangkut->isEmpty())
                <p class="text-sm text-stone-500">Tidak ada pesanan yang tiketnya tertahan melewati ambang waktu.</p>
            @else
                <div class="divide-y divide-stone-200">
                    @foreach ($pesananNyangkut as $pesanan)
                        <div class="py-4 space-y-3">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <span class="font-mono text-sm font-bold text-stone-900">{{ $pesanan->nomor_pesanan }}</span>
                                        <span class="rounded-full bg-stone-100 px-2 py-0.5 text-xs text-stone-700">Meja {{ $pesanan->meja?->nomor ?? '-' }}</span>
                                        <span class="text-xs text-stone-500">{{ $pesanan->nama_pemesan }}</span>
                                    </div>
                                    <div class="mt-2 space-y-1 text-xs">
                                        @foreach ($pesanan->tiket as $tiket)
                                            @php
                                                $notif = $tiket->notifikasiTelegram->sortByDesc('id')->first();
                                            @endphp
                                            <div class="flex flex-wrap items-center gap-2 text-stone-700">
                                                <span class="font-semibold uppercase">{{ $tiket->stasiun->value }}</span>
                                                <span class="rounded bg-amber-100 px-1.5 py-0.5 font-medium text-amber-900">{{ $tiket->status->value }}</span>
                                                <span class="text-stone-400">|</span>
                                                <span class="text-stone-500">
                                                    Telegram:
                                                    @if ($notif !== null)
                                                        <span class="rounded px-1.5 py-0.5 font-medium {{ $notif->status_kirim->value === 'terkirim' ? 'bg-emerald-100 text-emerald-800' : ($notif->status_kirim->value === 'gagal' ? 'bg-rose-100 text-rose-800' : 'bg-stone-100 text-stone-700') }}">
                                                            {{ $notif->grup->value }}: {{ $notif->status_kirim->value }} ({{ $notif->percobaan }}x)
                                                        </span>
                                                    @else
                                                        belum ada notifikasi
                                                    @endif
                                                </span>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="{{ route('log.timeline', $pesanan) }}"
                                       class="rounded-lg border border-stone-300 px-3 py-1.5 text-xs font-medium text-stone-700 hover:bg-stone-100">
                                        Timeline
                                    </a>

                                    <form method="POST" action="{{ route('log.void', $pesanan) }}" class="inline-flex items-center gap-1.5">
                                        @csrf
                                        <input name="alasan" type="text" required placeholder="Alasan void wajib"
                                               class="w-44 rounded-lg border border-stone-300 px-2.5 py-1.5 text-xs">
                                        <button type="submit"
                                                class="rounded-lg bg-rose-700 px-3 py-1.5 text-xs font-medium text-white hover:bg-rose-800">
                                            Batalkan (Void)
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="rounded-xl border border-stone-200 bg-white p-5 space-y-4">
            <h2 class="text-base font-semibold text-stone-900">Filter Log Aktivitas</h2>

            <form method="GET" action="{{ route('log.index') }}" class="grid grid-cols-1 sm:grid-cols-6 gap-3 items-end">
                <div>
                    <label class="block text-xs text-stone-600 mb-1">Nomor Pesanan</label>
                    <input name="nomor_pesanan" type="text" value="{{ $filter['nomor_pesanan'] }}" placeholder="ORD-0101"
                           class="w-full rounded-lg border border-stone-300 px-3 py-1.5 text-sm font-mono">
                </div>
                <div>
                    <label class="block text-xs text-stone-600 mb-1">Pelaku</label>
                    <input name="pelaku" type="text" value="{{ $filter['pelaku'] }}" placeholder="nama / username"
                           class="w-full rounded-lg border border-stone-300 px-3 py-1.5 text-sm">
                </div>
                <div>
                    <label class="block text-xs text-stone-600 mb-1">Aksi</label>
                    <select name="aksi" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-1.5 text-sm">
                        <option value="">Semua Aksi</option>
                        @foreach ($daftarAksi as $opsiAksi)
                            <option value="{{ $opsiAksi }}" @selected($filter['aksi'] === $opsiAksi)>{{ $opsiAksi }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs text-stone-600 mb-1">Dari Tanggal</label>
                    <input name="tanggal_mulai" type="date" value="{{ $filter['tanggal_mulai'] }}"
                           class="w-full rounded-lg border border-stone-300 px-3 py-1.5 text-sm">
                </div>
                <div>
                    <label class="block text-xs text-stone-600 mb-1">Sampai Tanggal</label>
                    <input name="tanggal_selesai" type="date" value="{{ $filter['tanggal_selesai'] }}"
                           class="w-full rounded-lg border border-stone-300 px-3 py-1.5 text-sm">
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="flex-1 rounded-lg bg-stone-900 px-3 py-1.5 text-sm font-medium text-white hover:bg-stone-800">
                        Filter
                    </button>
                    <a href="{{ route('log.index') }}" class="rounded-lg border border-stone-300 px-3 py-1.5 text-sm text-stone-700 hover:bg-stone-100">
                        Reset
                    </a>
                </div>
            </form>

            @if ($pesananCocok->isNotEmpty())
                <div class="flex flex-wrap items-center gap-2 pt-1 text-xs">
                    <span class="text-stone-500">Lihat timeline pesanan:</span>
                    @foreach ($pesananCocok as $p)
                        <a href="{{ route('log.timeline', $p) }}"
                           class="rounded-md border border-stone-300 bg-stone-50 px-2.5 py-1 font-mono font-semibold text-stone-800 hover:bg-stone-100">
                            {{ $p->nomor_pesanan }}
                        </a>
                    @endforeach
                </div>
            @endif

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-stone-200 text-sm">
                    <thead class="bg-stone-50 text-left text-xs font-medium uppercase text-stone-500">
                        <tr>
                            <th class="px-3 py-2.5">Waktu (WIB)</th>
                            <th class="px-3 py-2.5">Pelaku</th>
                            <th class="px-3 py-2.5">Aksi</th>
                            <th class="px-3 py-2.5">Entitas</th>
                            <th class="px-3 py-2.5">Detail</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-200">
                        @forelse ($logList as $log)
                            <tr>
                                <td class="px-3 py-2.5 font-mono text-xs whitespace-nowrap">
                                    {{ $log->waktu->timezone('Asia/Jakarta')->format('d/m/Y H:i:s') }} WIB
                                </td>
                                <td class="px-3 py-2.5">
                                    {{ $log->pengguna?->nama ?? 'Pelanggan / Sistem' }}
                                    @if ($log->pengguna)
                                        <span class="text-xs text-stone-400">({{ $log->pengguna->role->value }})</span>
                                    @endif
                                </td>
                                <td class="px-3 py-2.5 font-mono text-xs font-semibold text-stone-900">{{ $log->aksi }}</td>
                                <td class="px-3 py-2.5 text-xs text-stone-600">{{ $log->entitas }} #{{ $log->entitas_id ?? '-' }}</td>
                                <td class="px-3 py-2.5 font-mono text-xs text-stone-600">
                                    {{ json_encode($log->detail, JSON_UNESCAPED_UNICODE) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-3 py-6 text-center text-sm text-stone-500">
                                    Tidak ada catatan log untuk filter ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
