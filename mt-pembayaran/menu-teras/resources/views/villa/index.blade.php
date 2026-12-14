@extends('layouts.app')

@section('title', 'Operasional Villa — ' . config('app.name', 'Menu Teras'))

@section('content')
    <div class="space-y-8">
        <div>
            <h1 class="text-xl font-semibold text-stone-900">Operasional Villa (UI-13)</h1>
            <p class="text-sm text-stone-600">Checklist tugas unit Villa dan jadwal sewa tempat (khusus akses Villa).</p>
        </div>

        @if ($pengguna->role->value === 'owner')
            <section class="rounded-xl border border-stone-200 bg-white p-5 space-y-4">
                <h2 class="text-base font-semibold text-stone-900">Kelola Tugas Villa</h2>

                <form method="POST" action="{{ route('villa.tugas.store') }}" class="flex flex-wrap items-end gap-3">
                    @csrf
                    <div class="flex-1 min-w-52">
                        <label class="block text-xs text-stone-600 mb-1">Judul Tugas Villa</label>
                        <input name="judul" type="text" required class="w-full rounded-lg border border-stone-300 px-3 py-1.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs text-stone-600 mb-1">Frekuensi</label>
                        <select name="frekuensi" required class="rounded-lg border border-stone-300 bg-white px-3 py-1.5 text-sm">
                            @foreach ($frekuensiList as $f)
                                <option value="{{ $f->value }}">{{ strtoupper($f->value) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="rounded-lg bg-stone-900 px-4 py-1.5 text-sm font-medium text-white hover:bg-stone-800">
                        + Tambah Tugas Villa
                    </button>
                </form>
            </section>
        @endif

        <section class="rounded-xl border border-stone-200 bg-white p-5 space-y-4">
            <h2 class="text-base font-semibold text-stone-900">Tugas Operasional Villa</h2>

            @if ($tugasVilla->isEmpty())
                <p class="text-sm text-stone-500">Belum ada tugas operasional Villa.</p>
            @else
                <div class="divide-y divide-stone-200">
                    @foreach ($tugasVilla as $baris)
                        @php
                            /** @var \App\Models\Tugas $t */
                            $t = $baris['tugas'];
                            $selesai = $baris['sudah_selesai'];
                        @endphp
                        <div class="py-3 flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <div class="font-medium text-stone-900">{{ $t->judul }}</div>
                                <div class="text-xs text-stone-500 font-mono">Frekuensi: {{ $t->frekuensi->value }}</div>
                            </div>

                            <div class="flex items-center gap-2">
                                @if ($selesai)
                                    <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-800">Selesai</span>
                                @else
                                    <form method="POST" action="{{ route('villa.tugas.centang', $t) }}">
                                        @csrf
                                        <button type="submit" class="rounded-lg bg-stone-900 px-3 py-1.5 text-xs font-medium text-white hover:bg-stone-800">
                                            Tandai Selesai
                                        </button>
                                    </form>
                                @endif

                                @if ($pengguna->role->value === 'owner')
                                    <form method="POST" action="{{ route('villa.tugas.destroy', $t) }}">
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

        <section class="rounded-xl border border-stone-200 bg-white p-5 space-y-3">
            <h2 class="text-base font-semibold text-stone-900">Jadwal Sewa Tempat Terbaru</h2>
            <div class="divide-y divide-stone-200 text-sm">
                @forelse ($sewaList as $sewa)
                    <div class="py-2.5 flex items-center justify-between gap-3">
                        <div>
                            <div class="font-medium text-stone-900">{{ $sewa->unit }} — {{ $sewa->penyewa }}</div>
                            <div class="text-xs font-mono text-stone-500">{{ $sewa->tanggal_mulai->toDateString() }} s.d. {{ $sewa->tanggal_selesai->toDateString() }}</div>
                        </div>
                        <div class="font-medium">Rp {{ number_format($sewa->tarif, 0, ',', '.') }}</div>
                    </div>
                @empty
                    <p class="text-sm text-stone-500 py-2">Belum ada jadwal sewa tempat.</p>
                @endforelse
            </div>
        </section>
    </div>
@endsection
