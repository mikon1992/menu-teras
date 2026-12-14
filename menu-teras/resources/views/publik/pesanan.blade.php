@extends('layouts.publik')

@section('title', 'Pesanan ' . $pesanan->nomor_pesanan)

@section('content')
    <div class="space-y-5">
        <div class="rounded-xl border border-stone-200 bg-stone-50 p-4 space-y-2">
            <div class="flex items-center justify-between">
                <span class="text-xs text-stone-500">Nomor Pesanan</span>
                <span class="font-mono text-sm font-bold text-stone-900">{{ $pesanan->nomor_pesanan }}</span>
            </div>
            <div class="flex items-center justify-between text-sm">
                <span class="text-stone-500">Meja</span>
                <span class="font-medium text-stone-900">
                    {{ $pesanan->meja ? 'Meja ' . $pesanan->meja->nomor : 'Tanpa Meja' }}
                </span>
            </div>
            <div class="flex items-center justify-between text-sm">
                <span class="text-stone-500">Pemesan</span>
                <span class="font-medium text-stone-900">{{ $pesanan->nama_pemesan }}</span>
            </div>
            <div class="flex items-center justify-between text-sm">
                <span class="text-stone-500">Status</span>
                <span id="status-tampil-pesanan" class="rounded-full bg-white border border-stone-200 px-2.5 py-0.5 text-xs font-semibold text-stone-800">
                    {{ $statusData['status_tampil'] }}
                </span>
            </div>
        </div>

        @if ($pesanan->status_bayar->value === 'belum_bayar' && $pesanan->status->value !== 'dibatalkan')
            <div class="rounded-xl border-2 border-amber-300 bg-amber-50 p-5 text-center space-y-3">
                <p class="text-sm font-semibold text-amber-900">Tunjukkan QR ini ke kasir</p>

                <div class="inline-block rounded-xl bg-white p-3 border border-amber-200 shadow-xs">
                    <canvas class="mx-auto h-48 w-48" data-qr-value="{{ $urlScan }}" aria-label="QR pembayaran pesanan"></canvas>
                </div>

                <div>
                    <div class="text-xs uppercase tracking-wider text-amber-700">Kode Pesanan</div>
                    <div class="mt-1 font-mono text-3xl font-bold tracking-[0.25em] text-stone-900">
                        {{ $pesanan->kode_pendek }}
                    </div>
                </div>
            </div>
        @endif

        @if ($pesanan->status->value === 'dibatalkan')
            <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800 space-y-1">
                <div class="font-semibold">Pesanan Dibatalkan</div>
                @if ($pesanan->alasan_batal)
                    <div>Alasan: {{ $pesanan->alasan_batal }}</div>
                @endif
            </div>
        @elseif ($pesanan->status->value !== 'menunggu_bayar')
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wide text-emerald-800">Progres Pesanan</span>
                    <span class="text-xs font-medium text-emerald-700">
                        {{ $pesanan->status_bayar->value === 'lunas' ? 'Lunas' : 'Belum Bayar' }}
                    </span>
                </div>
                <div id="daftar-status-tiket" class="space-y-2">
                    @forelse ($statusData['tiket'] as $tiket)
                        <div class="flex items-center justify-between rounded-lg bg-white px-3 py-2 border border-emerald-100 text-sm">
                            <span class="font-medium text-stone-800 uppercase">{{ $tiket['stasiun'] }}</span>
                            <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-800">
                                {{ $tiket['label'] }}
                            </span>
                        </div>
                    @empty
                        <div class="text-xs text-emerald-800">Pesanan diteruskan ke dapur.</div>
                    @endforelse
                </div>
            </div>
        @endif

        <div class="rounded-xl border border-stone-200 bg-white p-4 space-y-3">
            <h2 class="text-sm font-semibold text-stone-900">Rincian Item</h2>
            <div class="divide-y divide-stone-100 text-sm">
                @foreach ($pesanan->itemPesanan as $item)
                    <div class="py-2 flex items-start justify-between gap-3">
                        <div>
                            <div class="font-medium text-stone-900">
                                {{ $item->nama_item }}
                                @if ($item->nama_varian)
                                    <span class="text-stone-500">({{ $item->nama_varian }})</span>
                                @endif
                            </div>
                            <div class="text-xs text-stone-500">
                                {{ $item->jumlah }} x Rp {{ number_format($item->harga_satuan, 0, ',', '.') }}
                            </div>
                            @if ($item->catatan)
                                <div class="text-xs text-stone-400">Catatan: {{ $item->catatan }}</div>
                            @endif
                        </div>
                        <div class="font-medium text-stone-900">
                            Rp {{ number_format($item->jumlah * $item->harga_satuan, 0, ',', '.') }}
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="border-t border-stone-200 pt-2.5 flex items-center justify-between font-semibold text-stone-900">
                <span>Total</span>
                <span>Rp {{ number_format($pesanan->total, 0, ',', '.') }}</span>
            </div>
        </div>

        @if ($bolehUbahAtauBatal)
            <div class="rounded-xl border border-stone-200 bg-white p-4 space-y-4">
                <h2 class="text-sm font-semibold text-stone-900">Ubah Pesanan</h2>

                @if ($errors->any())
                    <div class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-800 space-y-1">
                        @foreach ($errors->all() as $err)
                            <div>{{ $err }}</div>
                        @endforeach
                    </div>
                @endif

                <form id="form-ubah-pesanan-publik" method="POST" action="{{ route('publik.pesanan.update', $pesanan->token_publik) }}" class="space-y-3">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="ubah_nama_pemesan" class="block text-xs font-medium text-stone-700 mb-1">Nama Pemesan</label>
                        <input
                            id="ubah_nama_pemesan"
                            name="nama_pemesan"
                            type="text"
                            value="{{ old('nama_pemesan', $pesanan->nama_pemesan) }}"
                            required
                            class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm"
                        >
                    </div>

                    <div id="daftar-item-ubah" class="space-y-2.5">
                        @foreach ($pesanan->itemPesanan as $idx => $item)
                            <div class="baris-item-ubah rounded-lg border border-stone-200 bg-stone-50 p-2.5 space-y-2">
                                <div class="flex items-center gap-2">
                                    <select name="items[{{ $idx }}][menu_item_id]" class="flex-1 rounded-lg border border-stone-300 bg-white px-2.5 py-1.5 text-xs">
                                        @foreach ($menuAktif as $menu)
                                            <option value="{{ $menu->id }}" @selected($item->menu_item_id === $menu->id)>
                                                {{ $menu->nama }} — Rp {{ number_format($menu->harga, 0, ',', '.') }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <input
                                        name="items[{{ $idx }}][jumlah]"
                                        type="number"
                                        min="1"
                                        max="99"
                                        value="{{ $item->jumlah }}"
                                        required
                                        class="w-16 rounded-lg border border-stone-300 bg-white px-2 py-1.5 text-xs text-center"
                                    >
                                    <button type="button" data-hapus-baris class="rounded border border-rose-200 px-2 py-1 text-xs text-rose-700 hover:bg-rose-50">
                                        Hapus
                                    </button>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                    @if ($item->varian_id)
                                        <input type="hidden" name="items[{{ $idx }}][varian_id]" value="{{ $item->varian_id }}">
                                    @endif
                                    <input
                                        name="items[{{ $idx }}][catatan]"
                                        type="text"
                                        value="{{ $item->catatan }}"
                                        placeholder="Catatan (opsional)"
                                        class="w-full rounded-lg border border-stone-300 bg-white px-2.5 py-1 text-xs sm:col-span-2"
                                    >
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <button type="button" id="tombol-tambah-item-ubah" class="w-full rounded-lg border border-dashed border-stone-300 px-3 py-2 text-xs font-medium text-stone-700 hover:bg-stone-50">
                        + Tambah Baris Item
                    </button>

                    <button type="submit" class="w-full rounded-lg bg-stone-900 px-4 py-2 text-sm font-medium text-white hover:bg-stone-800">
                        Simpan Perubahan
                    </button>
                </form>

                <form method="POST" action="{{ route('publik.pesanan.batal', $pesanan->token_publik) }}" class="pt-2 border-t border-stone-100">
                    @csrf
                    <button type="submit"
                            class="w-full rounded-lg border border-rose-300 bg-white px-4 py-2 text-sm font-medium text-rose-700 hover:bg-rose-50">
                        Batalkan Pesanan
                    </button>
                </form>
            </div>
        @endif

        @if ($pesanan->meja)
            <div class="pt-2">
                <a href="{{ route('home', ['meja' => $pesanan->meja->kode_qr]) }}"
                   class="block w-full text-center rounded-lg border border-stone-300 px-4 py-2 text-sm font-medium text-stone-700 hover:bg-stone-100">
                    Kembali ke Menu Meja {{ $pesanan->meja->nomor }}
                </a>
            </div>
        @endif
    </div>

    @push('scripts')
    <script>
        (() => {
            const tokenPublik = @json($pesanan->token_publik);
            const statusAwal = @json($pesanan->status->value);
            const statusUrl = @json(route('publik.pesanan.status', $pesanan->token_publik));

            const daftarUbah = document.getElementById('daftar-item-ubah');
            const tombolTambah = document.getElementById('tombol-tambah-item-ubah');
            const menuOpsi = @json($menuAktif->map(fn ($m) => ['id' => $m->id, 'nama' => $m->nama, 'harga' => $m->harga])->values());

            function reindexBaris() {
                if (!daftarUbah) return;
                daftarUbah.querySelectorAll('.baris-item-ubah').forEach((row, idx) => {
                    row.querySelectorAll('[name]').forEach((el) => {
                        el.name = el.name.replace(/items\[\d+\]/, `items[${idx}]`);
                    });
                });
            }

            if (daftarUbah) {
                daftarUbah.addEventListener('click', (e) => {
                    const btn = e.target.closest('[data-hapus-baris]');
                    if (!btn) return;
                    if (daftarUbah.querySelectorAll('.baris-item-ubah').length <= 1) return;
                    btn.closest('.baris-item-ubah').remove();
                    reindexBaris();
                });
            }

            if (tombolTambah && daftarUbah && menuOpsi.length > 0) {
                tombolTambah.addEventListener('click', () => {
                    const idx = daftarUbah.querySelectorAll('.baris-item-ubah').length;
                    if (idx >= 30) return;

                    const optionsHtml = menuOpsi.map((m) =>
                        `<option value="${m.id}">${m.nama} — Rp ${Number(m.harga).toLocaleString('id-ID')}</option>`
                    ).join('');

                    const row = document.createElement('div');
                    row.className = 'baris-item-ubah rounded-lg border border-stone-200 bg-stone-50 p-2.5 space-y-2';
                    row.innerHTML = `
                        <div class="flex items-center gap-2">
                            <select name="items[${idx}][menu_item_id]" class="flex-1 rounded-lg border border-stone-300 bg-white px-2.5 py-1.5 text-xs">${optionsHtml}</select>
                            <input name="items[${idx}][jumlah]" type="number" min="1" max="99" value="1" required class="w-16 rounded-lg border border-stone-300 bg-white px-2 py-1.5 text-xs text-center">
                            <button type="button" data-hapus-baris class="rounded border border-rose-200 px-2 py-1 text-xs text-rose-700 hover:bg-rose-50">Hapus</button>
                        </div>
                        <input name="items[${idx}][catatan]" type="text" placeholder="Catatan (opsional)" class="w-full rounded-lg border border-stone-300 bg-white px-2.5 py-1 text-xs">
                    `;
                    daftarUbah.appendChild(row);
                });
            }

            async function cekStatus() {
                try {
                    const res = await fetch(statusUrl, { headers: { 'Accept': 'application/json' } });
                    if (!res.ok) return;
                    const data = await res.json();

                    if (statusAwal === 'menunggu_bayar' && data.status !== 'menunggu_bayar') {
                        window.location.reload();
                        return;
                    }

                    const statusBadge = document.getElementById('status-tampil-pesanan');
                    if (statusBadge && data.status_tampil) {
                        statusBadge.textContent = data.status_tampil;
                    }

                    const tiketBox = document.getElementById('daftar-status-tiket');
                    if (tiketBox && Array.isArray(data.tiket) && data.tiket.length > 0) {
                        tiketBox.innerHTML = data.tiket.map((t) => `
                            <div class="flex items-center justify-between rounded-lg bg-white px-3 py-2 border border-emerald-100 text-sm">
                                <span class="font-medium text-stone-800 uppercase">${t.stasiun}</span>
                                <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-800">${t.label}</span>
                            </div>
                        `).join('');
                    }

                    if (data.status === 'selesai' || data.status === 'dibatalkan') {
                        clearInterval(timer);
                    }
                } catch (e) {}
            }

            const timer = setInterval(cekStatus, 4000);
        })();
    </script>
    @endpush
@endsection
