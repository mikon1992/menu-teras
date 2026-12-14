

<?php $__env->startSection('title', config('app.name', 'Menu Teras')); ?>

<?php $__env->startSection('header-right'); ?>
    <span class="text-xs text-stone-500">Buka <?php echo e($jamBuka); ?> WIB</span>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <?php if(! $adaParamMeja): ?>
        <section class="py-10 text-center space-y-3">
            <h1 class="text-2xl font-semibold tracking-tight text-stone-900">Menu Teras</h1>
            <p class="text-sm text-stone-600">
                Silakan pindai QR Code pada meja Anda untuk mulai memesan.
            </p>
            <p class="text-xs text-stone-500">Jam operasional mulai pukul <?php echo e($jamBuka); ?> WIB</p>
        </section>
    <?php elseif($mejaTidakDikenal): ?>
        <section class="py-10 text-center space-y-3">
            <div class="inline-flex h-12 w-12 items-center justify-center rounded-full bg-rose-100 text-rose-700 font-semibold">
                !
            </div>
            <h1 class="text-lg font-semibold text-stone-900">Meja tidak dikenal</h1>
            <p class="text-sm text-stone-600">
                QR Code atau nomor meja yang Anda akses tidak terdaftar. Silakan hubungi pramusaji atau kasir.
            </p>
        </section>
    <?php else: ?>
        <?php
            $itemMap = [];
            foreach ($kategoriList as $kategori) {
                foreach ($kategori->menuItems as $item) {
                    $itemMap[$item->id] = [
                        'id' => $item->id,
                        'nama' => $item->nama,
                        'harga' => $item->harga,
                        'varian_list' => $item->varian
                            ->map(fn ($varian): array => [
                                'id' => $varian->id,
                                'nama' => $varian->nama,
                                'harga' => $varian->harga,
                            ])
                            ->values()
                            ->all(),
                    ];
                }
            }
        ?>

        <script>window.MENU_ITEMS = <?php echo json_encode($itemMap, 15, 512) ?>;</script>

        <div class="space-y-6 pb-32">
            <div class="rounded-xl bg-stone-100 px-4 py-3 flex items-center justify-between gap-3">
                <div>
                    <div class="text-xs text-stone-500">Meja Anda</div>
                    <div class="text-base font-semibold text-stone-900">Meja <?php echo e($meja->nomor); ?></div>
                </div>
                <span class="rounded-full bg-white px-3 py-1 text-xs font-medium text-stone-700 border border-stone-200">
                    Buka <?php echo e($jamBuka); ?> WIB
                </span>
            </div>

            <?php if($errors->any()): ?>
                <div class="rounded-lg border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs text-rose-800 space-y-1">
                    <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $err): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <div><?php echo e($err); ?></div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
            <?php endif; ?>

            <div class="sticky top-0 z-20 space-y-3 bg-stone-50/95 py-2 backdrop-blur">
                <input id="cari" type="search" placeholder="Cari nama atau deskripsi menu..."
                       class="w-full rounded-xl border border-stone-300 bg-white px-4 py-2.5 text-sm">

                <div id="tabs" class="flex gap-2 overflow-x-auto pb-1">
                    <button type="button" data-kategori="all"
                            class="tab-btn shrink-0 rounded-full bg-stone-900 px-3 py-1.5 text-xs font-medium text-white">
                        Semua
                    </button>
                    <?php $__currentLoopData = $kategoriList; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $kategori): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <?php if($kategori->menuItems->isNotEmpty()): ?>
                            <button type="button" data-kategori="<?php echo e($kategori->id); ?>"
                                    class="tab-btn shrink-0 rounded-full border border-stone-300 bg-white px-3 py-1.5 text-xs font-medium text-stone-700">
                                <?php echo e($kategori->nama); ?>

                            </button>
                        <?php endif; ?>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
            </div>

            <div id="daftar-menu" class="space-y-6">
                <?php $__currentLoopData = $kategoriList; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $kategori): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php if($kategori->menuItems->isEmpty()): ?>
                        <?php continue; ?>
                    <?php endif; ?>

                    <section class="space-y-3" data-kategori="<?php echo e($kategori->id); ?>">
                        <h2 class="text-sm font-semibold uppercase tracking-wide text-stone-500">
                            <?php echo e($kategori->nama); ?>

                        </h2>

                        <div class="space-y-3">
                            <?php $__currentLoopData = $kategori->menuItems; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <article class="rounded-xl border border-stone-200 bg-white p-3.5 space-y-2.5"
                                         data-cartu
                                         data-nama="<?php echo e(strtolower($item->nama)); ?>"
                                         data-deskripsi="<?php echo e(strtolower((string) $item->deskripsi)); ?>">
                                    <div class="flex gap-3">
                                        <?php if($item->fotoUrl()): ?>
                                            <img src="<?php echo e($item->fotoUrl()); ?>" alt="<?php echo e($item->nama); ?>"
                                                 loading="lazy" class="h-16 w-16 shrink-0 rounded-lg object-cover">
                                        <?php else: ?>
                                            <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-lg bg-stone-100 text-lg text-stone-400">
                                                M
                                            </div>
                                        <?php endif; ?>

                                        <div class="min-w-0 flex-1 space-y-1">
                                            <div class="flex items-start justify-between gap-2">
                                                <h3 class="font-medium text-stone-900"><?php echo e($item->nama); ?></h3>
                                                <span class="shrink-0 text-sm font-semibold text-stone-900">
                                                    Rp <?php echo e(number_format($item->harga, 0, ',', '.')); ?>

                                                </span>
                                            </div>

                                            <?php if($item->deskripsi): ?>
                                                <p class="line-clamp-2 text-xs text-stone-600"><?php echo e($item->deskripsi); ?></p>
                                            <?php endif; ?>

                                            <?php if($item->varian->isNotEmpty()): ?>
                                                <div class="flex flex-wrap gap-1">
                                                    <?php $__currentLoopData = $item->varian->take(3); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $varian): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                        <span class="rounded-full bg-stone-100 px-2 py-0.5 text-[11px] text-stone-600">
                                                            <?php echo e($varian->nama); ?>

                                                        </span>
                                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-[11px] text-stone-500">
                                            <?php if($item->sold_out): ?>
                                                Habis
                                            <?php else: ?>
                                                Stok tersedia
                                            <?php endif; ?>
                                        </span>

                                        <?php if($item->sold_out): ?>
                                            <button type="button" disabled
                                                    class="rounded-lg border border-stone-200 bg-stone-100 px-3 py-1.5 text-xs font-medium text-stone-400">
                                                Habis
                                            </button>
                                        <?php else: ?>
                                            <button type="button"
                                                    data-tambah="<?php echo e($item->id); ?>"
                                                    data-nama="<?php echo e($item->nama); ?>"
                                                    data-harga="<?php echo e($item->harga); ?>"
                                                    data-varian="<?php echo e($item->varian->isEmpty() ? '0' : '1'); ?>"
                                                    class="rounded-lg bg-stone-900 px-3 py-1.5 text-xs font-medium text-white hover:bg-stone-800">
                                                + Tambah
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </article>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </div>
                    </section>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>

            <div id="keranjang-float" class="fixed bottom-4 right-4 z-30 hidden">
                <button type="button" id="buka-keranjang"
                        class="flex items-center gap-2 rounded-full bg-stone-900 px-4 py-2.5 text-sm font-medium text-white shadow-lg">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 5h2l2.2 11.2A2 2 0 0 0 9.2 17h8.4a2 2 0 0 0 2-1.6L21 8H6"/>
                        <circle cx="9.5" cy="20" r="1"/><circle cx="18.5" cy="20" r="1"/>
                    </svg>
                    <span id="keranjang-jml">0</span>
                    <span id="keranjang-total">Rp 0</span>
                </button>
            </div>

            <div id="keranjang" class="fixed inset-0 z-40 hidden">
                <div class="absolute inset-0 bg-black/30" data-tutup-keranjang></div>
                <div class="absolute right-0 top-0 h-full w-full max-w-md bg-white shadow-xl flex flex-col">
                    <div class="flex items-center justify-between border-b border-stone-200 px-4 py-3">
                        <h2 class="font-semibold text-stone-900">Keranjang</h2>
                        <button type="button" data-tutup-keranjang class="text-stone-500 hover:text-stone-800">Selesai</button>
                    </div>
                    <div id="keranjang-daftar" class="flex-1 overflow-y-auto px-4 py-3 space-y-3"></div>
                    <div class="border-t border-stone-200 p-4 space-y-3">
                        <div class="flex items-center justify-between font-semibold text-stone-900">
                            <span>Total</span>
                            <span id="keranjang-total-drawer">Rp 0</span>
                        </div>
                        <button type="button" id="checkout" class="w-full rounded-lg bg-stone-900 px-4 py-2.5 text-sm font-medium text-white">
                            Pesan
                        </button>
                    </div>
                </div>
            </div>

            <div id="modal-varian" class="fixed inset-0 z-50 hidden">
                <div class="absolute inset-0 bg-black/40" data-tutup-varian></div>
                <div class="absolute left-1/2 top-1/2 w-[min(92vw,24rem)] -translate-x-1/2 -translate-y-1/2 rounded-xl bg-white p-4 shadow-xl">
                    <h2 id="modal-varian-nama" class="font-semibold text-stone-900">Pilih Varian</h2>
                    <div id="modal-varian-daftar" class="mt-3 space-y-2"></div>
                    <div class="mt-4 flex gap-2">
                        <button type="button" data-tutup-varian class="flex-1 rounded-lg border border-stone-300 px-3 py-2 text-sm">Batal</button>
                        <button type="button" id="varian-tambah" class="flex-1 rounded-lg bg-stone-900 px-3 py-2 text-sm font-medium text-white">Tambah</button>
                    </div>
                </div>
            </div>

            <div id="modal-pesan" class="fixed inset-0 z-40 hidden">
                <div class="absolute inset-0 bg-black/40" data-tutup-pesan></div>
                <div class="absolute left-1/2 top-1/2 w-[min(92vw,26rem)] -translate-x-1/2 -translate-y-1/2 rounded-xl bg-white p-4 shadow-xl">
                    <h2 class="font-semibold text-stone-900">Buat Pesanan</h2>
                    <form id="form-pesanan-qr" method="POST" action="<?php echo e(route('publik.pesanan.store')); ?>" class="mt-3 space-y-3">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="meja_id" value="<?php echo e($meja->id); ?>">
                        <div id="items-hidden"></div>
                        <div>
                            <label for="nama_pemesan" class="mb-1 block text-xs text-stone-600">Nama Pemesan</label>
                            <input id="nama_pemesan" name="nama_pemesan" type="text" required maxlength="120"
                                   class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
                        </div>
                        <div id="ringkasan-pesan" class="rounded-lg bg-stone-50 p-3 text-xs text-stone-700"></div>
                        <button type="submit" class="w-full rounded-lg bg-stone-900 px-4 py-2.5 text-sm font-medium text-white">
                            Kirim Pesanan
                        </button>
                    </form>
                    <button type="button" data-tutup-pesan class="mt-2 w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">Batal</button>
                </div>
            </div>

            <div class="fixed left-4 top-1/2 z-30 hidden -translate-y-1/2" id="pesanan-saya">
                <a id="link-pesanan-saya" href="#" class="block rounded-lg bg-white px-3 py-2 text-xs font-medium text-stone-800 shadow-md ring-1 ring-stone-200">
                    Pesanan saya
                </a>
            </div>
        </div>
    <?php endif; ?>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('scripts'); ?>
    <script>
        (function () {
            const KUNCI_KERANJANG = 'mt_keranjang';
            const KUNCI_TOKEN = 'mt_pesanan_token';
            let keranjang = JSON.parse(localStorage.getItem(KUNCI_KERANJANG) || '[]');
            let varianAktif = null;

            const uang = (n) => 'Rp ' + Number(n).toLocaleString('id-ID');

            function simpan() {
                localStorage.setItem(KUNCI_KERANJANG, JSON.stringify(keranjang));
                render();
            }

            function render() {
                const daftar = document.getElementById('keranjang-daftar');
                const float = document.getElementById('keranjang-float');
                const jml = document.getElementById('keranjang-jml');
                const total = document.getElementById('keranjang-total');
                const totalDrawer = document.getElementById('keranjang-total-drawer');

                if (!daftar) return;

                daftar.innerHTML = '';
                let jumlah = 0;
                let totalHarga = 0;

                keranjang.forEach((item, index) => {
                    jumlah += item.jumlah;
                    totalHarga += item.harga * item.jumlah;

                    const baris = document.createElement('div');
                    baris.className = 'flex items-start justify-between gap-2 rounded-lg border border-stone-200 p-2 text-xs';
                    baris.innerHTML = `
                        <div class="min-w-0">
                            <div class="font-medium text-stone-900">${item.nama}${item.varian_id ? ' (' + item.varian + ')' : ''}</div>
                            <div class="text-stone-500">${uang(item.harga)} × ${item.jumlah}</div>
                        </div>
                        <div class="flex items-center gap-1">
                            <button type="button" data-kurang="${index}" class="rounded border border-stone-300 px-1.5">−</button>
                            <span class="w-6 text-center">${item.jumlah}</span>
                            <button type="button" data-tambah="${index}" class="rounded border border-stone-300 px-1.5">+</button>
                            <button type="button" data-hapus="${index}" class="ml-1 text-rose-700">Hapus</button>
                        </div>`;
                    daftar.appendChild(baris);
                });

                if (keranjang.length === 0) {
                    daftar.innerHTML = '<p class="py-6 text-center text-xs text-stone-500">Keranjang masih kosong.</p>';
                }

                jml.textContent = jumlah;
                total.textContent = uang(totalHarga);
                totalDrawer.textContent = uang(totalHarga);
                float.classList.toggle('hidden', keranjang.length === 0);
            }

            function tambah(item) {
                const ditemukan = keranjang.findIndex((k) => k.id === item.id && k.varian_id === item.varian_id);
                if (ditemukan >= 0) {
                    keranjang[ditemukan].jumlah += 1;
                } else {
                    keranjang.push({ ...item });
                }
                simpan();
            }

            document.querySelectorAll('[data-tambah]').forEach((tombol) => {
                tombol.addEventListener('click', () => {
                    const id = Number(tombol.dataset.tambah);
                    const item = window.MENU_ITEMS?.[id];
                    if (!item) return;

                    if (tombol.dataset.varian === '1') {
                        const nama = document.getElementById('modal-varian-nama');
                        nama.textContent = item.nama;
                        nama.dataset.id = id;
                        const daftar = document.getElementById('modal-varian-daftar');
                        daftar.innerHTML = '';
                        item.varian_list.forEach((varian) => {
                            const label = document.createElement('label');
                            label.className = 'flex items-center gap-2 rounded-lg border border-stone-300 px-3 py-2 text-xs';
                            label.innerHTML = `<input type="radio" name="varian-pilih" value="${varian.id}" data-varian-nama="${varian.nama}" data-varian-harga="${varian.harga}"> ${varian.nama} <span class="ml-auto">${uang(varian.harga)}</span>`;
                            daftar.appendChild(label);
                        });
                        varianAktif = null;
                        document.getElementById('modal-varian').classList.remove('hidden');
                    } else {
                        tambah({ ...item, varian_id: 0, varian: '' });
                    }
                });
            });

            document.querySelectorAll('[data-tutup-varian]').forEach((el) => el.addEventListener('click', () => {
                document.getElementById('modal-varian').classList.add('hidden');
            }));

            document.getElementById('varian-tambah')?.addEventListener('click', () => {
                const pilih = document.querySelector('input[name="varian-pilih"]:checked');
                if (!pilih) return;
                const id = Number(pilih.value);
                const item = window.MENU_ITEMS?.[document.getElementById('modal-varian-nama').dataset.id];
                if (!item) return;
                tambah({
                    id: item.id,
                    nama: item.nama,
                    harga: item.harga,
                    varian_id: id,
                    varian: pilih.dataset.varianNama,
                    jumlah: 1,
                });
                document.getElementById('modal-varian').classList.add('hidden');
            });

            document.getElementById('keranjang-daftar')?.addEventListener('click', (event) => {
                const kurang = event.target.closest('[data-kurang]');
                const tambahIdx = event.target.closest('[data-tambah]');
                const hapus = event.target.closest('[data-hapus]');
                if (kurang) {
                    const index = Number(kurang.dataset.kurang);
                    keranjang[index].jumlah -= 1;
                    if (keranjang[index].jumlah <= 0) keranjang.splice(index, 1);
                    simpan();
                } else if (tambahIdx) {
                    keranjang[Number(tambahIdx.dataset.tambah)].jumlah += 1;
                    simpan();
                } else if (hapus) {
                    keranjang.splice(Number(hapus.dataset.hapus), 1);
                    simpan();
                }
            });

            document.getElementById('buka-keranjang')?.addEventListener('click', () => {
                document.getElementById('keranjang').classList.remove('hidden');
            });

            document.querySelectorAll('[data-tutup-keranjang]').forEach((el) => el.addEventListener('click', () => {
                document.getElementById('keranjang').classList.add('hidden');
            }));

            document.getElementById('checkout')?.addEventListener('click', () => {
                if (keranjang.length === 0) return;
                document.getElementById('keranjang').classList.add('hidden');
                document.getElementById('modal-pesan').classList.remove('hidden');

                const hidden = document.getElementById('items-hidden');
                hidden.innerHTML = '';
                keranjang.forEach((item, index) => {
                    hidden.insertAdjacentHTML('beforeend', `
                        <input type="hidden" name="items[${index}][menu_item_id]" value="${item.id}">
                        <input type="hidden" name="items[${index}][varian_id]" value="${item.varian_id || ''}">
                        <input type="hidden" name="items[${index}][jumlah]" value="${item.jumlah}">
                        <input type="hidden" name="items[${index}][catatan]" value="">
                    `);
                });

                document.getElementById('ringkasan-pesan').textContent = keranjang
                    .map((item) => `${item.nama} × ${item.jumlah}`)
                    .join(' · ');
            });

            document.getElementById('form-pesanan-' + 'qr')?.addEventListener('submit', (event) => {
                if (keranjang.length === 0) {
                    event.preventDefault();
                    alert('Keranjang masih kosong.');
                    return;
                }
                if (!document.getElementById('nama_pemesan').value.trim()) {
                    event.preventDefault();
                    alert('Nama pemesan wajib diisi.');
                }
            });

            document.getElementById('cari')?.addEventListener('input', (event) => {
                const kata = event.target.value.toLowerCase();
                document.querySelectorAll('[data-cartu]').forEach((kartu) => {
                    const cocok = kartu.dataset.nama.includes(kata) || kartu.dataset.deskripsi.includes(kata);
                    kartu.style.display = cocok ? '' : 'none';
                });
            });

            document.querySelectorAll('.tab-btn').forEach((tombol) => {
                tombol.addEventListener('click', () => {
                    document.querySelectorAll('.tab-btn').forEach((t) => {
                        t.classList.remove('bg-stone-900', 'text-white');
                        t.classList.add('bg-white', 'text-stone-700');
                    });
                    tombol.classList.remove('bg-white', 'text-stone-700');
                    tombol.classList.add('bg-stone-900', 'text-white');

                    const kategori = tombol.dataset.kategori;
                    document.querySelectorAll('[data-kategori]').forEach((bagian) => {
                        if (bagian.tagName === 'SECTION') {
                            bagian.style.display = (kategori === 'all' || bagian.dataset.kategori === kategori) ? '' : 'none';
                        }
                    });
                });
            });

            const token = localStorage.getItem(KUNCI_TOKEN);
            const pesanSaya = document.getElementById('pesanan-saya');
            const link = document.getElementById('link-pesanan-saya');
            if (token && pesanSaya && link) {
                link.href = `/pesanan/${encodeURIComponent(token)}`;
                pesanSaya.classList.remove('hidden');
            }

            render();
        })();
    </script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('layouts.publik', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/html/tugas3/menu-teras/resources/views/publik/menu.blade.php ENDPATH**/ ?>