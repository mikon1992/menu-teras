@extends('layouts.app')

@section('title', 'POS Kasir — ' . config('app.name', 'Menu Teras'))

@section('content')
    <div class="space-y-8">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-xl font-semibold text-stone-900">POS Kasir & Pesanan Harian</h1>
                <p class="text-sm text-stone-600">Buat pesanan langsung, atur status habis (sold out), konfirmasi, ubah, batal, dan catat pembayaran.</p>
            </div>
            <a href="{{ route('kas.index') }}"
               class="rounded-lg border border-stone-300 bg-white px-3.5 py-2 text-sm font-medium text-stone-700 hover:bg-stone-100">
                Buka / Tutup Kas Laci
            </a>
        </div>

        @if ($errors->any())
            <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 space-y-1">
                @foreach ($errors->all() as $err)
                    <div>{{ $err }}</div>
                @endforeach
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <section class="lg:col-span-1 rounded-xl border border-stone-200 bg-white p-5 space-y-4">
                <h2 class="text-base font-semibold text-stone-900">Buat Pesanan Langsung</h2>

                <form method="POST" action="{{ route('pos.store') }}" class="space-y-4">
                    @csrf

                    <div>
                        <label class="block text-xs font-medium text-stone-700 mb-1">Meja</label>
                        <select name="meja_id" required class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm">
                            @foreach ($mejaList as $meja)
                                <option value="{{ $meja->id }}">Meja {{ $meja->nomor }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-stone-700 mb-1">Nama Pemesan</label>
                        <input name="nama_pemesan" type="text" required class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm" placeholder="Nama pelanggan">
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-stone-700 mb-1">Menu</label>
                        <select id="pos-menu-select" name="items[0][menu_item_id]" required class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm">
                            @foreach ($menuList->where('sold_out', false) as $menu)
                                <option value="{{ $menu->id }}">
                                    {{ $menu->nama }} — Rp {{ number_format($menu->harga, 0, ',', '.') }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-stone-700 mb-1">Jumlah</label>
                            <input name="items[0][jumlah]" type="number" value="1" min="1" required class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-stone-700 mb-1">Bayar Sekarang (Opsional)</label>
                            <select name="metode_bayar" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm">
                                <option value="">Belum Bayar</option>
                                @foreach ($metodeBayarList as $metode)
                                    <option value="{{ $metode->value }}">{{ ucfirst($metode->value) }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-stone-700 mb-1">Catatan (Opsional)</label>
                        <input name="items[0][catatan]" type="text" class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
                    </div>

                    <button type="submit" class="w-full rounded-lg bg-stone-900 px-4 py-2 text-sm font-medium text-white hover:bg-stone-800">
                        Buat Pesanan (Langsung Dikonfirmasi)
                    </button>
                </form>
            </section>

            <section class="lg:col-span-2 rounded-xl border border-stone-200 bg-white p-5 space-y-4">
                <h2 class="text-base font-semibold text-stone-900">Ketersediaan Menu (Sold Out)</h2>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    @foreach ($menuList as $menu)
                        <div class="flex items-center justify-between gap-2 rounded-lg border border-stone-200 px-3 py-2 text-sm">
                            <div class="min-w-0">
                                <div class="font-medium text-stone-900 truncate">{{ $menu->nama }}</div>
                                <div class="text-xs text-stone-500">
                                    Rp {{ number_format($menu->harga, 0, ',', '.') }} · {{ ucfirst($menu->stasiun->value) }}
                                </div>
                            </div>

                            <form method="POST" action="{{ route('pos.menu.sold-out', $menu) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit"
                                        class="rounded-md border px-2.5 py-1 text-xs font-medium {{ $menu->sold_out ? 'border-rose-300 bg-rose-50 text-rose-700' : 'border-emerald-300 bg-emerald-50 text-emerald-700' }}">
                                    {{ $menu->sold_out ? 'Habis' : 'Tersedia' }}
                                </button>
                            </form>
                        </div>
                    @endforeach
                </div>
            </section>
        </div>

        <section class="rounded-xl border border-stone-200 bg-white p-5 space-y-4">
            <h2 class="text-base font-semibold text-stone-900">Daftar Pesanan Hari Ini</h2>

            @if ($pesananHarian->isEmpty())
                <p class="text-sm text-stone-500">Belum ada pesanan hari ini.</p>
            @else
                <div class="divide-y divide-stone-200">
                    @foreach ($pesananHarian as $pesanan)
                        <div class="py-4 space-y-3">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <span class="font-mono text-sm font-bold text-stone-900">{{ $pesanan->nomor_pesanan }}</span>
                                        <span class="rounded-full bg-stone-100 px-2.5 py-0.5 text-xs font-medium text-stone-700">
                                            Meja {{ $pesanan->meja->nomor }}
                                        </span>
                                        <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-medium text-amber-800">
                                            {{ str_replace('_', ' ', ucfirst($pesanan->status->value)) }}
                                        </span>
                                        <span class="rounded-full px-2.5 py-0.5 text-xs font-medium {{ $pesanan->status_bayar->value === 'lunas' ? 'bg-emerald-100 text-emerald-800' : 'bg-stone-100 text-stone-600' }}">
                                            {{ $pesanan->status_bayar->value === 'lunas' ? 'Lunas (' . ucfirst($pesanan->metode_bayar?->value ?? '') . ')' : 'Belum Bayar' }}
                                        </span>
                                    </div>
                                    <div class="mt-1 text-sm text-stone-700">
                                        Pemesan: <span class="font-medium">{{ $pesanan->nama_pemesan }}</span> ·
                                        Total: <span class="font-semibold">Rp {{ number_format($pesanan->total, 0, ',', '.') }}</span>
                                    </div>
                                    <ul class="mt-1 text-xs text-stone-500 list-disc list-inside">
                                        @foreach ($pesanan->itemPesanan as $item)
                                            <li>
                                                {{ $item->jumlah }}x {{ $item->nama_item }}
                                                @if ($item->nama_varian) ({{ $item->nama_varian }}) @endif
                                                — Rp {{ number_format($item->harga_satuan, 0, ',', '.') }}
                                            </li>
                                        @endforeach
                                    </ul>
                                    @if ($pesanan->alasan_batal)
                                        <div class="mt-1 text-xs text-rose-600">Alasan batal: {{ $pesanan->alasan_batal }}</div>
                                    @endif
                                </div>

                                <div class="flex flex-wrap items-center gap-2">
                                    @can('konfirmasi', $pesanan)
                                        <form method="POST" action="{{ route('pos.pesanan.konfirmasi', $pesanan) }}">
                                            @csrf
                                            <button type="submit" class="rounded-lg bg-stone-900 px-3 py-1.5 text-xs font-medium text-white hover:bg-stone-800">
                                                Konfirmasi
                                            </button>
                                        </form>
                                    @endcan

                                    @can('ubah', $pesanan)
                                        <a href="{{ route('pos.pesanan.edit', $pesanan) }}"
                                           class="rounded-lg border border-stone-300 px-3 py-1.5 text-xs font-medium text-stone-700 hover:bg-stone-100">
                                            Ubah
                                        </a>
                                    @endcan

                                    @can('bayar', $pesanan)
                                        @if ($pesanan->status_bayar->value !== 'lunas')
                                            <form method="POST" action="{{ route('pos.pesanan.bayar', $pesanan) }}" class="inline-flex items-center gap-1">
                                                @csrf
                                                <select name="metode_bayar" class="rounded-lg border border-stone-300 bg-white px-2 py-1 text-xs">
                                                    @foreach ($metodeBayarList as $metode)
                                                        <option value="{{ $metode->value }}">{{ ucfirst($metode->value) }}</option>
                                                    @endforeach
                                                </select>
                                                <button type="submit" class="rounded-lg bg-emerald-700 px-3 py-1.5 text-xs font-medium text-white hover:bg-emerald-800">
                                                    Catat Lunas
                                                </button>
                                            </form>
                                        @endif
                                    @endcan

                                    @can('batal', $pesanan)
                                        <form method="POST" action="{{ route('pos.pesanan.batal', $pesanan) }}" class="inline-flex items-center gap-1">
                                            @csrf
                                            <input name="alasan" type="text" required placeholder="Alasan batal"
                                                   class="w-36 rounded-lg border border-stone-300 px-2 py-1 text-xs">
                                            <button type="submit" class="rounded-lg border border-rose-300 px-3 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-50">
                                                Batalkan
                                            </button>
                                        </form>
                                    @endcan
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
@endsection
