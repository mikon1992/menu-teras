@extends('layouts.app')

@section('title', 'Kelola Menu — ' . config('app.name', 'Menu Teras'))

@section('content')
    <div class="space-y-8">
        @include('partials.nav.menu')

        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-xl font-semibold text-stone-900">Kelola Menu & Jam Buka</h1>
                <p class="text-sm text-stone-600">Atur kategori, menu, varian, harga, stasiun, status aktif, dan jam buka.</p>
            </div>

            <form method="POST" action="{{ route('menu.jam-buka') }}" class="flex items-center gap-2">
                @csrf
                @method('PUT')
                <label for="jam_buka" class="text-xs font-medium text-stone-600">Jam Buka</label>
                <input id="jam_buka" name="jam_buka" type="text" value="{{ old('jam_buka', $jamBuka) }}" required
                       class="w-28 rounded-lg border border-stone-300 bg-white px-3 py-1.5 text-sm">
                <button type="submit" class="rounded-lg bg-stone-900 px-3 py-1.5 text-sm font-medium text-white hover:bg-stone-800">
                    Simpan
                </button>
            </form>
        </div>

        <section class="rounded-xl border border-stone-200 bg-white p-5 space-y-4">
            <h2 class="text-base font-semibold text-stone-900">Kategori Menu</h2>

            <form method="POST" action="{{ route('menu.kategori.store') }}" class="flex flex-wrap items-end gap-3">
                @csrf
                <div>
                    <label class="block text-xs text-stone-600 mb-1">Nama Kategori</label>
                    <input name="nama" type="text" required class="rounded-lg border border-stone-300 px-3 py-1.5 text-sm">
                </div>
                <div>
                    <label class="block text-xs text-stone-600 mb-1">Urutan</label>
                    <input name="urutan" type="number" value="1" min="0" required class="w-24 rounded-lg border border-stone-300 px-3 py-1.5 text-sm">
                </div>
                <button type="submit" class="rounded-lg bg-stone-900 px-4 py-1.5 text-sm font-medium text-white hover:bg-stone-800">
                    + Tambah Kategori
                </button>
            </form>

            <div class="divide-y divide-stone-200">
                @foreach ($kategoriList as $kat)
                    <div class="py-2.5 flex flex-wrap items-center justify-between gap-2">
                        <form method="POST" action="{{ route('menu.kategori.update', $kat) }}" class="flex flex-wrap items-center gap-2">
                            @csrf
                            @method('PUT')
                            <input name="nama" type="text" value="{{ $kat->nama }}" required class="rounded-lg border border-stone-300 px-2.5 py-1 text-sm">
                            <input name="urutan" type="number" value="{{ $kat->urutan }}" min="0" required class="w-20 rounded-lg border border-stone-300 px-2.5 py-1 text-sm">
                            <button type="submit" class="rounded-md border border-stone-300 px-2.5 py-1 text-xs font-medium text-stone-700 hover:bg-stone-100">
                                Simpan
                            </button>
                        </form>

                        <form method="POST" action="{{ route('menu.kategori.destroy', $kat) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="rounded-md border border-rose-200 px-2.5 py-1 text-xs font-medium text-rose-700 hover:bg-rose-50">
                                Hapus
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="rounded-xl border border-stone-200 bg-white p-5 space-y-5">
            <h2 class="text-base font-semibold text-stone-900">Tambah Menu Item</h2>

            <form method="POST" action="{{ route('menu.item.store') }}" class="grid grid-cols-1 sm:grid-cols-6 gap-3 items-end">
                @csrf
                <div class="sm:col-span-2">
                    <label class="block text-xs text-stone-600 mb-1">Nama Menu</label>
                    <input name="nama" type="text" required class="w-full rounded-lg border border-stone-300 px-3 py-1.5 text-sm">
                </div>
                <div>
                    <label class="block text-xs text-stone-600 mb-1">Kategori</label>
                    <select name="kategori_id" required class="w-full rounded-lg border border-stone-300 px-3 py-1.5 text-sm bg-white">
                        @foreach ($kategoriList as $kat)
                            <option value="{{ $kat->id }}">{{ $kat->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs text-stone-600 mb-1">Harga (Rp)</label>
                    <input name="harga" type="number" min="0" required class="w-full rounded-lg border border-stone-300 px-3 py-1.5 text-sm">
                </div>
                <div>
                    <label class="block text-xs text-stone-600 mb-1">Stasiun</label>
                    <select name="stasiun" required class="w-full rounded-lg border border-stone-300 px-3 py-1.5 text-sm bg-white">
                        @foreach ($stasiunList as $stasiun)
                            <option value="{{ $stasiun->value }}">{{ ucfirst($stasiun->value) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-center gap-3">
                    <input type="hidden" name="aktif" value="1">
                    <button type="submit" class="w-full rounded-lg bg-stone-900 px-4 py-1.5 text-sm font-medium text-white hover:bg-stone-800">
                        + Tambah
                    </button>
                </div>
            </form>

            <div class="divide-y divide-stone-200">
                @foreach ($menuList as $item)
                    <div class="py-4 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <form method="POST" action="{{ route('menu.item.update', $item) }}" class="flex flex-wrap items-center gap-2">
                                @csrf
                                @method('PUT')
                                <input name="nama" type="text" value="{{ $item->nama }}" required class="rounded-lg border border-stone-300 px-2.5 py-1 text-sm font-medium">
                                <select name="kategori_id" class="rounded-lg border border-stone-300 px-2.5 py-1 text-sm bg-white">
                                    @foreach ($kategoriList as $kat)
                                        <option value="{{ $kat->id }}" @selected($item->kategori_id === $kat->id)>{{ $kat->nama }}</option>
                                    @endforeach
                                </select>
                                <input name="harga" type="number" value="{{ $item->harga }}" min="0" required class="w-28 rounded-lg border border-stone-300 px-2.5 py-1 text-sm">
                                <select name="stasiun" class="rounded-lg border border-stone-300 px-2.5 py-1 text-sm bg-white">
                                    @foreach ($stasiunList as $stasiun)
                                        <option value="{{ $stasiun->value }}" @selected($item->stasiun === $stasiun)>{{ ucfirst($stasiun->value) }}</option>
                                    @endforeach
                                </select>
                                <label class="inline-flex items-center gap-1 text-xs text-stone-700">
                                    <input type="checkbox" name="aktif" value="1" @checked($item->aktif)> Aktif
                                </label>
                                <label class="inline-flex items-center gap-1 text-xs text-stone-700">
                                    <input type="checkbox" name="sold_out" value="1" @checked($item->sold_out)> Sold Out
                                </label>
                                <button type="submit" class="rounded-md border border-stone-300 px-3 py-1 text-xs font-medium text-stone-700 hover:bg-stone-100">
                                    Simpan
                                </button>
                            </form>

                            <form method="POST" action="{{ route('menu.item.destroy', $item) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rounded-md border border-rose-200 px-2.5 py-1 text-xs font-medium text-rose-700 hover:bg-rose-50">
                                    Hapus
                                </button>
                            </form>
                        </div>

                        <div class="pl-4 border-l-2 border-stone-200 space-y-2">
                            <div class="text-xs font-medium text-stone-500">Varian:</div>
                            <div class="flex flex-wrap gap-2">
                                @foreach ($item->varian as $varian)
                                    <div class="inline-flex items-center gap-1.5 rounded-lg border border-stone-200 bg-stone-50 px-2.5 py-1 text-xs">
                                        <span>{{ $varian->nama }} (+Rp {{ number_format($varian->tambahan_harga, 0, ',', '.') }})</span>
                                        <form method="POST" action="{{ route('menu.varian.destroy', $varian) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-rose-600 hover:text-rose-800 font-semibold">&times;</button>
                                        </form>
                                    </div>
                                @endforeach
                            </div>

                            <form method="POST" action="{{ route('menu.varian.store', $item) }}" class="flex flex-wrap items-center gap-2">
                                @csrf
                                <input name="nama" type="text" placeholder="Nama varian" required class="rounded-lg border border-stone-300 px-2.5 py-1 text-xs">
                                <input name="tambahan_harga" type="number" value="0" min="0" required class="w-28 rounded-lg border border-stone-300 px-2.5 py-1 text-xs" placeholder="Tambahan Rp">
                                <button type="submit" class="rounded-md border border-stone-300 px-2.5 py-1 text-xs font-medium text-stone-700 hover:bg-stone-100">
                                    + Varian
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    </div>
@endsection
