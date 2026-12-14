@extends('layouts.app')

@section('title', 'Sewa Tempat — ' . config('app.name', 'Menu Teras'))

@section('content')
    <div class="space-y-8">
        <div>
            <h1 class="text-xl font-semibold text-stone-900">Pencatatan Sewa Tempat</h1>
            <p class="text-sm text-stone-600">Catat penyewaan unit tempat/villa oleh kasir atau owner.</p>
        </div>

        @if ($errors->any())
            <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 space-y-1">
                @foreach ($errors->all() as $err)
                    <div>{{ $err }}</div>
                @endforeach
            </div>
        @endif

        <section class="rounded-xl border border-stone-200 bg-white p-5 space-y-4">
            <h2 class="text-base font-semibold text-stone-900">Catat Sewa Baru</h2>

            <form method="POST" action="{{ route('sewa.store') }}" class="grid grid-cols-1 sm:grid-cols-6 gap-3 items-end">
                @csrf
                <div>
                    <label class="block text-xs text-stone-600 mb-1">Penyewa</label>
                    <input name="penyewa" type="text" value="{{ old('penyewa') }}" required class="w-full rounded-lg border border-stone-300 px-3 py-1.5 text-sm">
                </div>
                <div>
                    <label class="block text-xs text-stone-600 mb-1">Unit</label>
                    <input name="unit" type="text" value="{{ old('unit') }}" required placeholder="Villa A / Teras" class="w-full rounded-lg border border-stone-300 px-3 py-1.5 text-sm">
                </div>
                <div>
                    <label class="block text-xs text-stone-600 mb-1">Tanggal Mulai</label>
                    <input name="tanggal_mulai" type="date" value="{{ old('tanggal_mulai') }}" required class="w-full rounded-lg border border-stone-300 px-3 py-1.5 text-sm">
                </div>
                <div>
                    <label class="block text-xs text-stone-600 mb-1">Tanggal Selesai</label>
                    <input name="tanggal_selesai" type="date" value="{{ old('tanggal_selesai') }}" required class="w-full rounded-lg border border-stone-300 px-3 py-1.5 text-sm">
                </div>
                <div>
                    <label class="block text-xs text-stone-600 mb-1">Tarif (Rp)</label>
                    <input name="tarif" type="number" min="0" value="{{ old('tarif') }}" required class="w-full rounded-lg border border-stone-300 px-3 py-1.5 text-sm">
                </div>
                <div>
                    <button type="submit" class="w-full rounded-lg bg-stone-900 px-4 py-1.5 text-sm font-medium text-white hover:bg-stone-800">
                        + Catat Sewa
                    </button>
                </div>
            </form>
        </section>

        <section class="rounded-xl border border-stone-200 bg-white p-5 space-y-3">
            <h2 class="text-base font-semibold text-stone-900">Daftar Sewa Tempat</h2>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-stone-200 text-sm">
                    <thead class="bg-stone-50 text-left text-xs uppercase text-stone-500">
                        <tr>
                            <th class="px-3 py-2.5">Penyewa</th>
                            <th class="px-3 py-2.5">Unit</th>
                            <th class="px-3 py-2.5">Tanggal</th>
                            <th class="px-3 py-2.5 text-right">Tarif</th>
                            <th class="px-3 py-2.5">Dicatat Oleh</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-200">
                        @forelse ($sewaList as $sewa)
                            <tr>
                                <td class="px-3 py-2 font-medium">{{ $sewa->penyewa }}</td>
                                <td class="px-3 py-2">{{ $sewa->unit }}</td>
                                <td class="px-3 py-2 font-mono text-xs">{{ $sewa->tanggal_mulai->toDateString() }} s.d. {{ $sewa->tanggal_selesai->toDateString() }}</td>
                                <td class="px-3 py-2 text-right font-medium">Rp {{ number_format($sewa->tarif, 0, ',', '.') }}</td>
                                <td class="px-3 py-2 text-xs text-stone-600">{{ $sewa->dicatatOleh->nama }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-3 py-6 text-center text-stone-500">Belum ada catatan sewa tempat.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
