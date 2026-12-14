<?php $__env->startSection('title', 'Stok Bahan & Resep — ' . config('app.name', 'Menu Teras')); ?>

<?php $__env->startSection('content'); ?>
    <div class="space-y-8">
        <div>
            <h1 class="text-xl font-semibold text-stone-900">Stok Bahan & Resep Menu</h1>
            <p class="text-sm text-stone-600">Kelola bahan baku, stok masuk, koreksi stok, resep per menu, dan HPP otomatis.</p>
        </div>

        <?php if($errors->any()): ?>
            <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 space-y-1">
                <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $err): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <div><?php echo e($err); ?></div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
        <?php endif; ?>

        <?php if($bahanMenipis->isNotEmpty()): ?>
            <section class="rounded-xl border border-amber-300 bg-amber-50 p-4 space-y-2">
                <div class="text-sm font-semibold text-amber-900">
                    Peringatan Stok Menipis (<?php echo e($bahanMenipis->count()); ?> bahan &le; stok minimum)
                </div>
                <div class="flex flex-wrap gap-2 text-xs">
                    <?php $__currentLoopData = $bahanMenipis; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $b): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <span class="rounded-lg border border-amber-300 bg-white px-3 py-1 font-medium text-amber-900">
                            <?php echo e($b->nama); ?>: <?php echo e((float) $b->stok); ?> <?php echo e($b->satuan); ?> (min <?php echo e((float) $b->stok_minimum); ?>)
                        </span>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
            </section>
        <?php endif; ?>

        <section class="rounded-xl border border-stone-200 bg-white p-5 space-y-5">
            <h2 class="text-base font-semibold text-stone-900">Master Bahan Baku</h2>

            <form method="POST" action="<?php echo e(route('stok.bahan.store')); ?>" class="grid grid-cols-1 sm:grid-cols-6 gap-3 items-end">
                <?php echo csrf_field(); ?>
                <div class="sm:col-span-2">
                    <label class="block text-xs text-stone-600 mb-1">Nama Bahan</label>
                    <input name="nama" type="text" required class="w-full rounded-lg border border-stone-300 px-3 py-1.5 text-sm">
                </div>
                <div>
                    <label class="block text-xs text-stone-600 mb-1">Satuan</label>
                    <input name="satuan" type="text" required placeholder="gram / ml / pcs" class="w-full rounded-lg border border-stone-300 px-3 py-1.5 text-sm">
                </div>
                <div>
                    <label class="block text-xs text-stone-600 mb-1">Stok Awal</label>
                    <input name="stok" type="number" step="0.001" value="0" class="w-full rounded-lg border border-stone-300 px-3 py-1.5 text-sm">
                </div>
                <div>
                    <label class="block text-xs text-stone-600 mb-1">Stok Min</label>
                    <input name="stok_minimum" type="number" step="0.001" min="0" value="0" required class="w-full rounded-lg border border-stone-300 px-3 py-1.5 text-sm">
                </div>
                <div class="flex gap-2 items-end">
                    <div class="flex-1">
                        <label class="block text-xs text-stone-600 mb-1">Harga/Satuan</label>
                        <input name="harga_satuan" type="number" min="0" value="0" required class="w-full rounded-lg border border-stone-300 px-3 py-1.5 text-sm">
                    </div>
                    <button type="submit" class="rounded-lg bg-stone-900 px-3 py-1.5 text-sm font-medium text-white hover:bg-stone-800">
                        + Tambah
                    </button>
                </div>
            </form>

            <div class="divide-y divide-stone-200">
                <?php $__currentLoopData = $bahanList; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $bahan): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <div class="py-3 space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <form method="POST" action="<?php echo e(route('stok.bahan.update', $bahan)); ?>" class="flex flex-wrap items-center gap-2">
                                <?php echo csrf_field(); ?>
                                <?php echo method_field('PUT'); ?>
                                <input name="nama" type="text" value="<?php echo e($bahan->nama); ?>" required class="rounded-lg border border-stone-300 px-2.5 py-1 text-sm font-medium">
                                <input name="satuan" type="text" value="<?php echo e($bahan->satuan); ?>" required class="w-20 rounded-lg border border-stone-300 px-2.5 py-1 text-sm">
                                <span class="text-xs font-mono px-2 py-1 rounded <?php echo e((float) $bahan->stok <= (float) $bahan->stok_minimum ? 'bg-amber-100 text-amber-900 font-semibold' : 'bg-stone-100 text-stone-700'); ?>">
                                    Stok: <?php echo e((float) $bahan->stok); ?>

                                </span>
                                <input name="stok_minimum" type="number" step="0.001" min="0" value="<?php echo e((float) $bahan->stok_minimum); ?>" required class="w-24 rounded-lg border border-stone-300 px-2.5 py-1 text-sm" title="Stok minimum">
                                <input name="harga_satuan" type="number" min="0" value="<?php echo e($bahan->harga_satuan); ?>" required class="w-28 rounded-lg border border-stone-300 px-2.5 py-1 text-sm" title="Harga satuan">
                                <button type="submit" class="rounded-md border border-stone-300 px-2.5 py-1 text-xs font-medium text-stone-700 hover:bg-stone-100">
                                    Simpan
                                </button>
                            </form>

                            <div class="flex flex-wrap items-center gap-2">
                                <form method="POST" action="<?php echo e(route('stok.bahan.masuk', $bahan)); ?>" class="inline-flex items-center gap-1">
                                    <?php echo csrf_field(); ?>
                                    <input name="jumlah" type="number" step="0.001" min="0.001" required placeholder="+ Masuk"
                                           class="w-24 rounded-lg border border-stone-300 px-2 py-1 text-xs">
                                    <button type="submit" class="rounded-md bg-emerald-700 px-2.5 py-1 text-xs font-medium text-white hover:bg-emerald-800">
                                        Masuk
                                    </button>
                                </form>

                                <form method="POST" action="<?php echo e(route('stok.bahan.koreksi', $bahan)); ?>" class="inline-flex items-center gap-1">
                                    <?php echo csrf_field(); ?>
                                    <input name="stok_baru" type="number" step="0.001" required placeholder="Stok fisik"
                                           class="w-24 rounded-lg border border-stone-300 px-2 py-1 text-xs">
                                    <button type="submit" class="rounded-md border border-stone-300 px-2.5 py-1 text-xs font-medium text-stone-700 hover:bg-stone-100">
                                        Koreksi
                                    </button>
                                </form>

                                <form method="POST" action="<?php echo e(route('stok.bahan.destroy', $bahan)); ?>">
                                    <?php echo csrf_field(); ?>
                                    <?php echo method_field('DELETE'); ?>
                                    <button type="submit" class="rounded-md border border-rose-200 px-2.5 py-1 text-xs font-medium text-rose-700 hover:bg-rose-50">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
        </section>

        <section class="rounded-xl border border-stone-200 bg-white p-5 space-y-5">
            <h2 class="text-base font-semibold text-stone-900">Resep & HPP per Menu</h2>

            <div class="divide-y divide-stone-200">
                <?php $__currentLoopData = $menuList; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $baris): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php
                        /** @var \App\Models\MenuItem $menu */
                        $menu = $baris['menu'];
                        $hpp = $baris['hpp'];
                    ?>
                    <div class="py-4 space-y-2.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <span class="font-medium text-stone-900"><?php echo e($menu->nama); ?></span>
                                <span class="text-xs text-stone-500">· Harga jual Rp <?php echo e(number_format($menu->harga, 0, ',', '.')); ?></span>
                            </div>
                            <span class="rounded-full bg-stone-100 px-3 py-1 text-xs font-semibold text-stone-800">
                                HPP: Rp <?php echo e(number_format($hpp, 0, ',', '.')); ?>

                            </span>
                        </div>

                        <div class="flex flex-wrap gap-2">
                            <?php $__currentLoopData = $menu->resep; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $resep): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <div class="inline-flex items-center gap-1.5 rounded-lg border border-stone-200 bg-stone-50 px-2.5 py-1 text-xs">
                                    <span>
                                        <?php echo e($resep->bahan->nama); ?>: <?php echo e((float) $resep->jumlah_pakai); ?> <?php echo e($resep->bahan->satuan); ?>

                                    </span>
                                    <form method="POST" action="<?php echo e(route('stok.resep.destroy', [$menu, $resep->bahan])); ?>">
                                        <?php echo csrf_field(); ?>
                                        <?php echo method_field('DELETE'); ?>
                                        <button type="submit" class="text-rose-600 hover:text-rose-800 font-semibold">&times;</button>
                                    </form>
                                </div>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </div>

                        <form method="POST" action="<?php echo e(route('stok.resep.store', $menu)); ?>" class="flex flex-wrap items-center gap-2">
                            <?php echo csrf_field(); ?>
                            <select name="bahan_id" required class="rounded-lg border border-stone-300 bg-white px-2.5 py-1 text-xs">
                                <?php $__currentLoopData = $bahanList; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $b): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <option value="<?php echo e($b->id); ?>"><?php echo e($b->nama); ?> (<?php echo e($b->satuan); ?>)</option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>
                            <input name="jumlah_pakai" type="number" step="0.001" min="0.001" required placeholder="Jumlah pakai"
                                   class="w-28 rounded-lg border border-stone-300 px-2.5 py-1 text-xs">
                            <button type="submit" class="rounded-md border border-stone-300 px-2.5 py-1 text-xs font-medium text-stone-700 hover:bg-stone-100">
                                + Simpan Resep
                            </button>
                        </form>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
        </section>

        <section class="rounded-xl border border-stone-200 bg-white p-5 space-y-3">
            <h2 class="text-base font-semibold text-stone-900">Mutasi Stok Terbaru</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-stone-200 text-sm">
                    <thead class="bg-stone-50 text-left text-xs font-medium uppercase text-stone-500">
                        <tr>
                            <th class="px-3 py-2">Waktu</th>
                            <th class="px-3 py-2">Bahan</th>
                            <th class="px-3 py-2">Jenis</th>
                            <th class="px-3 py-2">Jumlah</th>
                            <th class="px-3 py-2">Pesanan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-200 text-xs">
                        <?php $__currentLoopData = $mutasiTerbaru; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $m): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <tr>
                                <td class="px-3 py-2 font-mono"><?php echo e($m->created_at?->timezone('Asia/Jakarta')->format('d/m H:i')); ?></td>
                                <td class="px-3 py-2 font-medium text-stone-900"><?php echo e($m->bahan->nama); ?></td>
                                <td class="px-3 py-2 font-mono"><?php echo e($m->jenis->value); ?></td>
                                <td class="px-3 py-2 font-mono"><?php echo e((float) $m->jumlah); ?> <?php echo e($m->bahan->satuan); ?></td>
                                <td class="px-3 py-2 font-mono"><?php echo e($m->pesanan?->nomor_pesanan ?? '-'); ?></td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/html/tugas3/menu-teras/resources/views/stok/index.blade.php ENDPATH**/ ?>