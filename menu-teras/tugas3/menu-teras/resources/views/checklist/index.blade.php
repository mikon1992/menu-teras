@extends('layouts.app')

@section('title', 'Checklist Tugas & Laporan Kerusakan — ' . config('app.name', 'Menu Teras'))

@section('content')
    <div class="space-y-8">
        <div>
            <h1 class="text-xl font-semibold text-stone-900">Checklist Tugas & Laporan Kerusakan (UI-12)</h1>
            <p class="text-sm text-stone-600">Daftar tugas operasional sesuai periode dan pelaporan kerusakan fasilitas.</p>
        </div>

        @if ($errors->any())
            <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 space-y-1">
                @foreach ($errors->all() as $err)
                    <div>{{ $err }}</div>
                @endforeach
            </div>
        @endif

        @if (in_array($pengguna->role->value, ['owner', 'kasir'], true))
            <section class="rounded-xl border border-stone-200 bg-white p-5 space-y-4">
                <h2 class="text-base font-semibold text-stone-900">
                    {{ $pengguna->role->value === 'kasir' ? 'Buat Tugas Ad-Hoc' : 'Tambah Tugas Baru' }}
                </h2>

                <form method="POST" action="{{ route('checklist.tugas.store') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
                    @csrf
                    <div class="sm:col-span-2">
                        <label class="block text-xs text-stone-600 mb-1">Judul Tugas</label>
                        <input name="judul" type="text" required class="w-full rounded-lg border border-stone-300 px-3 py-1.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs text-stone-600 mb-1">Frekuensi</label>
                        <select name="frekuensi" required class="w-full rounded-lg border border-stone-300 bg-white px-3 py-1.5 text-sm">
                            @foreach ($frekuensiList as $f)
                                <option value="{{ $f->value }}">{{ strtoupper($f->value) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex gap-2 items-end">
                        <div class="flex-1">
                            <label class="block text-xs text-stone-600 mb-1">Role Target</label>
                            <select name="role_target" required class="w-full rounded-lg border border-stone-300 bg-white px-3 py-1.5 text-sm">
                                @foreach ($roleList as $r)
                                    <option value="{{ $r->value }}">{{ $r->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit" class="rounded-lg bg-stone-900 px-3.5 py-1.5 text-sm font-medium text-white hover:bg-stone-800">
                            + Simpan
                        </button>
                    </div>
                </form>
            </section>
        @endif

        <section class="rounded-xl border border-stone-200 bg-white p-5 space-y-4">
            <h2 class="text-base font-semibold text-stone-900">Daftar Tugas Periode Ini</h2>

            @if ($tugasList->isEmpty())
                <p class="text-sm text-stone-500">Belum ada tugas untuk role Anda.</p>
            @else
                <div class="divide-y divide-stone-200">
                    @foreach ($tugasList as $baris)
                        @php
                            /** @var \App\Models\Tugas $t */
                            $t = $baris['tugas'];
                            $selesai = $baris['sudah_selesai'];
                            /** @var ?\App\Models\IsianTugas $isian */
                            $isian = $baris['isian_terbaru'];
                        @endphp
                        <div class="py-3 flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <div class="font-medium text-stone-900">{{ $t->judul }}</div>
                                <div class="text-xs text-stone-500">
                                    Frekuensi: <span class="font-mono">{{ $t->frekuensi->value }}</span> ·
                                    Target: <span class="font-mono">{{ $t->role_target }}</span>
                                    @if ($selesai && $isian !== null)
                                        · Selesai oleh {{ $isian->pegawai->nama }} ({{ $isian->updated_at?->timezone('Asia/Jakarta')->format('d/m H:i') }} WIB)
                                    @endif
                                </div>
                            </div>

                            <div class="flex items-center gap-2">
                                @if ($selesai)
                                    <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-800">Selesai</span>
                                @else
                                    <form method="POST" action="{{ route('checklist.tugas.centang', $t) }}">
                                        @csrf
                                        <button type="submit" class="rounded-lg bg-stone-900 px-3 py-1.5 text-xs font-medium text-white hover:bg-stone-800">
                                            Centang Selesai
                                        </button>
                                    </form>
                                @endif

                                @if ($pengguna->role->value === 'owner')
                                    <form method="POST" action="{{ route('checklist.tugas.destroy', $t) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg border border-rose-200 px-2.5 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-50">
                                            Hapus
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        @if ($pengguna->role->value === 'owner')
            <section class="rounded-xl border border-stone-200 bg-white p-5 space-y-3">
                <h2 class="text-base font-semibold text-stone-900">Rekap Pengerjaan Tugas</h2>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-stone-200 text-xs">
                        <thead class="bg-stone-50 text-left uppercase text-stone-500">
                            <tr>
                                <th class="px-3 py-2">Tanggal</th>
                                <th class="px-3 py-2">Tugas</th>
                                <th class="px-3 py-2">Pegawai</th>
                                <th class="px-3 py-2">Waktu Catat (WIB)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-200">
                            @forelse ($rekapIsian as $r)
                                <tr>
                                    <td class="px-3 py-2 font-mono">{{ $r->tanggal->toDateString() }}</td>
                                    <td class="px-3 py-2 font-medium">{{ $r->tugas->judul }}</td>
                                    <td class="px-3 py-2">{{ $r->pegawai->nama }}</td>
                                    <td class="px-3 py-2 font-mono">{{ $r->updated_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-3 py-4 text-center text-stone-500">Belum ada pengerjaan tugas tercatat.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @endif

        <section class="rounded-xl border border-stone-200 bg-white p-5 space-y-5">
            <h2 class="text-base font-semibold text-stone-900">Laporan Kerusakan Fasilitas</h2>

            <form method="POST" action="{{ route('checklist.kerusakan.store') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                @csrf
                <div>
                    <label class="block text-xs text-stone-600 mb-1">Fasilitas</label>
                    <input name="fasilitas" type="text" required placeholder="contoh: AC Lantai 1" class="w-full rounded-lg border border-stone-300 px-3 py-1.5 text-sm">
                </div>
                <div>
                    <label class="block text-xs text-stone-600 mb-1">Deskripsi Kerusakan</label>
                    <input name="deskripsi" type="text" required placeholder="Keterangan singkat" class="w-full rounded-lg border border-stone-300 px-3 py-1.5 text-sm">
                </div>
                <div>
                    <button type="submit" class="w-full rounded-lg bg-stone-900 px-4 py-1.5 text-sm font-medium text-white hover:bg-stone-800">
                        Kirim Laporan Kerusakan
                    </button>
                </div>
            </form>

            <div class="divide-y divide-stone-200">
                @foreach ($laporanKerusakan as $lap)
                    <div class="py-3 flex flex-wrap items-center justify-between gap-3 text-sm">
                        <div>
                            <div class="font-medium text-stone-900">{{ $lap->fasilitas }}</div>
                            <div class="text-xs text-stone-600">{{ $lap->deskripsi }}</div>
                            <div class="text-[11px] text-stone-400">
                                Pelapor: {{ $lap->pelapor->nama }} · {{ $lap->created_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB
                            </div>
                        </div>

                        <div class="flex items-center gap-2">
                            @if ($pengguna->role->value === 'owner')
                                <form method="POST" action="{{ route('checklist.kerusakan.status', $lap) }}" class="flex items-center gap-1.5">
                                    @csrf
                                    @method('PATCH')
                                    <select name="status" class="rounded-lg border border-stone-300 bg-white px-2.5 py-1 text-xs">
                                        @foreach ($statusKerusakanList as $st)
                                            <option value="{{ $st->value }}" @selected($lap->status === $st)>{{ ucfirst($st->value) }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="rounded-md border border-stone-300 px-2.5 py-1 text-xs font-medium text-stone-700 hover:bg-stone-100">
                                        Ubah Status
                                    </button>
                                </form>
                            @else
                                <span class="rounded-full bg-stone-100 px-2.5 py-0.5 text-xs font-medium text-stone-700">
                                    {{ ucfirst($lap->status->value) }}
                                </span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    </div>
@endsection
