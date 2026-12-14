<?php $__env->startSection('title', 'Pencatatan Keuangan — ' . config('app.name', 'Menu Teras')); ?>

<?php $__env->startSection('content'); ?>
    <div class="space-y-8">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-xl font-semibold text-stone-900">Pencatatan Keuangan</h1>
                <p class="text-sm text-stone-600">Catat pengeluaran operasional, HPP, setoran modal, dan prive berdasarkan sumber dana.</p>
            </div>

            <div class="rounded-xl border border-stone-200 bg-white px-4 py-2.5 text-sm">
                <span class="text-stone-500">Saldo Laci Kasir Terbuka:</span>
                <?php if($saldoLaci !== null): ?>
                    <span class="ml-1 font-semibold text-stone-900">Rp <?php echo e(number_format($saldoLaci, 0, ',', '.')); ?></span>
                <?php else: ?>
                    <span class="ml-1 text-stone-500">Belum ada sesi kas terbuka</span>
                <?php endif; ?>
            </div>
        </div>

        <?php if($errors->any()): ?>
            <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 space-y-1">
                <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $err): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <div><?php echo e($err); ?></div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
            <div class="rounded-xl border border-stone-200 bg-white p-4">
                <div class="text-xs text-stone-500">Setoran Modal (Aktif)</div>
                <div class="mt-1 text-lg font-semibold text-emerald-700">Rp <?php echo e(number_format($ringkasan['modal'], 0, ',', '.')); ?></div>
            </div>
            <div class="rounded-xl border border-stone-200 bg-white p-4">
                <div class="text-xs text-stone-500">Pengeluaran (Aktif)</div>
                <div class="mt-1 text-lg font-semibold text-rose-700">Rp <?php echo e(number_format($ringkasan['pengeluaran'], 0, ',', '.')); ?></div>
            </div>
            <div class="rounded-xl border border-stone-200 bg-white p-4">
                <div class="text-xs text-stone-500">HPP (Aktif)</div>
                <div class="mt-1 text-lg font-semibold text-amber-700">Rp <?php echo e(number_format($ringkasan['hpp'], 0, ',', '.')); ?></div>
            </div>
            <div class="rounded-xl border border-stone-200 bg-white p-4">
                <div class="text-xs text-stone-500">Prive (Aktif)</div>
                <div class="mt-1 text-lg font-semibold text-stone-900">Rp <?php echo e(number_format($ringkasan['prive'], 0, ',', '.')); ?></div>
            </div>
        </div>

        <section class="rounded-xl border border-stone-200 bg-white p-5 space-y-4">
            <h2 class="text-base font-semibold text-stone-900">Catat Transaksi Baru</h2>

            <form method="POST" action="<?php echo e(route('keuangan.store')); ?>" class="grid grid-cols-1 sm:grid-cols-5 gap-3 items-end">
                <?php echo csrf_field(); ?>
                <div>
                    <label for="jenis" class="block text-xs text-stone-600 mb-1">Jenis</label>
                    <select id="jenis" name="jenis" required class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm">
                        <?php $__currentLoopData = $jenisList; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $jenis): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($jenis->value); ?>" <?php if(old('jenis') === $jenis->value): echo 'selected'; endif; ?>>
                                <?php echo e(strtoupper($jenis->value)); ?>

                            </option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>

                <div>
                    <label for="sumber_dana" class="block text-xs text-stone-600 mb-1">Sumber Dana</label>
                    <select id="sumber_dana" name="sumber_dana" required class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm">
                        <?php $__currentLoopData = $sumberDanaList; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $sumber): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($sumber->value); ?>" <?php if(old('sumber_dana') === $sumber->value): echo 'selected'; endif; ?>>
                                <?php echo e($sumber === \App\Enums\SumberDana::LaciKasir ? 'Laci Kasir' : 'Rekening Bank'); ?>

                            </option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>

                <div>
                    <label for="jumlah" class="block text-xs text-stone-600 mb-1">Jumlah (Rp)</label>
                    <input id="jumlah" name="jumlah" type="number" min="1" value="<?php echo e(old('jumlah')); ?>" required
                           class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
                </div>

                <div>
                    <label for="keterangan" class="block text-xs text-stone-600 mb-1">Keterangan</label>
                    <input id="keterangan" name="keterangan" type="text" value="<?php echo e(old('keterangan')); ?>" required
                           placeholder="contoh: Beli es batu / belanja bahan"
                           class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
                </div>

                <div>
                    <button type="submit" class="w-full rounded-lg bg-stone-900 px-4 py-2 text-sm font-medium text-white hover:bg-stone-800">
                        Simpan Transaksi
                    </button>
                </div>
            </form>
        </section>

        <section class="rounded-xl border border-stone-200 bg-white p-5 space-y-4">
            <h2 class="text-base font-semibold text-stone-900">Daftar Transaksi Keuangan</h2>

            <form method="GET" action="<?php echo e(route('keuangan.index')); ?>" class="grid grid-cols-1 sm:grid-cols-5 gap-3 items-end">
                <div>
                    <label class="block text-xs text-stone-600 mb-1">Dari Tanggal</label>
                    <input name="tanggal_mulai" type="date" value="<?php echo e($filter['tanggal_mulai']); ?>"
                           class="w-full rounded-lg border border-stone-300 px-3 py-1.5 text-sm">
                </div>
                <div>
                    <label class="block text-xs text-stone-600 mb-1">Sampai Tanggal</label>
                    <input name="tanggal_selesai" type="date" value="<?php echo e($filter['tanggal_selesai']); ?>"
                           class="w-full rounded-lg border border-stone-300 px-3 py-1.5 text-sm">
                </div>
                <div>
                    <label class="block text-xs text-stone-600 mb-1">Jenis</label>
                    <select name="jenis" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-1.5 text-sm">
                        <option value="">Semua Jenis</option>
                        <?php $__currentLoopData = $jenisList; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $jenis): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($jenis->value); ?>" <?php if($filter['jenis'] === $jenis->value): echo 'selected'; endif; ?>>
                                <?php echo e(strtoupper($jenis->value)); ?>

                            </option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs text-stone-600 mb-1">Sumber Dana</label>
                    <select name="sumber_dana" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-1.5 text-sm">
                        <option value="">Semua Sumber</option>
                        <?php $__currentLoopData = $sumberDanaList; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $sumber): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($sumber->value); ?>" <?php if($filter['sumber_dana'] === $sumber->value): echo 'selected'; endif; ?>>
                                <?php echo e($sumber === \App\Enums\SumberDana::LaciKasir ? 'Laci Kasir' : 'Rekening Bank'); ?>

                            </option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="flex-1 rounded-lg bg-stone-900 px-3 py-1.5 text-sm font-medium text-white hover:bg-stone-800">
                        Filter
                    </button>
                    <a href="<?php echo e(route('keuangan.index')); ?>" class="rounded-lg border border-stone-300 px-3 py-1.5 text-sm text-stone-700 hover:bg-stone-100">
                        Reset
                    </a>
                </div>
            </form>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-stone-200 text-sm">
                    <thead class="bg-stone-50 text-left text-xs font-medium uppercase text-stone-500">
                        <tr>
                            <th class="px-3 py-2.5">Waktu (WIB)</th>
                            <th class="px-3 py-2.5">Jenis</th>
                            <th class="px-3 py-2.5">Sumber Dana</th>
                            <th class="px-3 py-2.5">Jumlah</th>
                            <th class="px-3 py-2.5">Keterangan</th>
                            <th class="px-3 py-2.5">Pencatat</th>
                            <th class="px-3 py-2.5">Status / Void</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-200">
                        <?php $__empty_1 = true; $__currentLoopData = $transaksiList; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $transaksi): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <tr class="<?php echo e($transaksi->dibatalkan_pada !== null ? 'bg-stone-50 text-stone-400' : ''); ?>">
                                <td class="px-3 py-2.5 font-mono text-xs whitespace-nowrap">
                                    <?php echo e($transaksi->created_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i')); ?> WIB
                                </td>
                                <td class="px-3 py-2.5 font-medium uppercase text-xs"><?php echo e($transaksi->jenis->value); ?></td>
                                <td class="px-3 py-2.5 text-xs">
                                    <?php echo e($transaksi->sumber_dana === \App\Enums\SumberDana::LaciKasir ? 'Laci Kasir' : 'Rekening Bank'); ?>

                                </td>
                                <td class="px-3 py-2.5 font-medium <?php echo e($transaksi->dibatalkan_pada !== null ? 'line-through' : 'text-stone-900'); ?>">
                                    Rp <?php echo e(number_format($transaksi->jumlah, 0, ',', '.')); ?>

                                </td>
                                <td class="px-3 py-2.5"><?php echo e($transaksi->keterangan); ?></td>
                                <td class="px-3 py-2.5 text-xs"><?php echo e($transaksi->dicatatOleh->nama); ?></td>
                                <td class="px-3 py-2.5">
                                    <?php if($transaksi->dibatalkan_pada !== null): ?>
                                        <div class="space-y-0.5 text-xs text-rose-700">
                                            <span class="rounded-full bg-rose-100 px-2 py-0.5 font-semibold">VOID</span>
                                            <div><?php echo e($transaksi->alasan_void); ?></div>
                                        </div>
                                    <?php else: ?>
                                        <form method="POST" action="<?php echo e(route('keuangan.void', $transaksi)); ?>" class="flex items-center gap-1.5">
                                            <?php echo csrf_field(); ?>
                                            <input name="alasan_void" type="text" required placeholder="Alasan void wajib"
                                                   class="w-36 rounded-lg border border-stone-300 px-2 py-1 text-xs text-stone-900">
                                            <button type="submit"
                                                    class="rounded-lg border border-rose-300 px-2.5 py-1 text-xs font-medium text-rose-700 hover:bg-rose-50">
                                                Void
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <tr>
                                <td colspan="7" class="px-3 py-6 text-center text-sm text-stone-500">
                                    Belum ada transaksi keuangan.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/html/tugas3/menu-teras/resources/views/keuangan/index.blade.php ENDPATH**/ ?>