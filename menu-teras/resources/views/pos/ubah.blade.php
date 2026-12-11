@extends('layouts.app')

@section('title', 'Ubah Pesanan ' . $pesanan->nomor_pesanan)

@section('content')
    <div class="max-w-xl mx-auto space-y-6">
        <div class="flex items-center justify-between">
            <h1 class="text-xl font-semibold text-stone-900">Ubah Pesanan {{ $pesanan->nomor_pesanan }}</h1>
            <a href="{{ route('pos.index') }}" class="text-sm text-stone-600 hover:text-stone-900">Kembali</a>
        </div>

        <form method="POST" action="{{ route('pos.pesanan.update', $pesanan) }}" class="rounded-xl border border-stone-200 bg-white p-6 space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-xs font-medium text-stone-700 mb-1">Nama Pemesan</label>
                <input name="nama_pemesan" type="text" value="{{ old('nama_pemesan', $pesanan->nama_pemesan) }}" required
                       class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
                @error('nama_pemesan')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="space-y-3">
                <div class="text-xs font-medium text-stone-700">Item Pesanan</div>
                @foreach ($pesanan->itemPesanan as $idx => $item)
                    <div class="grid grid-cols-3 gap-2">
                        <select name="items[{{ $idx }}][menu_item_id]" class="col-span-2 rounded-lg border border-stone-300 bg-white px-2.5 py-1.5 text-sm">
                            @foreach ($menuList as $menu)
                                <option value="{{ $menu->id }}" @selected($item->menu_item_id === $menu->id)>
                                    {{ $menu->nama }} (Rp {{ number_format($menu->harga, 0, ',', '.') }})
                                </option>
                            @endforeach
                        </select>
                        <input name="items[{{ $idx }}][jumlah]" type="number" min="1" value="{{ $item->jumlah }}" required
                               class="rounded-lg border border-stone-300 px-2.5 py-1.5 text-sm">
                    </div>
                @endforeach
            </div>

            <div>
                <label class="block text-xs font-medium text-stone-700 mb-1">Alasan Perubahan (Wajib)</label>
                <input name="alasan" type="text" value="{{ old('alasan') }}" required placeholder="contoh: Pelanggan ganti varian/jumlah"
                       class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
                @error('alasan')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <a href="{{ route('pos.index') }}" class="rounded-lg border border-stone-300 px-4 py-2 text-sm font-medium text-stone-700">
                    Batal
                </a>
                <button type="submit" class="rounded-lg bg-stone-900 px-4 py-2 text-sm font-medium text-white hover:bg-stone-800">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
@endsection
