@extends('layouts.app')

@section('title', 'Kelola Meja — ' . config('app.name', 'Menu Teras'))

@section('content')
    <div class="space-y-6">
        @include('partials.nav.menu')

        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-semibold text-stone-900">Kelola Meja</h1>
                <p class="text-sm text-stone-600">Tambah, ubah nomor, regenerate kode QR, dan hapus meja tanpa pesanan.</p>
            </div>
            <a href="{{ route('meja.cetak') }}"
               class="rounded-lg bg-stone-900 px-3.5 py-2 text-sm font-medium text-white hover:bg-stone-800">
                Cetak QR Meja
            </a>
        </div>

        <section class="rounded-xl border border-stone-200 bg-white p-5 space-y-3">
            <h2 class="text-base font-semibold text-stone-900">Tambah Meja</h2>
            <form method="POST" action="{{ route('meja.store') }}" class="flex flex-wrap items-end gap-3">
                @csrf
                <div>
                    <label for="nomor" class="mb-1 block text-xs text-stone-600">Nomor Meja</label>
                    <input id="nomor" name="nomor" type="text" value="{{ old('nomor') }}" maxlength="20" required
                           placeholder="cth. 11"
                           class="w-40 rounded-lg border border-stone-300 px-3 py-2 text-sm">
                </div>
                <button type="submit" class="rounded-lg bg-stone-900 px-4 py-2 text-sm font-medium text-white hover:bg-stone-800">
                    Tambah Meja
                </button>
            </form>
        </section>

        <section class="rounded-xl border border-stone-200 bg-white p-5">
            <div class="mb-3 flex flex-wrap items-baseline justify-between gap-2">
                <h2 class="text-base font-semibold text-stone-900">Daftar Meja</h2>
                <p class="text-xs text-stone-500">Meja dengan pesanan tidak bisa dihapus.</p>
            </div>

            @if ($mejaList->isEmpty())
                <p class="py-6 text-center text-sm text-stone-500">Belum ada meja. Tambah meja di atas.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-stone-200 text-sm">
                        <thead>
                            <tr class="text-left text-xs uppercase tracking-wide text-stone-500">
                                <th class="py-2 pr-3">Nomor</th>
                                <th class="py-2 pr-3">Kode QR</th>
                                <th class="py-2 pr-3">URL Menu</th>
                                <th class="py-2 pr-3 text-center">Pesanan</th>
                                <th class="py-2">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100">
                            @foreach ($mejaList as $meja)
                                <tr class="align-top">
                                    <td class="py-3 pr-3">
                                        <form method="POST" action="{{ route('meja.update', $meja) }}" class="flex items-center gap-1">
                                            @csrf
                                            @method('PUT')
                                            <input name="nomor" type="text" value="{{ $meja->nomor }}" maxlength="20" required
                                                   class="w-20 rounded-lg border border-stone-300 px-2 py-1 text-sm">
                                            <button type="submit" class="rounded-md border border-stone-300 px-2 py-1 text-xs font-medium text-stone-700 hover:bg-stone-100">
                                                Simpan
                                            </button>
                                        </form>
                                    </td>
                                    <td class="py-3 pr-3 font-mono text-xs text-stone-700">{{ $meja->kode_qr }}</td>
                                    <td class="py-3 pr-3 max-w-xs">
                                        <a href="{{ $meja->urlQr() }}" target="_blank" rel="noopener"
                                           class="break-all text-xs text-stone-500 hover:text-stone-900">
                                            {{ $meja->urlQr() }}
                                        </a>
                                    </td>
                                    <td class="py-3 pr-3 text-center">{{ $meja->pesanan_count }}</td>
                                    <td class="py-3">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <a href="{{ route('meja.qr', $meja) }}" target="_blank"
                                               class="rounded-md border border-stone-300 px-2 py-1 text-xs font-medium text-stone-700 hover:bg-stone-100">
                                                QR
                                            </a>
                                            <form method="POST" action="{{ route('meja.regenerate', $meja) }}">
                                                @csrf
                                                <button type="submit" class="rounded-md border border-amber-300 bg-amber-50 px-2 py-1 text-xs font-medium text-amber-800 hover:bg-amber-100"
                                                        onclick="return confirm('Regenerasi kode QR? Kode lama tidak akan berlaku.')">
                                                    Regenerate
                                                </button>
                                            </form>
                                            <form method="POST" action="{{ route('meja.destroy', $meja) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                        @disabled($meja->pesanan_count > 0)
                                                        class="rounded-md border border-rose-200 px-2 py-1 text-xs font-medium text-rose-700 hover:bg-rose-50 disabled:cursor-not-allowed disabled:opacity-40"
                                                        @if ($meja->pesanan_count > 0) title="Meja masih memiliki pesanan" @endif
                                                        onclick="return confirm('Hapus meja ini?')">
                                                    Hapus
                                                </button>
                                            </form>
                                        </div>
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
