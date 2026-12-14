@extends('layouts.publik')

@section('title', config('app.name', 'Menu Teras'))

@section('header-right')
    <span class="text-xs text-stone-500">Buka {{ $jamBuka }} WIB</span>
@endsection

@section('content')
    @if (! $adaParamMeja)
        <section class="py-10 text-center space-y-3">
            <h1 class="text-2xl font-semibold tracking-tight text-stone-900">Menu Teras</h1>
            <p class="text-sm text-stone-600">
                Silakan pindai QR Code pada meja Anda untuk mulai memesan.
            </p>
            <p class="text-xs text-stone-500">Jam operasional mulai pukul {{ $jamBuka }} WIB</p>
        </section>
    @elseif ($mejaTidakDikenal)
        <section class="py-10 text-center space-y-3">
            <div class="inline-flex h-12 w-12 items-center justify-center rounded-full bg-rose-100 text-rose-700 font-semibold">
                !
            </div>
            <h1 class="text-lg font-semibold text-stone-900">Meja tidak dikenal</h1>
            <p class="text-sm text-stone-600">
                QR Code atau nomor meja yang Anda akses tidak terdaftar. Silakan hubungi pramusaji atau kasir.
            </p>
        </section>
    @else
        <div class="space-y-6 pb-28">
            <div class="rounded-xl bg-stone-100 px-4 py-3 flex items-center justify-between">
                <div>
                    <div class="text-xs text-stone-500">Meja Anda</div>
                    <div class="text-base font-semibold text-stone-900">Meja {{ $meja->nomor }}</div>
                </div>
                <span class="rounded-full bg-white px-3 py-1 text-xs font-medium text-stone-700 border border-stone-200">
                    Buka {{ $jamBuka }} WIB
                </span>
            </div>

            @if ($errors->any())
                <div class="rounded-lg border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs text-rose-800 space-y-1">
                    @foreach ($errors->all() as $err)
                        <div>{{ $err }}</div>
                    @endforeach
                </div>
            @endif

            <div class="space-y-6">
                @foreach ($kategoriList as $kategori)
                    @if ($kategori->menuItems->isNotEmpty())
                        <section class="space-y-3">
                            <h2 class="text-sm font-semibold uppercase tracking-wide text-stone-500">
                                {{ $kategori->nama }}
                            </h2>

                            <div class="space-y-3">
                                @foreach ($kategori->menuItems as $item)
                                    <div class="rounded-xl border border-stone-200 p-3.5 space-y-2.5 {{ $item->sold_out ? 'bg-stone-50 opacity-75' : 'bg-white' }}">
                                        <div class="flex items-start justify-between gap-3">
                                            <div>
                                                <div class="font-medium text-stone-900">{{ $item->nama }}</div>
                                                <div class="text-sm font-semibold text-stone-700">
                                                    Rp {{ number_format($item->harga, 0, ',', '.') }}
                                                </div>
                                            </div>

                                            @if ($item->sold_out)
                                                <span class="rounded-full bg-rose-100 px-2.5 py-0.5 text-xs font-semibold text-rose-700">
                                                    Habis
                                                </span>
                                            @endif
                                        </div>

                                        @if ($item->varian->isNotEmpty())
                                            <select
                                                data-varian-select="{{ $item->id }}"
                                                @disabled($item->sold_out)
                                                class="w-full rounded-lg border border-stone-300 px-3 py-2 text-xs bg-white disabled:bg-stone-100"
                                            >
                                                @foreach ($item->varian as $varian)
                                                    <option
                                                        value="{{ $varian->id }}"
                                                        data-nama="{{ $varian->nama }}"
                                                        data-tambahan="{{ $varian->tambahan_harga }}"
                                                    >
                                                        {{ $varian->nama }}
                                                        @if ($varian->tambahan_harga > 0)
                                                            (+Rp {{ number_format($varian->tambahan_harga, 0, ',', '.') }})
                                                        @endif
                                                    </option>
                                                @endforeach
                                            </select>
                                        @endif

                                        <div class="flex items-center gap-2">
                                            <input
                                                type="text"
                                                data-catatan-input="{{ $item->id }}"
                                                @disabled($item->sold_out)
                                                placeholder="Catatan (opsional)"
                                                class="flex-1 rounded-lg border border-stone-300 px-3 py-1.5 text-xs disabled:bg-stone-100"
                                            >
                                            <button
                                                type="button"
                                                data-tambah-keranjang
                                                data-menu-id="{{ $item->id }}"
                                                data-menu-nama="{{ $item->nama }}"
                                                data-menu-harga="{{ $item->harga }}"
                                                @disabled($item->sold_out)
                                                class="rounded-lg px-3.5 py-1.5 text-xs font-medium text-white transition {{ $item->sold_out ? 'bg-stone-300 cursor-not-allowed' : 'bg-stone-900 hover:bg-stone-800' }}"
                                            >
                                                {{ $item->sold_out ? 'Habis' : '+ Pesan' }}
                                            </button>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </section>
                    @endif
                @endforeach
            </div>

            <form id="form-pesanan-qr" method="POST" action="{{ route('publik.pesanan.store') }}" class="rounded-xl border border-stone-200 bg-stone-50 p-4 space-y-3">
                @csrf
                <input type="hidden" name="meja_id" value="{{ $meja->id }}">

                <h3 class="text-sm font-semibold text-stone-900">Keranjang Pesanan</h3>

                <div id="daftar-keranjang" class="space-y-2 text-xs text-stone-600">
                    <p id="keranjang-kosong" class="text-stone-400">Belum ada item dipilih.</p>
                </div>

                <div id="input-keranjang-tersembunyi"></div>

                <div class="flex items-center justify-between border-t border-stone-200 pt-2.5 text-sm font-semibold text-stone-900">
                    <span>Total</span>
                    <span id="total-keranjang">Rp 0</span>
                </div>

                <div>
                    <label for="nama_pemesan" class="block text-xs font-medium text-stone-700 mb-1">
                        Nama Pemesan
                    </label>
                    <input
                        id="nama_pemesan"
                        name="nama_pemesan"
                        type="text"
                        value="{{ old('nama_pemesan') }}"
                        required
                        placeholder="Masukkan nama Anda"
                        class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm focus:border-stone-900 focus:outline-none"
                    >
                </div>

                <button
                    type="submit"
                    id="tombol-kirim-pesanan"
                    class="w-full rounded-lg bg-stone-900 px-4 py-2.5 text-sm font-medium text-white hover:bg-stone-800 disabled:bg-stone-300"
                >
                    Kirim Pesanan
                </button>
            </form>
        </div>

        @push('scripts')
        <script>
            (() => {
                const keranjang = [];
                const daftarEl = document.getElementById('daftar-keranjang');
                const hiddenEl = document.getElementById('input-keranjang-tersembunyi');
                const totalEl = document.getElementById('total-keranjang');

                function formatRupiah(angka) {
                    return 'Rp ' + Number(angka).toLocaleString('id-ID');
                }

                function renderKeranjang() {
                    hiddenEl.innerHTML = '';
                    daftarEl.innerHTML = '';

                    if (keranjang.length === 0) {
                        daftarEl.innerHTML = '<p class="text-stone-400">Belum ada item dipilih.</p>';
                        totalEl.textContent = formatRupiah(0);
                        return;
                    }

                    let total = 0;

                    keranjang.forEach((item, idx) => {
                        const subtotal = item.harga * item.jumlah;
                        total += subtotal;

                        const row = document.createElement('div');
                        row.className = 'flex items-center justify-between gap-2 rounded-lg bg-white border border-stone-200 px-3 py-2';
                        row.innerHTML = `
                            <div class="min-w-0">
                                <div class="font-medium text-stone-900 truncate">${item.nama}${item.varianNama ? ' (' + item.varianNama + ')' : ''}</div>
                                <div class="text-stone-500">${item.jumlah} x ${formatRupiah(item.harga)}</div>
                                ${item.catatan ? `<div class="text-[11px] text-stone-400">Catatan: ${item.catatan}</div>` : ''}
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0">
                                <button type="button" data-kurang="${idx}" class="h-6 w-6 rounded border border-stone-300 text-stone-700">-</button>
                                <span class="w-5 text-center font-medium text-stone-900">${item.jumlah}</span>
                                <button type="button" data-tambah="${idx}" class="h-6 w-6 rounded border border-stone-300 text-stone-700">+</button>
                            </div>
                        `;
                        daftarEl.appendChild(row);

                        hiddenEl.insertAdjacentHTML('beforeend', `
                            <input type="hidden" name="items[${idx}][menu_item_id]" value="${item.menuId}">
                            ${item.varianId ? `<input type="hidden" name="items[${idx}][varian_id]" value="${item.varianId}">` : ''}
                            <input type="hidden" name="items[${idx}][jumlah]" value="${item.jumlah}">
                            ${item.catatan ? `<input type="hidden" name="items[${idx}][catatan]" value="${item.catatan.replace(/"/g, '&quot;')}">` : ''}
                        `);
                    });

                    totalEl.textContent = formatRupiah(total);

                    daftarEl.querySelectorAll('[data-kurang]').forEach((btn) => {
                        btn.addEventListener('click', () => {
                            const i = Number(btn.getAttribute('data-kurang'));
                            if (keranjang[i].jumlah > 1) {
                                keranjang[i].jumlah -= 1;
                            } else {
                                keranjang.splice(i, 1);
                            }
                            renderKeranjang();
                        });
                    });

                    daftarEl.querySelectorAll('[data-tambah]').forEach((btn) => {
                        btn.addEventListener('click', () => {
                            const i = Number(btn.getAttribute('data-tambah'));
                            keranjang[i].jumlah += 1;
                            renderKeranjang();
                        });
                    });
                }

                document.querySelectorAll('[data-tambah-keranjang]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        const menuId = Number(btn.getAttribute('data-menu-id'));
                        const nama = btn.getAttribute('data-menu-nama');
                        let harga = Number(btn.getAttribute('data-menu-harga'));

                        const select = document.querySelector(`[data-varian-select="${menuId}"]`);
                        let varianId = null;
                        let varianNama = null;
                        if (select) {
                            const opt = select.options[select.selectedIndex];
                            varianId = Number(opt.value);
                            varianNama = opt.getAttribute('data-nama');
                            harga += Number(opt.getAttribute('data-tambahan') || 0);
                        }

                        const catatanEl = document.querySelector(`[data-catatan-input="${menuId}"]`);
                        const catatan = catatanEl ? catatanEl.value.trim() : '';

                        const existing = keranjang.find(
                            (k) => k.menuId === menuId && k.varianId === varianId && k.catatan === catatan
                        );
                        if (existing) {
                            existing.jumlah += 1;
                        } else {
                            keranjang.push({ menuId, nama, varianId, varianNama, harga, jumlah: 1, catatan });
                        }

                        if (catatanEl) catatanEl.value = '';
                        renderKeranjang();
                    });
                });
            })();
        </script>
        @endpush
    @endif
@endsection
