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
                QR Code yang Anda akses tidak terdaftar. Silakan hubungi pramusaji atau kasir.
            </p>
        </section>
    @else
        @php
            $daftarMenu = [];
            foreach ($kategoriList as $kategori) {
                foreach ($kategori->menuItems as $item) {
                    $daftarMenu[] = [
                        'id' => $item->id,
                        'nama' => $item->nama,
                        'harga' => $item->harga,
                        'deskripsi' => $item->deskripsi,
                        'foto' => $item->fotoUrl(),
                        'varian' => $item->varian->map(fn ($varian): array => [
                            'id' => $varian->id,
                            'nama' => $varian->nama,
                            'tambahan' => $varian->tambahan_harga,
                        ])->values()->all(),
                    ];
                }
            }
        @endphp

        <div class="space-y-4 pb-32">
            <div class="rounded-xl bg-stone-100 px-4 py-3 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <div class="text-xs text-stone-500">Meja Anda</div>
                    <div class="text-base font-semibold text-stone-900">Meja {{ $meja->nomor }}</div>
                </div>
                <div class="flex items-center gap-2">
                    <span class="rounded-full bg-white px-3 py-1 text-xs font-medium text-stone-700 border border-stone-200">
                        Buka {{ $jamBuka }} WIB
                    </span>
                    <a id="tombol-pesanan-saya" href="#" class="hidden rounded-lg border border-stone-300 bg-white px-3 py-1.5 text-xs font-medium text-stone-700 hover:bg-stone-50">
                        Pesanan saya
                    </a>
                </div>
            </div>

            @if ($errors->any())
                <div class="rounded-lg border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs text-rose-800 space-y-1">
                    @foreach ($errors->all() as $err)
                        <div>{{ $err }}</div>
                    @endforeach
                </div>
            @endif

            <div class="sticky top-14 z-20 -mx-1 bg-stone-50/95 px-1 backdrop-blur">
                <div data-tab-kategori class="flex gap-1.5 overflow-x-auto py-2">
                    <button type="button" data-kategori-tab="semua" data-aktif-tab="true"
                            class="shrink-0 rounded-full bg-stone-900 px-3 py-1.5 text-xs font-medium text-white">
                        Semua
                    </button>
                    @foreach ($kategoriList as $kategori)
                        @if ($kategori->menuItems->isNotEmpty())
                            <button type="button" data-kategori-tab="{{ $kategori->id }}"
                                    class="shrink-0 rounded-full border border-stone-300 bg-white px-3 py-1.5 text-xs font-medium text-stone-700">
                                {{ $kategori->nama }}
                            </button>
                        @endif
                    @endforeach
                </div>

                <input type="search" data-cari-menu placeholder="Cari nama menu..."
                       class="mb-2 w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm focus:border-stone-900 focus:outline-none">
            </div>

            <div id="daftar-menu" class="grid grid-cols-1 gap-3">
                @foreach ($kategoriList as $kategori)
                    @if ($kategori->menuItems->isEmpty())
                        @continue
                    @endif

                    @foreach ($kategori->menuItems as $item)
                        <article data-menu-card data-kategori="{{ $kategori->id }}"
                                 data-nama="{{ mb_strtolower($item->nama) }}"
                                 data-deskripsi="{{ mb_strtolower($item->deskripsi ?? '') }}"
                                 class="overflow-hidden rounded-xl border border-stone-200 {{ $item->sold_out ? 'bg-stone-50' : 'bg-white' }}">
                            <div class="aspect-video w-full bg-stone-100">
                                @if ($item->foto_path && $item->fotoUrl())
                                    <img src="{{ $item->fotoUrl() }}" alt="{{ $item->nama }}"
                                         class="h-full w-full object-cover" loading="lazy">
                                @else
                                    <div class="flex h-full w-full items-center justify-center text-xs text-stone-400">
                                        Foto belum tersedia
                                    </div>
                                @endif
                            </div>

                            <div class="space-y-1.5 p-3.5">
                                <div class="flex items-start justify-between gap-2">
                                    <h3 class="font-medium text-stone-900">{{ $item->nama }}</h3>
                                    <span class="shrink-0 text-sm font-semibold text-stone-900">
                                        Rp {{ number_format($item->harga, 0, ',', '.') }}
                                    </span>
                                </div>

                                @if ($item->deskripsi)
                                    <p class="line-clamp-2 text-xs text-stone-500">{{ $item->deskripsi }}</p>
                                @endif

                                <div class="flex items-center justify-between gap-2 pt-1">
                                    @if ($item->sold_out)
                                        <span class="rounded-full bg-rose-100 px-2.5 py-1 text-xs font-semibold text-rose-700">
                                            Habis
                                        </span>
                                        <button type="button" disabled
                                                class="rounded-lg bg-stone-300 px-3.5 py-1.5 text-xs font-medium text-stone-600 cursor-not-allowed">
                                            Habis
                                        </button>
                                    @else
                                        <button type="button" data-buka-modal data-menu-id="{{ $item->id }}"
                                                class="rounded-lg bg-stone-900 px-3.5 py-1.5 text-xs font-medium text-white hover:bg-stone-800">
                                            + Tambah
                                        </button>
                                    @endif
                                </div>
                            </div>
                        </article>
                    @endforeach
                @endforeach
            </div>

            <p id="menu-kosong" class="hidden py-10 text-center text-sm text-stone-500">
                Menu tidak ditemukan.
            </p>

            <div id="keranjang-melayang" class="fixed bottom-3 left-1/2 z-30 hidden w-[calc(100%-1.5rem)] max-w-md -translate-x-1/2">
                <button type="button" data-buka-keranjang
                        class="flex w-full items-center justify-between gap-3 rounded-xl bg-stone-900 px-4 py-3 text-sm font-medium text-white shadow-lg">
                    <span>Keranjang <span data-jumlah-keranjang class="font-semibold">(0)</span></span>
                    <span data-total-keranjang>Rp 0</span>
                </button>
            </div>

            <form id="form-pesanan-qr" method="POST" action="{{ route('publik.pesanan.store') }}" class="space-y-3">
                @csrf
                <input type="hidden" name="kode_meja" value="{{ $meja->kode_qr }}">
                <input type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true"
                       class="hidden">

                <div id="modal-keranjang" class="fixed inset-0 z-50 hidden items-end justify-center bg-stone-900/50 p-4 sm:items-center" role="dialog" aria-modal="true">
                    <div class="max-h-[90vh] w-full max-w-md overflow-y-auto rounded-2xl bg-white p-4 shadow-xl">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h2 class="text-base font-semibold text-stone-900">Keranjang</h2>
                                <p class="text-xs text-stone-500">Meja {{ $meja->nomor }}</p>
                            </div>
                            <button type="button" data-tutup-keranjang class="rounded-md p-1 text-stone-500 hover:bg-stone-100">&times;</button>
                        </div>

                        <div id="keranjang-daftar" class="mt-3 space-y-2 text-sm">
                            <p id="keranjang-kosong" class="py-4 text-center text-xs text-stone-400">Belum ada item dipilih.</p>
                        </div>

                        <div class="mt-3 flex items-center justify-between border-t border-stone-200 pt-2.5 text-sm font-semibold text-stone-900">
                            <span>Total</span>
                            <span id="keranjang-total">Rp 0</span>
                        </div>

                        <label for="nama_pemesan" class="mt-3 block text-xs font-medium text-stone-700">Nama Pemesan</label>
                        <input id="nama_pemesan" name="nama_pemesan" type="text" required maxlength="100"
                               value="{{ old('nama_pemesan') }}" placeholder="Masukkan nama Anda"
                               class="mt-1 w-full rounded-lg border border-stone-300 px-3 py-2 text-sm focus:border-stone-900 focus:outline-none">

                        <div id="pesanan-gagal" class="mt-2 hidden rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-800"></div>

                        <div id="input-keranjang-tersembunyi"></div>

                        <button type="submit" id="tombol-kirim-pesanan"
                                class="mt-3 w-full rounded-lg bg-stone-900 px-4 py-2.5 text-sm font-medium text-white hover:bg-stone-800 disabled:bg-stone-300">
                            Kirim Pesanan
                        </button>
                    </div>
                </div>

                <div id="modal-varian" class="fixed inset-0 z-50 hidden items-end justify-center bg-stone-900/50 p-4 sm:items-center" role="dialog" aria-modal="true">
                    <div class="w-full max-w-md rounded-2xl bg-white p-4 shadow-xl">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h2 id="modal-varian-nama" class="text-base font-semibold text-stone-900"></h2>
                                <p id="modal-varian-harga" class="text-sm text-stone-600"></p>
                            </div>
                            <button type="button" data-tutup-varian class="rounded-md p-1 text-stone-500 hover:bg-stone-100">&times;</button>
                        </div>

                        <div id="modal-varian-pilih" class="mt-3 space-y-2"></div>

                        <label for="modal-catatan" class="mt-3 block text-xs font-medium text-stone-700">Catatan (opsional)</label>
                        <input id="modal-catatan" type="text" maxlength="255" placeholder="Mis. tidak pakai es"
                               class="mt-1 w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">

                        <div class="mt-4 flex gap-2">
                            <button type="button" data-batal-varian
                                    class="flex-1 rounded-lg border border-stone-300 px-4 py-2 text-sm font-medium text-stone-700 hover:bg-stone-100">
                                Batal
                            </button>
                            <button type="button" id="modal-tambah-varian"
                                    class="flex-1 rounded-lg bg-stone-900 px-4 py-2 text-sm font-medium text-white hover:bg-stone-800">
                                Tambah
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        @push('scripts')
        <script type="application/json" id="data-menu-json">{!! json_encode($daftarMenu, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
        <script>
            (() => {
                const dataMenu = JSON.parse(document.getElementById('data-menu-json').textContent);
                const daftarMenu = document.getElementById('daftar-menu');
                const menuKosong = document.getElementById('menu-kosong');
                const cari = document.querySelector('[data-cari-menu]');
                const tabSemua = document.querySelector('[data-kategori-tab="semua"]');
                const tabs = [...document.querySelectorAll('[data-kategori-tab]')];
                const keranjang = [];
                let kategoriAktif = 'semua';
                let menuVarian = null;
                let varianTerpilih = null;

                const formatRupiah = (angka) => 'Rp ' + Number(angka).toLocaleString('id-ID');

                const tombolPesananSaya = document.getElementById('tombol-pesanan-saya');
                if (tombolPesananSaya) {
                    const token = localStorage.getItem('mt_pesanan_token');
                    if (token) {
                        tombolPesananSaya.href = {{ json_encode(url('/pesanan')) }} + '/' + encodeURIComponent(token);
                        tombolPesananSaya.classList.remove('hidden');
                    }
                }

                function modal(id, buka) {
                    const el = document.getElementById(id);
                    if (!el) return;
                    if (buka) {
                        el.classList.remove('hidden');
                        el.classList.add('flex');
                    } else {
                        el.classList.add('hidden');
                        el.classList.remove('flex');
                    }
                }

                function bukaModal(id) {
                    modal(id, true);
                }

                function tutupSemua() {
                    modal('modal-keranjang', false);
                    modal('modal-varian', false);
                }

                function renderKeranjang() {
                    const daftar = document.getElementById('keranjang-daftar');
                    const hidden = document.getElementById('input-keranjang-tersembunyi');
                    const totalEl = document.getElementById('keranjang-total');
                    const melayang = document.getElementById('keranjang-melayang');
                    const jumlahEl = document.querySelector('[data-jumlah-keranjang]');
                    const totalMelayang = document.querySelector('[data-total-keranjang]');

                    hidden.innerHTML = '';
                    daftar.innerHTML = '';

                    if (keranjang.length === 0) {
                        daftar.innerHTML = '<p id="keranjang-kosong" class="py-4 text-center text-xs text-stone-400">Belum ada item dipilih.</p>';
                        totalEl.textContent = formatRupiah(0);
                        melayang.classList.add('hidden');
                        if (jumlahEl) jumlahEl.textContent = '(0)';
                        if (totalMelayang) totalMelayang.textContent = formatRupiah(0);
                        return;
                    }

                    let total = 0;
                    let jumlah = 0;

                    keranjang.forEach((item, idx) => {
                        const subtotal = item.harga * item.jumlah;
                        total += subtotal;
                        jumlah += item.jumlah;

                        const baris = document.createElement('div');
                        baris.className = 'flex items-start justify-between gap-2 rounded-lg border border-stone-200 bg-white px-3 py-2';
                        baris.innerHTML = `
                            <div class="min-w-0">
                                <div class="font-medium text-stone-900">${item.nama}${item.varianNama ? ' (' + item.varianNama + ')' : ''}</div>
                                <div class="text-xs text-stone-500">${item.jumlah} x ${formatRupiah(item.harga)}</div>
                                ${item.catatan ? `<div class="text-[11px] text-stone-400">Catatan: ${item.catatan}</div>` : ''}
                            </div>
                            <div class="flex shrink-0 items-center gap-1">
                                <button type="button" data-kurang="${idx}" class="h-6 w-6 rounded border border-stone-300 text-stone-700">-</button>
                                <span class="w-5 text-center font-medium text-stone-900">${item.jumlah}</span>
                                <button type="button" data-tambah="${idx}" class="h-6 w-6 rounded border border-stone-300 text-stone-700">+</button>
                            </div>
                        `;
                        daftar.appendChild(baris);

                        hidden.insertAdjacentHTML('beforeend', `
                            <input type="hidden" name="items[${idx}][menu_item_id]" value="${item.menuId}">
                            ${item.varianId ? `<input type="hidden" name="items[${idx}][varian_id]" value="${item.varianId}">` : ''}
                            <input type="hidden" name="items[${idx}][jumlah]" value="${item.jumlah}">
                            ${item.catatan ? `<input type="hidden" name="items[${idx}][catatan]" value="${item.catatan.replace(/&/g, '&amp;').replace(/"/g, '&quot;')}">` : ''}
                        `);
                    });

                    totalEl.textContent = formatRupiah(total);
                    if (jumlahEl) jumlahEl.textContent = `(${jumlah})`;
                    if (totalMelayang) totalMelayang.textContent = formatRupiah(total);
                    melayang.classList.remove('hidden');

                    daftar.querySelectorAll('[data-kurang]').forEach((btn) => {
                        btn.addEventListener('click', () => {
                            const i = Number(btn.getAttribute('data-kurang'));
                            if (keranjang[i].jumlah > 1) keranjang[i].jumlah -= 1;
                            else keranjang.splice(i, 1);
                            renderKeranjang();
                        });
                    });

                    daftar.querySelectorAll('[data-tambah]').forEach((btn) => {
                        btn.addEventListener('click', () => {
                            const i = Number(btn.getAttribute('data-tambah'));
                            keranjang[i].jumlah += 1;
                            renderKeranjang();
                        });
                    });
                }

                function tambahKeKeranjang(menu, varian, catatan) {
                    const harga = menu.harga + (varian ? Number(varian.tambahan) : 0);
                    const existing = keranjang.find(
                        (k) => k.menuId === menu.id && k.varianId === (varian ? varian.id : null) && k.catatan === catatan
                    );
                    if (existing) {
                        existing.jumlah += 1;
                    } else {
                        keranjang.push({
                            menuId: menu.id,
                            nama: menu.nama,
                            harga,
                            varianId: varian ? varian.id : null,
                            varianNama: varian ? varian.nama : null,
                            jumlah: 1,
                            catatan,
                        });
                    }
                    renderKeranjang();
                }

                function bukaModalVarian(menuId) {
                    const menu = dataMenu.find((m) => m.id === Number(menuId));
                    if (!menu) return;
                    menuVarian = menu;
                    varianTerpilih = menu.varian.length ? menu.varian[0] : null;

                    document.getElementById('modal-varian-nama').textContent = menu.nama;
                    document.getElementById('modal-varian-harga').textContent = formatRupiah(menu.harga);

                    const pilih = document.getElementById('modal-varian-pilih');
                    pilih.innerHTML = '';
                    if (menu.varian.length === 0) {
                        pilih.innerHTML = '<p class="text-xs text-stone-500">Menu ini tanpa varian.</p>';
                    } else {
                        menu.varian.forEach((varian) => {
                            const tombol = document.createElement('button');
                            tombol.type = 'button';
                            tombol.className = 'flex w-full items-center justify-between rounded-lg border px-3 py-2 text-left text-sm ' +
                                (varian.id === varianTerpilih.id
                                    ? 'border-stone-900 bg-stone-900 text-white'
                                    : 'border-stone-300 bg-white text-stone-800');
                            tombol.innerHTML = `<span>${varian.nama}</span><span class="text-xs">${formatRupiah(Number(varian.tambahan))}</span>`;
                            tombol.addEventListener('click', () => {
                                varianTerpilih = varian;
                                pilih.querySelectorAll('button').forEach((b) => {
                                    b.className = 'flex w-full items-center justify-between rounded-lg border px-3 py-2 text-left text-sm border-stone-300 bg-white text-stone-800';
                                });
                                tombol.className = 'flex w-full items-center justify-between rounded-lg border px-3 py-2 text-left text-sm border-stone-900 bg-stone-900 text-white';
                            });
                            pilih.appendChild(tombol);
                        });
                    }

                    document.getElementById('modal-catatan').value = '';
                    modal('modal-varian', true);
                }

                document.querySelectorAll('[data-buka-modal]').forEach((btn) => {
                    btn.addEventListener('click', () => bukaModalVarian(btn.getAttribute('data-menu-id')));
                });

                document.getElementById('modal-tambah-varian').addEventListener('click', () => {
                    if (!menuVarian) return;
                    const catatan = document.getElementById('modal-catatan').value.trim();
                    tambahKeKeranjang(menuVarian, varianTerpilih, catatan);
                    tutupSemua();
                });

                document.querySelectorAll('[data-tutup-varian], [data-batal-varian]').forEach((btn) => {
                    btn.addEventListener('click', () => modal('modal-varian', false));
                });

                document.querySelectorAll('[data-tutup-keranjang]').forEach((btn) => {
                    btn.addEventListener('click', () => modal('modal-keranjang', false));
                });

                document.querySelectorAll('[data-buka-keranjang]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        if (keranjang.length === 0) {
                            document.getElementById('pesanan-gagal').textContent = 'Keranjang masih kosong.';
                            document.getElementById('pesanan-gagal').classList.remove('hidden');
                            return;
                        }
                        modal('modal-keranjang', true);
                    });
                });

                function terapkanFilter() {
                    const query = (cari.value || '').trim().toLowerCase();
                    let tampil = 0;

                    tabs.forEach((tab) => {
                        const aktif = tab.dataset.kategoriTab === kategoriAktif;
                        tab.dataset.aktifTab = aktif ? 'true' : 'false';
                        tab.className = aktif
                            ? 'shrink-0 rounded-full bg-stone-900 px-3 py-1.5 text-xs font-medium text-white'
                            : 'shrink-0 rounded-full border border-stone-300 bg-white px-3 py-1.5 text-xs font-medium text-stone-700';
                    });

                    daftarMenu.querySelectorAll('[data-menu-card]').forEach((kartu) => {
                        const cocokKategori = kategoriAktif === 'semua' || kartu.dataset.kategori === kategoriAktif;
                        const cocokCari = kartu.dataset.nama.includes(query) || kartu.dataset.deskripsi.includes(query);
                        const terlihat = cocokKategori && cocokCari;
                        kartu.classList.toggle('hidden', !terlihat);
                        if (terlihat) tampil += 1;
                    });

                    menuKosong.classList.toggle('hidden', tampil > 0);
                }

                tabs.forEach((tab) => {
                    tab.addEventListener('click', () => {
                        kategoriAktif = tab.dataset.kategoriTab;
                        terapkanFilter();
                    });
                });

                cari.addEventListener('input', terapkanFilter);

                renderKeranjang();
                terapkanFilter();
            })();
        </script>
        @endpush
    @endif
@endsection
