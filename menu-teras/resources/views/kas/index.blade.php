@extends('layouts.app')

@section('title', 'Kas Laci — ' . config('app.name', 'Menu Teras'))

@section('content')
    <div class="space-y-8">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-xl font-semibold text-stone-900">Kas Laci (Buka / Tutup Kas)</h1>
                <p class="text-sm text-stone-600">Kelola sesi kas terbuka, verifikasi bukti transfer, dan riwayat tutup kas.</p>
            </div>
            <a href="{{ route('pos.index') }}" class="rounded-lg border border-stone-300 px-3.5 py-2 text-sm font-medium text-stone-700 hover:bg-stone-100">
                Kembali ke POS
            </a>
        </div>

        @if ($errors->any())
            <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 space-y-1">
                @foreach ($errors->all() as $err)
                    <div>{{ $err }}</div>
                @endforeach
            </div>
        @endif

        @if ($sesiTerbuka === null)
            <section class="max-w-md rounded-xl border border-stone-200 bg-white p-6 space-y-4">
                <h2 class="text-base font-semibold text-stone-900">Buka Sesi Kas Baru</h2>
                <p class="text-xs text-stone-500">Belum ada sesi kas terbuka saat ini.</p>

                <form method="POST" action="{{ route('kas.buka') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label for="modal_awal" class="block text-sm font-medium text-stone-700 mb-1">
                            Modal Awal Laci (Rp)
                        </label>
                        <input id="modal_awal" name="modal_awal" type="number" min="0" value="{{ old('modal_awal', 0) }}" required
                               class="w-full rounded-lg border border-stone-300 px-3.5 py-2 text-sm">
                    </div>

                    <button type="submit" class="w-full rounded-lg bg-stone-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-stone-800">
                        Buka Sesi Kas
                    </button>
                </form>
            </section>
        @else
            <section class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="rounded-xl border border-stone-200 bg-white p-6 space-y-4">
                    <div class="flex items-center justify-between">
                        <h2 class="text-base font-semibold text-stone-900">Sesi Kas Aktif #{{ $sesiTerbuka->id }}</h2>
                        <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-800">Terbuka</span>
                    </div>

                    <dl class="space-y-2 text-sm">
                        <div class="flex justify-between">
                            <dt class="text-stone-500">Kasir Pembuka</dt>
                            <dd class="font-medium text-stone-900">{{ $sesiTerbuka->kasir->nama }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-stone-500">Waktu Buka</dt>
                            <dd class="font-mono text-stone-800">{{ $sesiTerbuka->waktu_buka->format('d/m/Y H:i') }} WIB</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-stone-500">Modal Awal</dt>
                            <dd class="font-medium text-stone-900">Rp {{ number_format($sesiTerbuka->modal_awal, 0, ',', '.') }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-stone-500">+ Pembayaran Tunai Lunas</dt>
                            <dd class="font-medium text-emerald-700">Rp {{ number_format($rincian['pembayaran_tunai'] ?? 0, 0, ',', '.') }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-stone-500">+ Setoran Modal Laci</dt>
                            <dd class="font-medium text-emerald-700">Rp {{ number_format($rincian['setoran_modal'] ?? 0, 0, ',', '.') }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-stone-500">- Pengeluaran / HPP / Prive Laci</dt>
                            <dd class="font-medium text-rose-700">Rp {{ number_format($rincian['pengeluaran_laci'] ?? 0, 0, ',', '.') }}</dd>
                        </div>
                        <div class="flex justify-between border-t border-stone-200 pt-2.5 text-base font-semibold">
                            <dt class="text-stone-900">Saldo Seharusnya</dt>
                            <dd class="text-stone-900">Rp {{ number_format((int) $saldoSeharusnya, 0, ',', '.') }}</dd>
                        </div>
                    </dl>
                </div>

                <div class="rounded-xl border border-stone-200 bg-white p-6 space-y-4">
                    <h2 class="text-base font-semibold text-stone-900">Tutup Sesi Kas</h2>

                    @if ($pesananTanpaBukti->isNotEmpty())
                        <div class="rounded-lg border border-rose-200 bg-rose-50 p-4 space-y-2 text-sm text-rose-800">
                            <div class="font-semibold">Tidak dapat tutup kas: ada pesanan transfer lunas tanpa bukti transfer</div>
                            <ul class="list-disc list-inside text-xs space-y-1">
                                @foreach ($pesananTanpaBukti as $p)
                                    <li>
                                        <span class="font-mono font-semibold">{{ $p->nomor_pesanan }}</span>
                                        (Meja {{ $p->meja?->nomor ?? '-' }}, Rp {{ number_format($p->total, 0, ',', '.') }})
                                    </li>
                                @endforeach
                            </ul>
                            <div>
                                <a href="{{ route('bukti.index') }}" class="inline-block text-xs font-semibold underline text-rose-900">
                                    Unggah bukti transfer sekarang
                                </a>
                            </div>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('kas.tutup', $sesiTerbuka) }}" class="space-y-4">
                        @csrf
                        <div>
                            <label for="uang_fisik" class="block text-sm font-medium text-stone-700 mb-1">
                                Uang Fisik di Laci (Rp)
                            </label>
                            <input id="uang_fisik" name="uang_fisik" type="number" min="0" value="{{ old('uang_fisik') }}" required
                                   class="w-full rounded-lg border border-stone-300 px-3.5 py-2 text-sm">
                        </div>

                        <button type="submit" class="w-full rounded-lg bg-rose-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-rose-800">
                            Tutup Sesi Kas
                        </button>
                    </form>
                </div>
            </section>
        @endif

        <section class="rounded-xl border border-stone-200 bg-white p-6 space-y-4">
            <h2 class="text-base font-semibold text-stone-900">Riwayat Sesi Kas</h2>

            @if ($riwayatSesi->isEmpty())
                <p class="text-sm text-stone-500">Belum ada riwayat sesi kas.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-stone-200 text-sm">
                        <thead class="bg-stone-50 text-left text-xs font-medium uppercase text-stone-500">
                            <tr>
                                <th class="px-3 py-2.5">ID</th>
                                <th class="px-3 py-2.5">Kasir</th>
                                <th class="px-3 py-2.5">Buka</th>
                                <th class="px-3 py-2.5">Tutup</th>
                                <th class="px-3 py-2.5">Modal Awal</th>
                                <th class="px-3 py-2.5">Uang Fisik</th>
                                <th class="px-3 py-2.5">Selisih</th>
                                <th class="px-3 py-2.5">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-200">
                            @foreach ($riwayatSesi as $sesi)
                                <tr>
                                    <td class="px-3 py-2.5 font-mono">#{{ $sesi->id }}</td>
                                    <td class="px-3 py-2.5">{{ $sesi->kasir->nama }}</td>
                                    <td class="px-3 py-2.5 font-mono text-xs">{{ $sesi->waktu_buka->format('d/m H:i') }}</td>
                                    <td class="px-3 py-2.5 font-mono text-xs">{{ $sesi->waktu_tutup?->format('d/m H:i') ?? '-' }}</td>
                                    <td class="px-3 py-2.5">Rp {{ number_format($sesi->modal_awal, 0, ',', '.') }}</td>
                                    <td class="px-3 py-2.5">{{ $sesi->uang_fisik !== null ? 'Rp ' . number_format($sesi->uang_fisik, 0, ',', '.') : '-' }}</td>
                                    <td class="px-3 py-2.5 font-medium {{ ($sesi->selisih ?? 0) < 0 ? 'text-rose-700' : 'text-stone-900' }}">
                                        {{ $sesi->selisih !== null ? 'Rp ' . number_format($sesi->selisih, 0, ',', '.') : '-' }}
                                    </td>
                                    <td class="px-3 py-2.5">
                                        @if ($sesi->waktu_tutup === null)
                                            <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-medium text-emerald-800">Terbuka</span>
                                        @else
                                            <span class="rounded-full bg-stone-100 px-2 py-0.5 text-xs font-medium text-stone-700">Tutup</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
@endsection
