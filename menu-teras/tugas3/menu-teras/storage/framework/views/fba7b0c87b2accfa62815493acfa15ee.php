<?php $__env->startSection('title', 'Dashboard Owner — ' . config('app.name', 'Menu Teras')); ?>

<?php $__env->startSection('content'); ?>
    <div class="space-y-6">
        <div>
            <h1 class="text-xl font-semibold text-stone-900">Dashboard Owner</h1>
            <p class="text-sm text-stone-600">Ringkasan operasional Menu Teras.</p>
        </div>

        <?php if($bahanMenipis->isNotEmpty()): ?>
            <section class="rounded-xl border border-amber-300 bg-amber-50 p-5 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-sm font-semibold text-amber-900">
                        Peringatan Stok Menipis (<?php echo e($bahanMenipis->count()); ?> bahan)
                    </h2>
                    <a href="<?php echo e(route('stok.index')); ?>" class="text-xs font-semibold underline text-amber-900">
                        Kelola Stok
                    </a>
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

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-sm">
            <a href="<?php echo e(route('stok.index')); ?>" class="rounded-xl border border-stone-200 bg-white p-4 hover:border-stone-400">
                <div class="font-semibold text-stone-900">Stok & Resep</div>
                <div class="text-xs text-stone-500 mt-1">Kelola bahan baku, resep, dan HPP menu.</div>
            </a>
            <a href="<?php echo e(route('keuangan.index')); ?>" class="rounded-xl border border-stone-200 bg-white p-4 hover:border-stone-400">
                <div class="font-semibold text-stone-900">Keuangan</div>
                <div class="text-xs text-stone-500 mt-1">
                    <?php if($saldoLaci !== null): ?>
                        Saldo laci: Rp <?php echo e(number_format($saldoLaci, 0, ',', '.')); ?>

                    <?php else: ?>
                        Belum ada sesi kas terbuka.
                    <?php endif; ?>
                </div>
            </a>
            <a href="<?php echo e(route('menu.index')); ?>" class="rounded-xl border border-stone-200 bg-white p-4 hover:border-stone-400">
                <div class="font-semibold text-stone-900">Kelola Menu</div>
                <div class="text-xs text-stone-500 mt-1">Kategori, item, varian, harga, jam buka.</div>
            </a>
            <a href="<?php echo e(route('log.index')); ?>" class="rounded-xl border border-stone-200 bg-white p-4 hover:border-stone-400">
                <div class="font-semibold text-stone-900">Log & Troubleshooting</div>
                <div class="text-xs text-stone-500 mt-1">Audit aktivitas & pesanan nyangkut.</div>
            </a>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/html/tugas3/menu-teras/resources/views/owner/dashboard.blade.php ENDPATH**/ ?>