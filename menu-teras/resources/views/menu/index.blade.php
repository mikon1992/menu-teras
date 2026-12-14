@extends('layouts.app')

@section('title', 'Kelola Menu — ' . config('app.name', 'Menu Teras'))

@section('content')
    <div class="space-y-8">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-xl font-semibold text-stone-900">Kelola Menu & Jam Buka</h1>
                <p class="text-sm text-stone-600">Atur kategori, menu, varian, harga, stasiun, status aktif, urutan, dan jam buka.</p>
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
            <div class="flex flex-wrap items-baseline justify-between gap-2">
                <h2 class="text-base font-semibold text-stone-900">Kategori Menu</h2>
                <p class="text-xs text-stone-500">Urutan kategori menentukan urutan tab di menu publik.</p>
            </div>

            <form method="POST" action="{{ route('menu.kategori.store') }}" class="flex flex-wrap items-end gap-3">
                @csrf
                <div>
                    <label class="block text-xs text-stone-600 mb-1">Nama Kategori</label>
                    <input name="nama" type="text" required class="rounded-lg border border-stone-300 px-3 py-1.5 text-sm">
                </div>
                <div>
                    <label class="block text-xs text-stone-600 mb-1">Urutan</label>
                    <input name="urutan" type="number" value="{{ $kategoriList->max('urutan') + 1 }}" min="0" required class="w-24 rounded-lg border border-stone-300 px-3 py-1.5 text-sm">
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
                <div>
                    <label class="block text-xs text-stone-600 mb-1">Urutan</label>
                    <input name="urutan" type="number" min="0" value="0" class="w-full rounded-lg border border-stone-300 px-3 py-1.5 text-sm">
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs text-stone-600 mb-1">Deskripsi Singkat</label>
                    <textarea name="deskripsi" rows="2" maxlength="500"
                              class="w-full rounded-lg border border-stone-300 px-3 py-1.5 text-sm"></textarea>
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs text-stone-600 mb-1">Foto (jpg/png/webp, maks 2 MB)</label>
                    <input name="foto_path" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                           class="w-full text-sm">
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
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="flex min-w-0 items-start gap-3">
                                <div class="h-16 w-16 shrink-0 overflow-hidden rounded-lg border border-stone-200 bg-stone-100">
                                    @if ($item->foto_path && $item->fotoUrl())
                                        <img src="{{ $item->fotoUrl() }}" alt="{{ $item->nama }}" class="h-full w-full object-cover" loading="lazy">
                                    @else
                                        <div class="flex h-full w-full items-center justify-center text-[10px] text-stone-400">Tanpa foto</div>
                                    @endif
                                </div>
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-medium text-stone-900">{{ $item->nama }}</span>
                                        @if (! $item->aktif)
                                            <span class="rounded-full bg-stone-200 px-2 py-0.5 text-[10px] font-medium text-stone-700">Nonaktif</span>
                                        @endif
                                        @if ($item->sold_out)
                                            <span class="rounded-full bg-rose-100 px-2 py-0.5 text-[10px] font-medium text-rose-700">Habis</span>
                                        @endif
                                    </div>
                                    <div class="mt-0.5 text-sm text-stone-600">
                                        Rp {{ number_format($item->harga, 0, ',', '.') }}
                                        <span class="text-stone-400">·</span>
                                        {{ $item->kategori?->nama }}
                                        <span class="text-stone-400">·</span>
                                        urutan {{ $item->urutan }}
                                    </div>
                                    @if ($item->deskripsi)
                                        <p class="mt-1 line-clamp-2 text-xs text-stone-500">{{ $item->deskripsi }}</p>
                                    @endif
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                <form method="POST" action="{{ route('menu.item.toggle-aktif', $item) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="rounded-md border border-stone-300 px-2.5 py-1 text-xs font-medium text-stone-700 hover:bg-stone-100">
                                        {{ $item->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('menu.item.toggle-habis', $item) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="rounded-md border border-stone-300 px-2.5 py-1 text-xs font-medium {{ $item->sold_out ? 'text-emerald-700 hover:bg-emerald-50' : 'text-rose-700 hover:bg-rose-50' }}">
                                        {{ $item->sold_out ? 'Jual lagi' : 'Tandai habis' }}
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('menu.item.duplikasi', $item) }}">
                                    @csrf
                                    <button type="submit" class="rounded-md border border-stone-300 px-2.5 py-1 text-xs font-medium text-stone-700 hover:bg-stone-100"
                                            onclick="return confirm('Duplikat menu beserta variannya?')">
                                        Duplikat
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('menu.item.destroy', $item) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-md border border-rose-200 px-2.5 py-1 text-xs font-medium text-rose-700 hover:bg-rose-50"
                                            onclick="return confirm('Hapus menu ini?')">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </div>

                        <form method="POST" action="{{ route('menu.item.update', $item) }}" class="grid grid-cols-1 gap-2 rounded-lg bg-stone-50 p-3 sm:grid-cols-6 sm:items-end">
                            @csrf
                            @method('PUT')
                            <div class="sm:col-span-2">
                                <label class="block text-[11px] text-stone-600 mb-1">Nama Menu</label>
                                <input name="nama" type="text" value="{{ $item->nama }}" required class="w-full rounded-lg border border-stone-300 px-2.5 py-1 text-sm">
                            </div>
                            <div>
                                <label class="block text-[11px] text-stone-600 mb-1">Kategori</label>
                                <select name="kategori_id" required class="w-full rounded-lg border border-stone-300 px-2.5 py-1 text-sm bg-white">
                                    @foreach ($kategoriList as $kat)
                                        <option value="{{ $kat->id }}" @selected($item->kategori_id === $kat->id)>{{ $kat->nama }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11px] text-stone-600 mb-1">Harga (Rp)</label>
                                <input name="harga" type="number" value="{{ $item->harga }}" min="0" required class="w-full rounded-lg border border-stone-300 px-2.5 py-1 text-sm">
                            </div>
                            <div>
                                <label class="block text-[11px] text-stone-600 mb-1">Stasiun</label>
                                <select name="stasiun" required class="w-full rounded-lg border border-stone-300 px-2.5 py-1 text-sm bg-white">
                                    @foreach ($stasiunList as $stasiun)
                                        <option value="{{ $stasiun->value }}" @selected($item->stasiun === $stasiun)>{{ ucfirst($stasiun->value) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11px] text-stone-600 mb-1">Urutan</label>
                                <input name="urutan" type="number" min="0" value="{{ $item->urutan }}" required class="w-full rounded-lg border border-stone-300 px-2.5 py-1 text-sm">
                            </div>
                            <div class="sm:col-span-3">
                                <label class="block text-[11px] text-stone-600 mb-1">Deskripsi Singkat</label>
                                <textarea name="deskripsi" rows="2" maxlength="500" class="w-full rounded-lg border border-stone-300 px-2.5 py-1 text-sm">{{ $item->deskripsi }}</textarea>
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-[11px] text-stone-600 mb-1">Foto Baru</label>
                                <input name="foto_path" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" class="w-full text-sm">
                                @if ($item->foto_path && $item->fotoUrl())
                                    <img src="{{ $item->fotoUrl() }}" alt="" class="mt-1 h-14 w-14 rounded-lg border border-stone-200 object-cover">
                                @endif
                                <label class="mt-1 inline-flex items-center gap-1 text-[11px] text-stone-600">
                                    <input type="checkbox" name="hapus_foto" value="1"> Hapus foto
                                </label>
                            </div>
                            <div class="flex flex-wrap items-center gap-3 sm:col-span-3">
                                <label class="inline-flex items-center gap-1 text-xs text-stone-700">
                                    <input type="checkbox" name="aktif" value="1" @checked($item->aktif)> Aktif
                                </label>
                                <label class="inline-flex items-center gap-1 text-xs text-stone-700">
                                    <input type="checkbox" name="sold_out" value="1" @checked($item->sold_out)> Sold Out
                                </label>
                                <button type="submit" class="rounded-md border border-stone-300 bg-white px-3 py-1 text-xs font-medium text-stone-700 hover:bg-stone-100">
                                    Simpan Perubahan
                                </button>
                            </div>
                        </form>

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
