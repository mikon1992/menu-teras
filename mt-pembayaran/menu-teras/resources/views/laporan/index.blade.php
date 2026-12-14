@extends('layouts.app')

@section('title', 'Laporan Owner — ' . config('app.name', 'Menu Teras'))

@section('content')
    <div class="space-y-6">
        <div>
            <h1 class="text-xl font-semibold text-stone-900">Laporan Bisnis & Keuangan (UI-16)</h1>
            <p class="text-sm text-stone-600">Lima laporan langsung dari tabel transaksi (WIB).</p>
        </div>

        <div class="border-b border-stone-200 flex flex-wrap gap-3 text-sm font-medium">
            @php
                $tabs = [
                    'laba_rugi' => 'RPT-01 Laba-Rugi',
                    'arus_kas' => 'RPT-02 Arus Kas',
                    'analitik' => 'RPT-03 Analitik Penjualan',
                    'selisih_kas' => 'RPT-04 Selisih Tutup Kas',
                    'stok_hpp' => 'RPT-05 Stok & HPP Bahan',
                ];
            @endphp
            @foreach ($tabs as $kode => $label)
                <a href="{{ route('laporan.index', ['tab' => $kode, 'tanggal_mulai' => $mulai, 'tanggal_selesai' => $selesai]) }}"
                   class="border-b-2 pb-2.5 {{ $tab === $kode ? 'border-stone-900 text-stone-900' : 'border-transparent text-stone-500 hover:text-stone-900' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        @if ($tab === 'laba_rugi')
            <section class="space-y-5">
                <form method="GET" action="{{ route('laporan.index') }}" class="flex flex-wrap items-end gap-3 rounded-xl border border-stone-200 bg-white p-4">
                    <input type="hidden" name="tab" value="laba_rugi">
                    <div>
                        <label class="block text-xs text-stone-600 mb-1">Dari Tanggal</label>
                        <input type="date" name="tanggal_mulai" value="{{ $mulai }}" class="rounded-lg border border-stone-300 px-3 py-1.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs text-stone-600 mb-1">Sampai Tanggal</label>
                        <input type="date" name="tanggal_selesai" value="{{ $selesai }}" class="rounded-lg border border-stone-300 px-3 py-1.5 text-sm">
                    </div>
                    <button type="submit" class="rounded-lg bg-stone-900 px-4 py-1.5 text-sm font-medium text-white">Tampilkan</button>
                    <a href="{{ route('laporan.laba-rugi.pdf', ['tanggal_mulai' => $mulai, 'tanggal_selesai' => $selesai]) }}"
                       class="rounded-lg border border-stone-300 px-3 py-1.5 text-sm text-stone-700 hover:bg-stone-100">Ekspor PDF</a>
                    <a href="{{ route('laporan.laba-rugi.excel', ['tanggal_mulai' => $mulai, 'tanggal_selesai' => $selesai]) }}"
                       class="rounded-lg border border-stone-300 px-3 py-1.5 text-sm text-stone-700 hover:bg-stone-100">Ekspor Excel</a>
                </form>

                <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
                    <div class="rounded-xl border border-stone-200 bg-white p-4">
                        <div class="text-xs text-stone-500">Pendapatan</div>
                        <div class="mt-1 text-lg font-semibold">Rp {{ number_format($labaRugi['periode_ini']['pendapatan'], 0, ',', '.') }}</div>
                        <div class="text-xs text-stone-400">Sebelumnya: Rp {{ number_format($labaRugi['periode_sebelum']['pendapatan'], 0, ',', '.') }}</div>
                    </div>
                    <div class="rounded-xl border border-stone-200 bg-white p-4">
                        <div class="text-xs text-stone-500">HPP</div>
                        <div class="mt-1 text-lg font-semibold">Rp {{ number_format($labaRugi['periode_ini']['hpp'], 0, ',', '.') }}</div>
                        <div class="text-xs text-stone-400">Sebelumnya: Rp {{ number_format($labaRugi['periode_sebelum']['hpp'], 0, ',', '.') }}</div>
                    </div>
                    <div class="rounded-xl border border-stone-200 bg-white p-4">
                        <div class="text-xs text-stone-500">Pengeluaran</div>
                        <div class="mt-1 text-lg font-semibold">Rp {{ number_format($labaRugi['periode_ini']['pengeluaran'], 0, ',', '.') }}</div>
                        <div class="text-xs text-stone-400">Sebelumnya: Rp {{ number_format($labaRugi['periode_sebelum']['pengeluaran'], 0, ',', '.') }}</div>
                    </div>
                    <div class="rounded-xl border border-stone-200 bg-white p-4">
                        <div class="text-xs text-stone-500">Laba Bersih ({{ $labaRugi['jumlah_hari'] }} hari)</div>
                        <div class="mt-1 text-lg font-semibold {{ $labaRugi['periode_ini']['laba_bersih'] < 0 ? 'text-rose-700' : 'text-emerald-700' }}">
                            Rp {{ number_format($labaRugi['periode_ini']['laba_bersih'], 0, ',', '.') }}
                        </div>
                        <div class="text-xs text-stone-500">
                            Selisih vs {{ $labaRugi['sebelum_mulai'] }}..{{ $labaRugi['sebelum_selesai'] }}:
                            Rp {{ number_format($labaRugi['selisih_laba'], 0, ',', '.') }}
                        </div>
                    </div>
                </div>

                <div class="rounded-xl border border-stone-200 bg-white p-5">
                    <canvas id="chart-laba-rugi" height="90"></canvas>
                </div>

                <div class="overflow-x-auto rounded-xl border border-stone-200 bg-white">
                    <table class="min-w-full divide-y divide-stone-200 text-sm">
                        <thead class="bg-stone-50 text-left text-xs uppercase text-stone-500">
                            <tr>
                                <th class="px-3 py-2.5">Tanggal</th>
                                <th class="px-3 py-2.5 text-right">Pendapatan</th>
                                <th class="px-3 py-2.5 text-right">HPP</th>
                                <th class="px-3 py-2.5 text-right">Pengeluaran</th>
                                <th class="px-3 py-2.5 text-right">Laba Bersih</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-200">
                            @foreach ($labaRugi['harian'] as $baris)
                                <tr>
                                    <td class="px-3 py-2 font-mono text-xs">{{ $baris['tanggal'] }}</td>
                                    <td class="px-3 py-2 text-right">Rp {{ number_format($baris['pendapatan'], 0, ',', '.') }}</td>
                                    <td class="px-3 py-2 text-right">Rp {{ number_format($baris['hpp'], 0, ',', '.') }}</td>
                                    <td class="px-3 py-2 text-right">Rp {{ number_format($baris['pengeluaran'], 0, ',', '.') }}</td>
                                    <td class="px-3 py-2 text-right font-semibold">Rp {{ number_format($baris['laba_bersih'], 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @elseif ($tab === 'arus_kas')
            <section class="space-y-5">
                <form method="GET" action="{{ route('laporan.index') }}" class="flex flex-wrap items-end gap-3 rounded-xl border border-stone-200 bg-white p-4">
                    <input type="hidden" name="tab" value="arus_kas">
                    <div>
                        <label class="block text-xs text-stone-600 mb-1">Dari Tanggal</label>
                        <input type="date" name="tanggal_mulai" value="{{ $mulai }}" class="rounded-lg border border-stone-300 px-3 py-1.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs text-stone-600 mb-1">Sampai Tanggal</label>
                        <input type="date" name="tanggal_selesai" value="{{ $selesai }}" class="rounded-lg border border-stone-300 px-3 py-1.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs text-stone-600 mb-1">Sumber Dana</label>
                        <select name="sumber_dana" class="rounded-lg border border-stone-300 bg-white px-3 py-1.5 text-sm">
                            <option value="">Semua</option>
                            <option value="laci_kasir" @selected($arusKas['sumber_dana'] === 'laci_kasir')>Laci Kasir</option>
                            <option value="rekening_bank" @selected($arusKas['sumber_dana'] === 'rekening_bank')>Rekening Bank</option>
                        </select>
                    </div>
                    <button type="submit" class="rounded-lg bg-stone-900 px-4 py-1.5 text-sm font-medium text-white">Tampilkan</button>
                    <a href="{{ route('laporan.arus-kas.pdf', request()->query()) }}" class="rounded-lg border border-stone-300 px-3 py-1.5 text-sm">Ekspor PDF</a>
                    <a href="{{ route('laporan.arus-kas.excel', request()->query()) }}" class="rounded-lg border border-stone-300 px-3 py-1.5 text-sm">Ekspor Excel</a>
                </form>

                <div class="overflow-x-auto rounded-xl border border-stone-200 bg-white">
                    <table class="min-w-full divide-y divide-stone-200 text-xs">
                        <thead class="bg-stone-50 text-left uppercase text-stone-500">
                            <tr>
                                <th class="px-3 py-2.5">Tanggal</th>
                                <th class="px-3 py-2.5 text-right">Laci Awal</th>
                                <th class="px-3 py-2.5 text-right">Laci Masuk</th>
                                <th class="px-3 py-2.5 text-right">Laci Keluar</th>
                                <th class="px-3 py-2.5 text-right">Laci Akhir</th>
                                <th class="px-3 py-2.5 text-right">Bank Awal</th>
                                <th class="px-3 py-2.5 text-right">Bank Masuk</th>
                                <th class="px-3 py-2.5 text-right">Bank Keluar</th>
                                <th class="px-3 py-2.5 text-right">Bank Akhir</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-200">
                            @foreach ($arusKas['baris'] as $b)
                                <tr>
                                    <td class="px-3 py-2 font-mono">{{ $b['tanggal'] }}</td>
                                    <td class="px-3 py-2 text-right">Rp {{ number_format($b['laci_awal'], 0, ',', '.') }}</td>
                                    <td class="px-3 py-2 text-right text-emerald-700">Rp {{ number_format($b['laci_masuk'], 0, ',', '.') }}</td>
                                    <td class="px-3 py-2 text-right text-rose-700">Rp {{ number_format($b['laci_keluar'], 0, ',', '.') }}</td>
                                    <td class="px-3 py-2 text-right font-semibold">Rp {{ number_format($b['laci_akhir'], 0, ',', '.') }}</td>
                                    <td class="px-3 py-2 text-right">Rp {{ number_format($b['bank_awal'], 0, ',', '.') }}</td>
                                    <td class="px-3 py-2 text-right text-emerald-700">Rp {{ number_format($b['bank_masuk'], 0, ',', '.') }}</td>
                                    <td class="px-3 py-2 text-right text-rose-700">Rp {{ number_format($b['bank_keluar'], 0, ',', '.') }}</td>
                                    <td class="px-3 py-2 text-right font-semibold">Rp {{ number_format($b['bank_akhir'], 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @elseif ($tab === 'analitik')
            <section class="space-y-5">
                <form method="GET" action="{{ route('laporan.index') }}" class="flex flex-wrap items-end gap-3 rounded-xl border border-stone-200 bg-white p-4">
                    <input type="hidden" name="tab" value="analitik">
                    <div>
                        <label class="block text-xs text-stone-600 mb-1">Dari Tanggal</label>
                        <input type="date" name="tanggal_mulai" value="{{ $mulai }}" class="rounded-lg border border-stone-300 px-3 py-1.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs text-stone-600 mb-1">Sampai Tanggal</label>
                        <input type="date" name="tanggal_selesai" value="{{ $selesai }}" class="rounded-lg border border-stone-300 px-3 py-1.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs text-stone-600 mb-1">Kategori</label>
                        <select name="kategori_id" class="rounded-lg border border-stone-300 bg-white px-3 py-1.5 text-sm">
                            <option value="">Semua Kategori</option>
                            @foreach ($kategoriList as $kat)
                                <option value="{{ $kat->id }}" @selected($analitik['kategori_id'] === $kat->id)>{{ $kat->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="rounded-lg bg-stone-900 px-4 py-1.5 text-sm font-medium text-white">Tampilkan</button>
                    <a href="{{ route('laporan.analitik.pdf', request()->query()) }}" class="rounded-lg border border-stone-300 px-3 py-1.5 text-sm">Ekspor PDF</a>
                    <a href="{{ route('laporan.analitik.excel', request()->query()) }}" class="rounded-lg border border-stone-300 px-3 py-1.5 text-sm">Ekspor Excel</a>
                </form>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="rounded-xl border border-stone-200 bg-white p-4">
                        <div class="text-xs text-stone-500">Metode Bayar Tunai</div>
                        <div class="mt-1 text-lg font-semibold">{{ $analitik['metode_bayar']['tunai_persen'] }}% ({{ $analitik['metode_bayar']['tunai_jumlah'] }} pesanan)</div>
                    </div>
                    <div class="rounded-xl border border-stone-200 bg-white p-4">
                        <div class="text-xs text-stone-500">Metode Bayar Transfer</div>
                        <div class="mt-1 text-lg font-semibold">{{ $analitik['metode_bayar']['transfer_persen'] }}% ({{ $analitik['metode_bayar']['transfer_jumlah'] }} pesanan)</div>
                    </div>
                </div>

                <div class="rounded-xl border border-stone-200 bg-white p-5">
                    <h2 class="text-sm font-semibold text-stone-900 mb-3">Grafik Jam Ramai (WIB)</h2>
                    <canvas id="chart-jam-ramai" height="90"></canvas>
                </div>

                <div class="overflow-x-auto rounded-xl border border-stone-200 bg-white">
                    <table class="min-w-full divide-y divide-stone-200 text-sm">
                        <thead class="bg-stone-50 text-left text-xs uppercase text-stone-500">
                            <tr>
                                <th class="px-3 py-2.5">Menu Terlaris</th>
                                <th class="px-3 py-2.5 text-right">Jumlah Terjual</th>
                                <th class="px-3 py-2.5 text-right">Omzet</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-200">
                            @foreach ($analitik['menu_terlaris'] as $m)
                                <tr>
                                    <td class="px-3 py-2 font-medium">{{ $m['nama_item'] }}</td>
                                    <td class="px-3 py-2 text-right">{{ $m['jumlah'] }}</td>
                                    <td class="px-3 py-2 text-right">Rp {{ number_format($m['omzet'], 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @elseif ($tab === 'selisih_kas')
            <section class="space-y-5">
                <form method="GET" action="{{ route('laporan.index') }}" class="flex flex-wrap items-end gap-3 rounded-xl border border-stone-200 bg-white p-4">
                    <input type="hidden" name="tab" value="selisih_kas">
                    <div>
                        <label class="block text-xs text-stone-600 mb-1">Dari Tanggal</label>
                        <input type="date" name="tanggal_mulai" value="{{ $mulai }}" class="rounded-lg border border-stone-300 px-3 py-1.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs text-stone-600 mb-1">Sampai Tanggal</label>
                        <input type="date" name="tanggal_selesai" value="{{ $selesai }}" class="rounded-lg border border-stone-300 px-3 py-1.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs text-stone-600 mb-1">Kasir</label>
                        <select name="kasir_id" class="rounded-lg border border-stone-300 bg-white px-3 py-1.5 text-sm">
                            <option value="">Semua Kasir</option>
                            @foreach ($selisihKas['daftar_kasir'] as $k)
                                <option value="{{ $k->id }}" @selected($selisihKas['kasir_id'] === $k->id)>{{ $k->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="rounded-lg bg-stone-900 px-4 py-1.5 text-sm font-medium text-white">Tampilkan</button>
                    <a href="{{ route('laporan.selisih-kas.excel', request()->query()) }}" class="rounded-lg border border-stone-300 px-3 py-1.5 text-sm">Ekspor Excel</a>
                </form>

                <div class="overflow-x-auto rounded-xl border border-stone-200 bg-white">
                    <table class="min-w-full divide-y divide-stone-200 text-sm">
                        <thead class="bg-stone-50 text-left text-xs uppercase text-stone-500">
                            <tr>
                                <th class="px-3 py-2.5">Kasir</th>
                                <th class="px-3 py-2.5">Buka - Tutup</th>
                                <th class="px-3 py-2.5 text-right">Modal Awal</th>
                                <th class="px-3 py-2.5 text-right">Saldo Seharusnya</th>
                                <th class="px-3 py-2.5 text-right">Uang Fisik</th>
                                <th class="px-3 py-2.5 text-right">Selisih</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-200">
                            @foreach ($selisihKas['baris'] as $b)
                                <tr>
                                    <td class="px-3 py-2 font-medium">{{ $b['kasir'] }}</td>
                                    <td class="px-3 py-2 font-mono text-xs">{{ $b['waktu_buka'] }} - {{ $b['waktu_tutup'] }}</td>
                                    <td class="px-3 py-2 text-right">Rp {{ number_format($b['modal_awal'], 0, ',', '.') }}</td>
                                    <td class="px-3 py-2 text-right">Rp {{ number_format($b['saldo_seharusnya'], 0, ',', '.') }}</td>
                                    <td class="px-3 py-2 text-right">Rp {{ number_format($b['uang_fisik'], 0, ',', '.') }}</td>
                                    <td class="px-3 py-2 text-right font-semibold {{ $b['status_selisih'] === 'minus' ? 'text-rose-700' : ($b['status_selisih'] === 'plus' ? 'text-emerald-700' : 'text-stone-900') }}">
                                        {{ $b['status_selisih'] === 'plus' ? '+' : '' }}Rp {{ number_format($b['selisih'], 0, ',', '.') }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @else
            <section class="space-y-5">
                <form method="GET" action="{{ route('laporan.index') }}" class="flex flex-wrap items-end gap-3 rounded-xl border border-stone-200 bg-white p-4">
                    <input type="hidden" name="tab" value="stok_hpp">
                    <div>
                        <label class="block text-xs text-stone-600 mb-1">Kategori Menu</label>
                        <select name="kategori_id" class="rounded-lg border border-stone-300 bg-white px-3 py-1.5 text-sm">
                            <option value="">Semua Kategori</option>
                            @foreach ($kategoriList as $kat)
                                <option value="{{ $kat->id }}" @selected($stokHpp['kategori_id'] === $kat->id)>{{ $kat->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <label class="inline-flex items-center gap-2 text-sm text-stone-700 pb-1.5">
                        <input type="checkbox" name="hanya_menipis" value="1" @checked($stokHpp['hanya_menipis'])>
                        <span>Hanya Stok Menipis</span>
                    </label>
                    <button type="submit" class="rounded-lg bg-stone-900 px-4 py-1.5 text-sm font-medium text-white">Tampilkan</button>
                    <a href="{{ route('laporan.stok-hpp.excel', request()->query()) }}" class="rounded-lg border border-stone-300 px-3 py-1.5 text-sm">Ekspor Excel</a>
                </form>

                <div class="overflow-x-auto rounded-xl border border-stone-200 bg-white">
                    <table class="min-w-full divide-y divide-stone-200 text-sm">
                        <thead class="bg-stone-50 text-left text-xs uppercase text-stone-500">
                            <tr>
                                <th class="px-3 py-2.5">Bahan</th>
                                <th class="px-3 py-2.5 text-right">Stok</th>
                                <th class="px-3 py-2.5 text-right">Minimum</th>
                                <th class="px-3 py-2.5">Status</th>
                                <th class="px-3 py-2.5 text-right">Harga Satuan</th>
                                <th class="px-3 py-2.5 text-right">Nilai Stok</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-200">
                            @foreach ($stokHpp['baris'] as $b)
                                <tr>
                                    <td class="px-3 py-2 font-medium">{{ $b['nama'] }} ({{ $b['satuan'] }})</td>
                                    <td class="px-3 py-2 text-right font-mono">{{ $b['stok'] }}</td>
                                    <td class="px-3 py-2 text-right font-mono">{{ $b['stok_minimum'] }}</td>
                                    <td class="px-3 py-2">
                                        <span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $b['menipis'] ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' }}">
                                            {{ $b['status'] }}
                                        </span>
                                    </td>
                                    <td class="px-3 py-2 text-right">Rp {{ number_format($b['harga_satuan'], 0, ',', '.') }}</td>
                                    <td class="px-3 py-2 text-right">Rp {{ number_format($b['nilai_stok'], 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    </div>

    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4/dist/chart.umd.min.js"></script>
    <script>
        (() => {
            if (typeof Chart === 'undefined') return;

            const canvasLaba = document.getElementById('chart-laba-rugi');
            if (canvasLaba) {
                const harian = @json($labaRugi['harian']);
                new Chart(canvasLaba, {
                    type: 'bar',
                    data: {
                        labels: harian.map((h) => h.tanggal),
                        datasets: [
                            { label: 'Pendapatan', data: harian.map((h) => h.pendapatan), backgroundColor: '#1c1917' },
                            { label: 'HPP', data: harian.map((h) => h.hpp), backgroundColor: '#d97706' },
                            { label: 'Pengeluaran', data: harian.map((h) => h.pengeluaran), backgroundColor: '#e11d48' },
                            { label: 'Laba Bersih', data: harian.map((h) => h.laba_bersih), backgroundColor: '#059669' },
                        ],
                    },
                });
            }

            const canvasJam = document.getElementById('chart-jam-ramai');
            if (canvasJam) {
                const jamRamai = @json($analitik['jam_ramai']);
                new Chart(canvasJam, {
                    type: 'bar',
                    data: {
                        labels: jamRamai.map((j) => j.jam),
                        datasets: [
                            { label: 'Jumlah Pesanan (WIB)', data: jamRamai.map((j) => j.jumlah_pesanan), backgroundColor: '#0284c7' },
                        ],
                    },
                });
            }
        })();
    </script>
    @endpush
@endsection
