@extends('layouts.app')

@section('title', 'Stok Bahan & Resep — ' . config('app.name', 'Menu Teras'))

@section('content')
    <div class="space-y-8">
        <div>
            <h1 class="text-xl font-semibold text-stone-900">Stok Bahan & Resep Menu</h1>
            <p class="text-sm text-stone-600">Kelola bahan baku, stok masuk, koreksi stok, resep per menu, dan HPP otomatis.</p>
        </div>

        @if ($errors->any())
            <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 space-y-1">
                @foreach ($errors->all() as $err)
                    <div>{{ $err }}</div>
                @endforeach
            </div>
        @endif

        @if ($bahanMenipis->isNotEmpty())
            <section class="rounded-xl border border-amber-300 bg-amber-50 p-4 space-y-2">
                <div class="text-sm font-semibold text-amber-900">
                    Peringatan Stok Menipis ({{ $bahanMenipis->count() }} bahan &le; stok minimum)
                </div>
                <div class="flex flex-wrap gap-2 text-xs">
                    @foreach ($bahanMenipis as $b)
                        <span class="rounded-lg border border-amber-300 bg-white px-3 py-1 font-medium text-amber-900">
                            {{ $b->nama }}: {{ (float) $b->stok }} {{ $b->satuan }} (min {{ (float) $b->stok_minimum }})
                        </span>
                    @endforeach
                </div>
            </section>
        @endif

        <section class="rounded-xl border border-stone-200 bg-white p-5 space-y-5">
            <h2 class="text-base font-semibold text-stone-900">Master Bahan Baku</h2>

            <form method="POST" action="{{ route('stok.bahan.store') }}" class="grid grid-cols-1 sm:grid-cols-6 gap-3 items-end">
                @csrf
                <div class="sm:col-span-2">
                    <label class="block text-xs text-stone-600 mb-1">Nama Bahan</label>
                    <input name="nama" type="text" required class="w-full rounded-lg border border-stone-300 px-3 py-1.5 text-sm">
                </div>
                <div>
                    <label class="block text-xs text-stone-600 mb-1">Satuan</label>
                    <input name="satuan" type="text" required placeholder="gram / ml / pcs" class="w-full rounded-lg border border-stone-300 px-3 py-1.5 text-sm">
                </div>
                <div>
                    <label class="block text-xs text-stone-600 mb-1">Stok Awal</label>
                    <input name="stok" type="number" step="0.001" value="0" class="w-full rounded-lg border border-stone-300 px-3 py-1.5 text-sm">
                </div>
                <div>
                    <label class="block text-xs text-stone-600 mb-1">Stok Min</label>
                    <input name="stok_minimum" type="number" step="0.001" min="0" value="0" required class="w-full rounded-lg border border-stone-300 px-3 py-1.5 text-sm">
                </div>
                <div class="flex gap-2 items-end">
                    <div class="flex-1">
                        <label class="block text-xs text-stone-600 mb-1">Harga/Satuan</label>
                        <input name="harga_satuan" type="number" min="0" value="0" required class="w-full rounded-lg border border-stone-300 px-3 py-1.5 text-sm">
                    </div>
                    <button type="submit" class="rounded-lg bg-stone-900 px-3 py-1.5 text-sm font-medium text-white hover:bg-stone-800">
                        + Tambah
                    </button>
                </div>
            </form>

            <div class="divide-y divide-stone-200">
                @foreach ($bahanList as $bahan)
                    <div class="py-3 space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <form method="POST" action="{{ route('stok.bahan.update', $bahan) }}" class="flex flex-wrap items-center gap-2">
                                @csrf
                                @method('PUT')
                                <input name="nama" type="text" value="{{ $bahan->nama }}" required class="rounded-lg border border-stone-300 px-2.5 py-1 text-sm font-medium">
                                <input name="satuan" type="text" value="{{ $bahan->satuan }}" required class="w-20 rounded-lg border border-stone-300 px-2.5 py-1 text-sm">
                                <span class="text-xs font-mono px-2 py-1 rounded {{ (float) $bahan->stok <= (float) $bahan->stok_minimum ? 'bg-amber-100 text-amber-900 font-semibold' : 'bg-stone-100 text-stone-700' }}">
                                    Stok: {{ (float) $bahan->stok }}
                                </span>
                                <input name="stok_minimum" type="number" step="0.001" min="0" value="{{ (float) $bahan->stok_minimum }}" required class="w-24 rounded-lg border border-stone-300 px-2.5 py-1 text-sm" title="Stok minimum">
                                <input name="harga_satuan" type="number" min="0" value="{{ $bahan->harga_satuan }}" required class="w-28 rounded-lg border border-stone-300 px-2.5 py-1 text-sm" title="Harga satuan">
                                <button type="submit" class="rounded-md border border-stone-300 px-2.5 py-1 text-xs font-medium text-stone-700 hover:bg-stone-100">
                                    Simpan
                                </button>
                            </form>

                            <div class="flex flex-wrap items-center gap-2">
                                <form method="POST" action="{{ route('stok.bahan.masuk', $bahan) }}" class="inline-flex items-center gap-1">
                                    @csrf
                                    <input name="jumlah" type="number" step="0.001" min="0.001" required placeholder="+ Masuk"
                                           class="w-24 rounded-lg border border-stone-300 px-2 py-1 text-xs">
                                    <button type="submit" class="rounded-md bg-emerald-700 px-2.5 py-1 text-xs font-medium text-white hover:bg-emerald-800">
                                        Masuk
                                    </button>
                                </form>

                                <form method="POST" action="{{ route('stok.bahan.koreksi', $bahan) }}" class="inline-flex items-center gap-1">
                                    @csrf
                                    <input name="stok_baru" type="number" step="0.001" required placeholder="Stok fisik"
                                           class="w-24 rounded-lg border border-stone-300 px-2 py-1 text-xs">
                                    <button type="submit" class="rounded-md border border-stone-300 px-2.5 py-1 text-xs font-medium text-stone-700 hover:bg-stone-100">
                                        Koreksi
                                    </button>
                                </form>

                                <form method="POST" action="{{ route('stok.bahan.destroy', $bahan) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-md border border-rose-200 px-2.5 py-1 text-xs font-medium text-rose-700 hover:bg-rose-50">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="rounded-xl border border-stone-200 bg-white p-5 space-y-5">
            <h2 class="text-base font-semibold text-stone-900">Resep & HPP per Menu</h2>

            <div class="divide-y divide-stone-200">
                @foreach ($menuList as $baris)
                    @php
                        /** @var \App\Models\MenuItem $menu */
                        $menu = $baris['menu'];
                        $hpp = $baris['hpp'];
                    @endphp
                    <div class="py-4 space-y-2.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <span class="font-medium text-stone-900">{{ $menu->nama }}</span>
                                <span class="text-xs text-stone-500">· Harga jual Rp {{ number_format($menu->harga, 0, ',', '.') }}</span>
                            </div>
                            <span class="rounded-full bg-stone-100 px-3 py-1 text-xs font-semibold text-stone-800">
                                HPP: Rp {{ number_format($hpp, 0, ',', '.') }}
                            </span>
                        </div>

                        <div class="flex flex-wrap gap-2">
                            @foreach ($menu->resep as $resep)
                                <div class="inline-flex items-center gap-1.5 rounded-lg border border-stone-200 bg-stone-50 px-2.5 py-1 text-xs">
                                    <span>
                                        {{ $resep->bahan->nama }}: {{ (float) $resep->jumlah_pakai }} {{ $resep->bahan->satuan }}
                                    </span>
                                    <form method="POST" action="{{ route('stok.resep.destroy', [$menu, $resep->bahan]) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-rose-600 hover:text-rose-800 font-semibold">&times;</button>
                                    </form>
                                </div>
                            @endforeach
                        </div>

                        <form method="POST" action="{{ route('stok.resep.store', $menu) }}" class="flex flex-wrap items-center gap-2">
                            @csrf
                            <select name="bahan_id" required class="rounded-lg border border-stone-300 bg-white px-2.5 py-1 text-xs">
                                @foreach ($bahanList as $b)
                                    <option value="{{ $b->id }}">{{ $b->nama }} ({{ $b->satuan }})</option>
                                @endforeach
                            </select>
                            <input name="jumlah_pakai" type="number" step="0.001" min="0.001" required placeholder="Jumlah pakai"
                                   class="w-28 rounded-lg border border-stone-300 px-2.5 py-1 text-xs">
                            <button type="submit" class="rounded-md border border-stone-300 px-2.5 py-1 text-xs font-medium text-stone-700 hover:bg-stone-100">
                                + Simpan Resep
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="rounded-xl border border-stone-200 bg-white p-5 space-y-3">
            <h2 class="text-base font-semibold text-stone-900">Mutasi Stok Terbaru</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-stone-200 text-sm">
                    <thead class="bg-stone-50 text-left text-xs font-medium uppercase text-stone-500">
                        <tr>
                            <th class="px-3 py-2">Waktu</th>
                            <th class="px-3 py-2">Bahan</th>
                            <th class="px-3 py-2">Jenis</th>
                            <th class="px-3 py-2">Jumlah</th>
                            <th class="px-3 py-2">Pesanan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-200 text-xs">
                        @foreach ($mutasiTerbaru as $m)
                            <tr>
                                <td class="px-3 py-2 font-mono">{{ $m->created_at?->timezone('Asia/Jakarta')->format('d/m H:i') }}</td>
                                <td class="px-3 py-2 font-medium text-stone-900">{{ $m->bahan->nama }}</td>
                                <td class="px-3 py-2 font-mono">{{ $m->jenis->value }}</td>
                                <td class="px-3 py-2 font-mono">{{ (float) $m->jumlah }} {{ $m->bahan->satuan }}</td>
                                <td class="px-3 py-2 font-mono">{{ $m->pesanan?->nomor_pesanan ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
