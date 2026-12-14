@extends('layouts.app')

@section('title', 'Kelola Meja & QR — '.config('app.name', 'Menu Teras'))

@section('content')
    <div class="space-y-8">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-xl font-semibold text-stone-900">Kelola Meja &amp; QR</h1>
                <p class="text-sm text-stone-600">Tambah, ubah nomor, atau buat ulang kode QR meja.</p>
            </div>

            <a href="{{ route('owner.meja.cetak') }}"
               class="rounded-lg bg-stone-900 px-4 py-2 text-sm font-medium text-white hover:bg-stone-800">
                Cetak QR Meja
            </a>
        </div>

        <section class="rounded-xl border border-stone-200 bg-white p-5 space-y-4">
            <h2 class="text-base font-semibold text-stone-900">Tambah Meja</h2>

            <form method="POST" action="{{ route('owner.meja.store') }}" class="flex flex-wrap items-end gap-3">
                @csrf
                <div>
                    <label for="nomor" class="mb-1 block text-xs text-stone-600">Nomor Meja</label>
                    <input id="nomor" name="nomor" type="text" required maxlength="30"
                           value="{{ old('nomor') }}"
                           class="w-48 rounded-lg border border-stone-300 px-3 py-1.5 text-sm">
                </div>
                <button type="submit" class="rounded-lg bg-stone-900 px-4 py-1.5 text-sm font-medium text-white hover:bg-stone-800">
                    + Tambah Meja
                </button>
            </form>
        </section>

        <section class="overflow-x-auto rounded-xl border border-stone-200 bg-white">
            <table class="min-w-full text-sm">
                <thead class="bg-stone-50 text-left text-xs uppercase tracking-wide text-stone-500">
                    <tr>
                        <th class="px-4 py-3">Meja</th>
                        <th class="px-4 py-3">Kode QR</th>
                        <th class="px-4 py-3">URL</th>
                        <th class="px-4 py-3">Pesanan</th>
                        <th class="px-4 py-3">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @foreach ($mejaList as $meja)
                        <tr>
                            <td class="px-4 py-3">
                                <form method="POST" action="{{ route('owner.meja.update', $meja) }}" class="flex items-center gap-2">
                                    @csrf
                                    @method('PUT')
                                    <input name="nomor" type="text" value="{{ $meja->nomor }}" required maxlength="30"
                                           class="w-24 rounded-lg border border-stone-300 px-2 py-1 text-sm">
                                    <button type="submit" class="rounded-md border border-stone-300 px-2 py-1 text-xs font-medium text-stone-700 hover:bg-stone-100">
                                        Simpan
                                    </button>
                                </form>
                            </td>
                            <td class="px-4 py-3 font-mono text-xs text-stone-700">{{ $meja->kode_qr }}</td>
                            <td class="px-4 py-3 text-xs text-stone-500">
                                <span class="block break-all">{{ $meja->urlQr() }}</span>
                                <a href="{{ $meja->urlQr() }}" target="_blank" rel="noopener"
                                   class="mt-1 inline-block text-rose-700 hover:underline">Buka</a>
                            </td>
                            <td class="px-4 py-3">{{ $meja->pesanan_count }}</td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap items-center gap-2">
                                    <form method="POST" action="{{ route('owner.meja.regenerate', $meja) }}">
                                        @csrf
                                        <button type="submit" class="rounded-md border border-amber-300 bg-amber-50 px-2 py-1 text-xs font-medium text-amber-800 hover:bg-amber-100">
                                            Regenerate QR
                                        </button>
                                    </form>
                                    <a href="{{ route('owner.meja.svg', $meja) }}" download
                                       class="rounded-md border border-stone-300 px-2 py-1 text-xs font-medium text-stone-700 hover:bg-stone-100">
                                        SVG
                                    </a>
                                    <form method="POST" action="{{ route('owner.meja.destroy', $meja) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                @disabled($meja->pesanan_count > 0)
                                                onclick="return confirm('Hapus meja {{ $meja->nomor }}?')"
                                                class="rounded-md border border-rose-200 px-2 py-1 text-xs font-medium text-rose-700 hover:bg-rose-50 disabled:cursor-not-allowed disabled:opacity-40">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>
    </div>
@endsection
