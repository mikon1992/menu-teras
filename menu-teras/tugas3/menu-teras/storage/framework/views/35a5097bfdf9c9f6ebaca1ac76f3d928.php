<?php $__env->startSection('title', 'Laporan Owner — ' . config('app.name', 'Menu Teras')); ?>

<?php $__env->startSection('content'); ?>
    <div class="space-y-6">
        <div>
            <h1 class="text-xl font-semibold text-stone-900">Laporan Bisnis & Keuangan (UI-16)</h1>
            <p class="text-sm text-stone-600">Lima laporan langsung dari tabel transaksi (WIB).</p>
        </div>

        <div class="border-b border-stone-200 flex flex-wrap gap-3 text-sm font-medium">
            <?php
                $tabs = [
                    'laba_rugi' => 'RPT-01 Laba-Rugi',
                    'arus_kas' => 'RPT-02 Arus Kas',
                    'analitik' => 'RPT-03 Analitik Penjualan',
                    'selisih_kas' => 'RPT-04 Selisih Tutup Kas',
                    'stok_hpp' => 'RPT-05 Stok & HPP Bahan',
                ];
            ?>
            <?php $__currentLoopData = $tabs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $kode => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <a href="<?php echo e(route('laporan.index', ['tab' => $kode, 'tanggal_mulai' => $mulai, 'tanggal_selesai' => $selesai])); ?>"
                   class="border-b-2 pb-2.5 <?php echo e($tab === $kode ? 'border-stone-900 text-stone-900' : 'border-transparent text-stone-500 hover:text-stone-900'); ?>">
                    <?php echo e($label); ?>

                </a>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>

        <?php if($tab === 'laba_rugi'): ?>
            <section class="space-y-5">
                <form method="GET" action="<?php echo e(route('laporan.index')); ?>" class="flex flex-wrap items-end gap-3 rounded-xl border border-stone-200 bg-white p-4">
                    <input type="hidden" name="tab" value="laba_rugi">
                    <div>
                        <label class="block text-xs text-stone-600 mb-1">Dari Tanggal</label>
                        <input type="date" name="tanggal_mulai" value="<?php echo e($mulai); ?>" class="rounded-lg border border-stone-300 px-3 py-1.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs text-stone-600 mb-1">Sampai Tanggal</label>
                        <input type="date" name="tanggal_selesai" value="<?php echo e($selesai); ?>" class="rounded-lg border border-stone-300 px-3 py-1.5 text-sm">
                    </div>
                    <button type="submit" class="rounded-lg bg-stone-900 px-4 py-1.5 text-sm font-medium text-white">Tampilkan</button>
                    <a href="<?php echo e(route('laporan.laba-rugi.pdf', ['tanggal_mulai' => $mulai, 'tanggal_selesai' => $selesai])); ?>"
                       class="rounded-lg border border-stone-300 px-3 py-1.5 text-sm text-stone-700 hover:bg-stone-100">Ekspor PDF</a>
                    <a href="<?php echo e(route('laporan.laba-rugi.excel', ['tanggal_mulai' => $mulai, 'tanggal_selesai' => $selesai])); ?>"
                       class="rounded-lg border border-stone-300 px-3 py-1.5 text-sm text-stone-700 hover:bg-stone-100">Ekspor Excel</a>
                </form>

                <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
                    <div class="rounded-xl border border-stone-200 bg-white p-4">
                        <div class="text-xs text-stone-500">Pendapatan</div>
                        <div class="mt-1 text-lg font-semibold">Rp <?php echo e(number_format($labaRugi['periode_ini']['pendapatan'], 0, ',', '.')); ?></div>
                        <div class="text-xs text-stone-400">Sebelumnya: Rp <?php echo e(number_format($labaRugi['periode_sebelum']['pendapatan'], 0, ',', '.')); ?></div>
                    </div>
                    <div class="rounded-xl border border-stone-200 bg-white p-4">
                        <div class="text-xs text-stone-500">HPP</div>
                        <div class="mt-1 text-lg font-semibold">Rp <?php echo e(number_format($labaRugi['periode_ini']['hpp'], 0, ',', '.')); ?></div>
                        <div class="text-xs text-stone-400">Sebelumnya: Rp <?php echo e(number_format($labaRugi['periode_sebelum']['hpp'], 0, ',', '.')); ?></div>
                    </div>
                    <div class="rounded-xl border border-stone-200 bg-white p-4">
                        <div class="text-xs text-stone-500">Pengeluaran</div>
                        <div class="mt-1 text-lg font-semibold">Rp <?php echo e(number_format($labaRugi['periode_ini']['pengeluaran'], 0, ',', '.')); ?></div>
                        <div class="text-xs text-stone-400">Sebelumnya: Rp <?php echo e(number_format($labaRugi['periode_sebelum']['pengeluaran'], 0, ',', '.')); ?></div>
                    </div>
                    <div class="rounded-xl border border-stone-200 bg-white p-4">
                        <div class="text-xs text-stone-500">Laba Bersih (<?php echo e($labaRugi['jumlah_hari']); ?> hari)</div>
                        <div class="mt-1 text-lg font-semibold <?php echo e($labaRugi['periode_ini']['laba_bersih'] < 0 ? 'text-rose-700' : 'text-emerald-700'); ?>">
                            Rp <?php echo e(number_format($labaRugi['periode_ini']['laba_bersih'], 0, ',', '.')); ?>

                        </div>
                        <div class="text-xs text-stone-500">
                            Selisih vs <?php echo e($labaRugi['sebelum_mulai']); ?>..<?php echo e($labaRugi['sebelum_selesai']); ?>:
                            Rp <?php echo e(number_format($labaRugi['selisih_laba'], 0, ',', '.')); ?>

                        </div>
                    </div>
                </div>

                <div class="rounded-xl border border-stone-200 bg-white p-5">
                    <canvas id="chart-laba-rugi" height="90"></canvas>
                </div>

                <div class="overflow-x-auto rounded-xl border border-stone-200 bg-white">
                    <table class="min-w-full divide-y divide-stone-200 text-sm">
                        <thead class="bg-stone-50 text-left text-xs uppercase text-stone-500">
                            <tr>
                                <th class="px-3 py-2.5">Tanggal</th>
                                <th class="px-3 py-2.5 text-right">Pendapatan</th>
                                <th class="px-3 py-2.5 text-right">HPP</th>
                                <th class="px-3 py-2.5 text-right">Pengeluaran</th>
                                <th class="px-3 py-2.5 text-right">Laba Bersih</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-200">
                            <?php $__currentLoopData = $labaRugi['harian']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $baris): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <tr>
                                    <td class="px-3 py-2 font-mono text-xs"><?php echo e($baris['tanggal']); ?></td>
                                    <td class="px-3 py-2 text-right">Rp <?php echo e(number_format($baris['pendapatan'], 0, ',', '.')); ?></td>
                                    <td class="px-3 py-2 text-right">Rp <?php echo e(number_format($baris['hpp'], 0, ',', '.')); ?></td>
                                    <td class="px-3 py-2 text-right">Rp <?php echo e(number_format($baris['pengeluaran'], 0, ',', '.')); ?></td>
                                    <td class="px-3 py-2 text-right font-semibold">Rp <?php echo e(number_format($baris['laba_bersih'], 0, ',', '.')); ?></td>
                                </tr>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php elseif($tab === 'arus_kas'): ?>
            <section class="space-y-5">
                <form method="GET" action="<?php echo e(route('laporan.index')); ?>" class="flex flex-wrap items-end gap-3 rounded-xl border border-stone-200 bg-white p-4">
                    <input type="hidden" name="tab" value="arus_kas">
                    <div>
                        <label class="block text-xs text-stone-600 mb-1">Dari Tanggal</label>
                        <input type="date" name="tanggal_mulai" value="<?php echo e($mulai); ?>" class="rounded-lg border border-stone-300 px-3 py-1.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs text-stone-600 mb-1">Sampai Tanggal</label>
                        <input type="date" name="tanggal_selesai" value="<?php echo e($selesai); ?>" class="rounded-lg border border-stone-300 px-3 py-1.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs text-stone-600 mb-1">Sumber Dana</label>
                        <select name="sumber_dana" class="rounded-lg border border-stone-300 bg-white px-3 py-1.5 text-sm">
                            <option value="">Semua</option>
                            <option value="laci_kasir" <?php if($arusKas['sumber_dana'] === 'laci_kasir'): echo 'selected'; endif; ?>>Laci Kasir</option>
                            <option value="rekening_bank" <?php if($arusKas['sumber_dana'] === 'rekening_bank'): echo 'selected'; endif; ?>>Rekening Bank</option>
                        </select>
                    </div>
                    <button type="submit" class="rounded-lg bg-stone-900 px-4 py-1.5 text-sm font-medium text-white">Tampilkan</button>
                    <a href="<?php echo e(route('laporan.arus-kas.pdf', request()->query())); ?>" class="rounded-lg border border-stone-300 px-3 py-1.5 text-sm">Ekspor PDF</a>
                    <a href="<?php echo e(route('laporan.arus-kas.excel', request()->query())); ?>" class="rounded-lg border border-stone-300 px-3 py-1.5 text-sm">Ekspor Excel</a>
                </form>

                <div class="overflow-x-auto rounded-xl border border-stone-200 bg-white">
                    <table class="min-w-full divide-y divide-stone-200 text-xs">
                        <thead class="bg-stone-50 text-left uppercase text-stone-500">
                            <tr>
                                <th class="px-3 py-2.5">Tanggal</th>
                                <th class="px-3 py-2.5 text-right">Laci Awal</th>
                                <th class="px-3 py-2.5 text-right">Laci Masuk</th>
                                <th class="px-3 py-2.5 text-right">Laci Keluar</th>
                                <th class="px-3 py-2.5 text-right">Laci Akhir</th>
                                <th class="px-3 py-2.5 text-right">Bank Awal</th>
                                <th class="px-3 py-2.5 text-right">Bank Masuk</th>
                                <th class="px-3 py-2.5 text-right">Bank Keluar</th>
                                <th class="px-3 py-2.5 text-right">Bank Akhir</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-200">
                            <?php $__currentLoopData = $arusKas['baris']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $b): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <tr>
                                    <td class="px-3 py-2 font-mono"><?php echo e($b['tanggal']); ?></td>
                                    <td class="px-3 py-2 text-right">Rp <?php echo e(number_format($b['laci_awal'], 0, ',', '.')); ?></td>
                                    <td class="px-3 py-2 text-right text-emerald-700">Rp <?php echo e(number_format($b['laci_masuk'], 0, ',', '.')); ?></td>
                                    <td class="px-3 py-2 text-right text-rose-700">Rp <?php echo e(number_format($b['laci_keluar'], 0, ',', '.')); ?></td>
                                    <td class="px-3 py-2 text-right font-semibold">Rp <?php echo e(number_format($b['laci_akhir'], 0, ',', '.')); ?></td>
                                    <td class="px-3 py-2 text-right">Rp <?php echo e(number_format($b['bank_awal'], 0, ',', '.')); ?></td>
                                    <td class="px-3 py-2 text-right text-emerald-700">Rp <?php echo e(number_format($b['bank_masuk'], 0, ',', '.')); ?></td>
                                    <td class="px-3 py-2 text-right text-rose-700">Rp <?php echo e(number_format($b['bank_keluar'], 0, ',', '.')); ?></td>
                                    <td class="px-3 py-2 text-right font-semibold">Rp <?php echo e(number_format($b['bank_akhir'], 0, ',', '.')); ?></td>
                                </tr>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php elseif($tab === 'analitik'): ?>
            <section class="space-y-5">
                <form method="GET" action="<?php echo e(route('laporan.index')); ?>" class="flex flex-wrap items-end gap-3 rounded-xl border border-stone-200 bg-white p-4">
                    <input type="hidden" name="tab" value="analitik">
                    <div>
                        <label class="block text-xs text-stone-600 mb-1">Dari Tanggal</label>
                        <input type="date" name="tanggal_mulai" value="<?php echo e($mulai); ?>" class="rounded-lg border border-stone-300 px-3 py-1.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs text-stone-600 mb-1">Sampai Tanggal</label>
                        <input type="date" name="tanggal_selesai" value="<?php echo e($selesai); ?>" class="rounded-lg border border-stone-300 px-3 py-1.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs text-stone-600 mb-1">Kategori</label>
                        <select name="kategori_id" class="rounded-lg border border-stone-300 bg-white px-3 py-1.5 text-sm">
                            <option value="">Semua Kategori</option>
                            <?php $__currentLoopData = $kategoriList; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $kat): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($kat->id); ?>" <?php if($analitik['kategori_id'] === $kat->id): echo 'selected'; endif; ?>><?php echo e($kat->nama); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>
                    <button type="submit" class="rounded-lg bg-stone-900 px-4 py-1.5 text-sm font-medium text-white">Tampilkan</button>
                    <a href="<?php echo e(route('laporan.analitik.pdf', request()->query())); ?>" class="rounded-lg border border-stone-300 px-3 py-1.5 text-sm">Ekspor PDF</a>
                    <a href="<?php echo e(route('laporan.analitik.excel', request()->query())); ?>" class="rounded-lg border border-stone-300 px-3 py-1.5 text-sm">Ekspor Excel</a>
                </form>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="rounded-xl border border-stone-200 bg-white p-4">
                        <div class="text-xs text-stone-500">Metode Bayar Tunai</div>
                        <div class="mt-1 text-lg font-semibold"><?php echo e($analitik['metode_bayar']['tunai_persen']); ?>% (<?php echo e($analitik['metode_bayar']['tunai_jumlah']); ?> pesanan)</div>
                    </div>
                    <div class="rounded-xl border border-stone-200 bg-white p-4">
                        <div class="text-xs text-stone-500">Metode Bayar Transfer</div>
                        <div class="mt-1 text-lg font-semibold"><?php echo e($analitik['metode_bayar']['transfer_persen']); ?>% (<?php echo e($analitik['metode_bayar']['transfer_jumlah']); ?> pesanan)</div>
                    </div>
                </div>

                <div class="rounded-xl border border-stone-200 bg-white p-5">
                    <h2 class="text-sm font-semibold text-stone-900 mb-3">Grafik Jam Ramai (WIB)</h2>
                    <canvas id="chart-jam-ramai" height="90"></canvas>
                </div>

                <div class="overflow-x-auto rounded-xl border border-stone-200 bg-white">
                    <table class="min-w-full divide-y divide-stone-200 text-sm">
                        <thead class="bg-stone-50 text-left text-xs uppercase text-stone-500">
                            <tr>
                                <th class="px-3 py-2.5">Menu Terlaris</th>
                                <th class="px-3 py-2.5 text-right">Jumlah Terjual</th>
                                <th class="px-3 py-2.5 text-right">Omzet</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-200">
                            <?php $__currentLoopData = $analitik['menu_terlaris']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $m): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <tr>
                                    <td class="px-3 py-2 font-medium"><?php echo e($m['nama_item']); ?></td>
                                    <td class="px-3 py-2 text-right"><?php echo e($m['jumlah']); ?></td>
                                    <td class="px-3 py-2 text-right">Rp <?php echo e(number_format($m['omzet'], 0, ',', '.')); ?></td>
                                </tr>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php elseif($tab === 'selisih_kas'): ?>
            <section class="space-y-5">
                <form method="GET" action="<?php echo e(route('laporan.index')); ?>" class="flex flex-wrap items-end gap-3 rounded-xl border border-stone-200 bg-white p-4">
                    <input type="hidden" name="tab" value="selisih_kas">
                    <div>
                        <label class="block text-xs text-stone-600 mb-1">Dari Tanggal</label>
                        <input type="date" name="tanggal_mulai" value="<?php echo e($mulai); ?>" class="rounded-lg border border-stone-300 px-3 py-1.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs text-stone-600 mb-1">Sampai Tanggal</label>
                        <input type="date" name="tanggal_selesai" value="<?php echo e($selesai); ?>" class="rounded-lg border border-stone-300 px-3 py-1.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs text-stone-600 mb-1">Kasir</label>
                        <select name="kasir_id" class="rounded-lg border border-stone-300 bg-white px-3 py-1.5 text-sm">
                            <option value="">Semua Kasir</option>
                            <?php $__currentLoopData = $selisihKas['daftar_kasir']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($k->id); ?>" <?php if($selisihKas['kasir_id'] === $k->id): echo 'selected'; endif; ?>><?php echo e($k->nama); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>
                    <button type="submit" class="rounded-lg bg-stone-900 px-4 py-1.5 text-sm font-medium text-white">Tampilkan</button>
                    <a href="<?php echo e(route('laporan.selisih-kas.excel', request()->query())); ?>" class="rounded-lg border border-stone-300 px-3 py-1.5 text-sm">Ekspor Excel</a>
                </form>

                <div class="overflow-x-auto rounded-xl border border-stone-200 bg-white">
                    <table class="min-w-full divide-y divide-stone-200 text-sm">
                        <thead class="bg-stone-50 text-left text-xs uppercase text-stone-500">
                            <tr>
                                <th class="px-3 py-2.5">Kasir</th>
                                <th class="px-3 py-2.5">Buka - Tutup</th>
                                <th class="px-3 py-2.5 text-right">Modal Awal</th>
                                <th class="px-3 py-2.5 text-right">Saldo Seharusnya</th>
                                <th class="px-3 py-2.5 text-right">Uang Fisik</th>
                                <th class="px-3 py-2.5 text-right">Selisih</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-200">
                            <?php $__currentLoopData = $selisihKas['baris']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $b): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <tr>
                                    <td class="px-3 py-2 font-medium"><?php echo e($b['kasir']); ?></td>
                                    <td class="px-3 py-2 font-mono text-xs"><?php echo e($b['waktu_buka']); ?> - <?php echo e($b['waktu_tutup']); ?></td>
                                    <td class="px-3 py-2 text-right">Rp <?php echo e(number_format($b['modal_awal'], 0, ',', '.')); ?></td>
                                    <td class="px-3 py-2 text-right">Rp <?php echo e(number_format($b['saldo_seharusnya'], 0, ',', '.')); ?></td>
                                    <td class="px-3 py-2 text-right">Rp <?php echo e(number_format($b['uang_fisik'], 0, ',', '.')); ?></td>
                                    <td class="px-3 py-2 text-right font-semibold <?php echo e($b['status_selisih'] === 'minus' ? 'text-rose-700' : ($b['status_selisih'] === 'plus' ? 'text-emerald-700' : 'text-stone-900')); ?>">
                                        <?php echo e($b['status_selisih'] === 'plus' ? '+' : ''); ?>Rp <?php echo e(number_format($b['selisih'], 0, ',', '.')); ?>

                                    </td>
                                </tr>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php else: ?>
            <section class="space-y-5">
                <form method="GET" action="<?php echo e(route('laporan.index')); ?>" class="flex flex-wrap items-end gap-3 rounded-xl border border-stone-200 bg-white p-4">
                    <input type="hidden" name="tab" value="stok_hpp">
                    <div>
                        <label class="block text-xs text-stone-600 mb-1">Kategori Menu</label>
                        <select name="kategori_id" class="rounded-lg border border-stone-300 bg-white px-3 py-1.5 text-sm">
                            <option value="">Semua Kategori</option>
                            <?php $__currentLoopData = $kategoriList; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $kat): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($kat->id); ?>" <?php if($stokHpp['kategori_id'] === $kat->id): echo 'selected'; endif; ?>><?php echo e($kat->nama); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>
                    <label class="inline-flex items-center gap-2 text-sm text-stone-700 pb-1.5">
                        <input type="checkbox" name="hanya_menipis" value="1" <?php if($stokHpp['hanya_menipis']): echo 'checked'; endif; ?>>
                        <span>Hanya Stok Menipis</span>
                    </label>
                    <button type="submit" class="rounded-lg bg-stone-900 px-4 py-1.5 text-sm font-medium text-white">Tampilkan</button>
                    <a href="<?php echo e(route('laporan.stok-hpp.excel', request()->query())); ?>" class="rounded-lg border border-stone-300 px-3 py-1.5 text-sm">Ekspor Excel</a>
                </form>

                <div class="overflow-x-auto rounded-xl border border-stone-200 bg-white">
                    <table class="min-w-full divide-y divide-stone-200 text-sm">
                        <thead class="bg-stone-50 text-left text-xs uppercase text-stone-500">
                            <tr>
                                <th class="px-3 py-2.5">Bahan</th>
                                <th class="px-3 py-2.5 text-right">Stok</th>
                                <th class="px-3 py-2.5 text-right">Minimum</th>
                                <th class="px-3 py-2.5">Status</th>
                                <th class="px-3 py-2.5 text-right">Harga Satuan</th>
                                <th class="px-3 py-2.5 text-right">Nilai Stok</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-200">
                            <?php $__currentLoopData = $stokHpp['baris']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $b): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <tr>
                                    <td class="px-3 py-2 font-medium"><?php echo e($b['nama']); ?> (<?php echo e($b['satuan']); ?>)</td>
                                    <td class="px-3 py-2 text-right font-mono"><?php echo e($b['stok']); ?></td>
                                    <td class="px-3 py-2 text-right font-mono"><?php echo e($b['stok_minimum']); ?></td>
                                    <td class="px-3 py-2">
                                        <span class="rounded-full px-2 py-0.5 text-xs font-medium <?php echo e($b['menipis'] ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800'); ?>">
                                            <?php echo e($b['status']); ?>

                                        </span>
                                    </td>
                                    <td class="px-3 py-2 text-right">Rp <?php echo e(number_format($b['harga_satuan'], 0, ',', '.')); ?></td>
                                    <td class="px-3 py-2 text-right">Rp <?php echo e(number_format($b['nilai_stok'], 0, ',', '.')); ?></td>
                                </tr>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php endif; ?>
    </div>

    <?php $__env->startPush('scripts'); ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4/dist/chart.umd.min.js"></script>
    <script>
        (() => {
            if (typeof Chart === 'undefined') return;

            const canvasLaba = document.getElementById('chart-laba-rugi');
            if (canvasLaba) {
                const harian = <?php echo json_encode($labaRugi['harian'], 15, 512) ?>;
                new Chart(canvasLaba, {
                    type: 'bar',
                    data: {
                        labels: harian.map((h) => h.tanggal),
                        datasets: [
                            { label: 'Pendapatan', data: harian.map((h) => h.pendapatan), backgroundColor: '#1c1917' },
                            { label: 'HPP', data: harian.map((h) => h.hpp), backgroundColor: '#d97706' },
                            { label: 'Pengeluaran', data: harian.map((h) => h.pengeluaran), backgroundColor: '#e11d48' },
                            { label: 'Laba Bersih', data: harian.map((h) => h.laba_bersih), backgroundColor: '#059669' },
                        ],
                    },
                });
            }

            const canvasJam = document.getElementById('chart-jam-ramai');
            if (canvasJam) {
                const jamRamai = <?php echo json_encode($analitik['jam_ramai'], 15, 512) ?>;
                new Chart(canvasJam, {
                    type: 'bar',
                    data: {
                        labels: jamRamai.map((j) => j.jam),
                        datasets: [
                            { label: 'Jumlah Pesanan (WIB)', data: jamRamai.map((j) => j.jumlah_pesanan), backgroundColor: '#0284c7' },
                        ],
                    },
                });
            }
        })();
    </script>
    <?php $__env->stopPush(); ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/html/tugas3/menu-teras/resources/views/laporan/index.blade.php ENDPATH**/ ?>