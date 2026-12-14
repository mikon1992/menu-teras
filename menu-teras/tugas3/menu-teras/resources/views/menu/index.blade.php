@extends('layouts.app')

@section('title', 'Kelola Menu — '.config('app.name', 'Menu Teras'))

@section('content')
    <div class="space-y-8">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-xl font-semibold text-stone-900">Kelola Menu &amp; Jam Buka</h1>
                <p class="text-sm text-stone-600">Atur kategori, menu, varian, harga, stasiun, status, urutan, dan foto.</p>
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

        @if (session('sukses'))
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-sm text-emerald-800">{{ session('sukses') }}</div>
        @endif
        @if (session('galat'))
            <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-2.5 text-sm text-rose-800">{{ session('galat') }}</div>
        @endif

        <section class="rounded-xl border border-stone-200 bg-white p-5 space-y-4">
            <h2 class="text-base font-semibold text-stone-900">Kategori Menu</h2>

            <form method="POST" action="{{ route('menu.kategori.store') }}" class="flex flex-wrap items-end gap-3">
                @csrf
                <div>
                    <label class="mb-1 block text-xs text-stone-600">Nama Kategori</label>
                    <input name="nama" type="text" required class="rounded-lg border border-stone-300 px-3 py-1.5 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-xs text-stone-600">Urutan</label>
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

            <form method="POST" action="{{ route('menu.item.store') }}" enctype="multipart/form-data"
                  class="grid grid-cols-1 gap-3 sm:grid-cols-6">
                @csrf
                <div class="sm:col-span-2">
                    <label class="mb-1 block text-xs text-stone-600">Nama Menu</label>
                    <input name="nama" type="text" required maxlength="120" class="w-full rounded-lg border border-stone-300 px-3 py-1.5 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-xs text-stone-600">Kategori</label>
                    <select name="kategori_id" required class="w-full rounded-lg border border-stone-300 bg-white px-3 py-1.5 text-sm">
                        @foreach ($kategoriList as $kat)
                            <option value="{{ $kat->id }}">{{ $kat->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs text-stone-600">Harga (Rp)</label>
                    <input name="harga" type="number" min="0" required class="w-full rounded-lg border border-stone-300 px-3 py-1.5 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-xs text-stone-600">Urutan</label>
                    <input name="urutan" type="number" min="0" value="0" class="w-full rounded-lg border border-stone-300 px-3 py-1.5 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-xs text-stone-600">Stasiun</label>
                    <select name="stasiun" required class="w-full rounded-lg border border-stone-300 bg-white px-3 py-1.5 text-sm">
                        @foreach ($stasiunList as $stasiun)
                            <option value="{{ $stasiun->value }}">{{ ucfirst($stasiun->value) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="mb-1 block text-xs text-stone-600">Deskripsi</label>
                    <textarea name="deskripsi" rows="2" maxlength="500" class="w-full rounded-lg border border-stone-300 px-3 py-1.5 text-sm"></textarea>
                </div>
                <div>
                    <label class="mb-1 block text-xs text-stone-600">Foto (jpg/png/webp, max 2 MB)</label>
                    <input name="foto" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" class="w-full text-xs">
                </div>
                <div class="flex items-center gap-4 sm:col-span-2">
                    <label class="flex items-center gap-1.5 text-xs text-stone-700">
                        <input type="checkbox" name="sold_out" value="1"> Habis
                    </label>
                    <label class="flex items-center gap-1.5 text-xs text-stone-700">
                        <input type="checkbox" name="aktif" value="1" checked> Aktif
                    </label>
                    <button type="submit" class="rounded-lg bg-stone-900 px-4 py-1.5 text-sm font-medium text-white hover:bg-stone-800">
                        + Tambah
                    </button>
                </div>
            </form>

            <div class="divide-y divide-stone-200">
                @foreach ($menuList as $item)
                    <div class="py-4 space-y-3">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="flex min-w-0 items-start gap-3">
                                @if ($item->fotoUrl())
                                    <img src="{{ $item->fotoUrl() }}" alt="{{ $item->nama }}"
                                         class="h-14 w-14 rounded-lg border border-stone-200 object-cover">
                                @else
                                    <div class="flex h-14 w-14 items-center justify-center rounded-lg border border-dashed border-stone-300 bg-stone-50 text-xs text-stone-400">
                                        Foto
                                    </div>
                                @endif
                                <div class="min-w-0">
                                    <div class="truncate font-medium text-stone-900">{{ $item->nama }}</div>
                                    <div class="text-sm text-stone-600">Rp {{ number_format($item->harga, 0, ',', '.') }}</div>
                                    <div class="text-xs text-stone-500">
                                        {{ $item->kategori?->nama ?? 'Tanpa kategori' }} · urutan {{ $item->urutan }} ·
                                        {{ $item->stasiun->value }}
                                    </div>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                <form method="POST" action="{{ route('menu.item.aktif', $item) }}">
                                    @csrf
                                    <button type="submit" class="rounded-md border border-stone-300 px-2 py-1 text-xs font-medium text-stone-700 hover:bg-stone-100">
                                        {{ $item->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('menu.item.habis', $item) }}">
                                    @csrf
                                    <button type="submit" class="rounded-md border border-stone-300 px-2 py-1 text-xs font-medium text-stone-700 hover:bg-stone-100">
                                        {{ $item->sold_out ? 'Jual lagi' : 'Tandai habis' }}
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('menu.item.duplicate', $item) }}">
                                    @csrf
                                    <button type="submit" class="rounded-md border border-stone-300 px-2 py-1 text-xs font-medium text-stone-700 hover:bg-stone-100">
                                        Duplikat
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('menu.item.destroy', $item) }}"
                                      onsubmit="return confirm('Hapus menu {{ $item->nama }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-md border border-rose-200 px-2 py-1 text-xs font-medium text-rose-700 hover:bg-rose-50">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </div>

                        <form method="POST" action="{{ route('menu.item.update', $item) }}" enctype="multipart/form-data"
                              class="grid grid-cols-1 gap-2 rounded-lg bg-stone-50 p-3 text-sm sm:grid-cols-6">
                            @csrf
                            @method('PUT')
                            <div class="sm:col-span-2">
                                <input name="nama" type="text" value="{{ $item->nama }}" required maxlength="120"
                                       class="w-full rounded-lg border border-stone-300 px-2.5 py-1.5">
                            </div>
                            <div>
                                <select name="kategori_id" class="w-full rounded-lg border border-stone-300 bg-white px-2.5 py-1.5">
                                    @foreach ($kategoriList as $kat)
                                        <option value="{{ $kat->id }}" @selected($item->kategori_id === $kat->id)>{{ $kat->nama }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <input name="harga" type="number" min="0" value="{{ $item->harga }}" required
                                       class="w-full rounded-lg border border-stone-300 px-2.5 py-1.5">
                            </div>
                            <div>
                                <input name="urutan" type="number" min="0" value="{{ $item->urutan }}"
                                       class="w-full rounded-lg border border-stone-300 px-2.5 py-1.5">
                            </div>
                            <div>
                                <select name="stasiun" class="w-full rounded-lg border border-stone-300 bg-white px-2.5 py-1.5">
                                    @foreach ($stasiunList as $stasiun)
                                        <option value="{{ $stasiun->value }}" @selected($item->stasiun->value === $stasiun->value)>{{ $stasiun->value }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="sm:col-span-2">
                                <textarea name="deskripsi" rows="1" maxlength="500"
                                          class="w-full rounded-lg border border-stone-300 px-2.5 py-1.5">{{ $item->deskripsi }}</textarea>
                            </div>
                            <div class="sm:col-span-2 flex flex-wrap items-center gap-2">
                                <input type="file" name="foto" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" class="text-xs">
                                @if ($item->foto_path)
                                    <img src="{{ $item->fotoUrl() }}" alt="" class="h-10 w-10 rounded object-cover">
                                @endif
                                <label class="flex items-center gap-1 text-xs">
                                    <input type="checkbox" name="sold_out" value="1" @checked($item->sold_out)> Habis
                                </label>
                                <label class="flex items-center gap-1 text-xs">
                                    <input type="checkbox" name="aktif" value="1" @checked($item->aktif)> Aktif
                                </label>
                                <button type="submit" class="rounded-lg bg-stone-900 px-3 py-1.5 text-xs font-medium text-white hover:bg-stone-800">
                                    Simpan
                                </button>
                            </div>
                        </form>

                        @if ($item->varian->isNotEmpty())
                            <div class="flex flex-wrap gap-2">
                                @foreach ($item->varian as $varian)
                                    <span class="rounded-full bg-stone-100 px-2 py-0.5 text-xs text-stone-700">
                                        {{ $varian->nama }} · Rp {{ number_format($varian->harga, 0, ',', '.') }}
                                    </span>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    </div>
@endsection
