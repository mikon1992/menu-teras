<?php $__env->startSection('title', 'Timeline ' . $pesanan->nomor_pesanan . ' — ' . config('app.name', 'Menu Teras')); ?>

<?php $__env->startSection('content'); ?>
    <div class="max-w-3xl mx-auto space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-xl font-semibold text-stone-900">Timeline Pesanan <?php echo e($pesanan->nomor_pesanan); ?></h1>
                <p class="text-sm text-stone-600">
                    Meja <?php echo e($pesanan->meja->nomor); ?> · <?php echo e($pesanan->nama_pemesan); ?> · Status: <?php echo e($pesanan->status->value); ?>

                </p>
            </div>
            <a href="<?php echo e(route('log.index', ['nomor_pesanan' => $pesanan->nomor_pesanan])); ?>"
               class="rounded-lg border border-stone-300 px-3 py-1.5 text-sm font-medium text-stone-700 hover:bg-stone-100">
                Kembali ke Log
            </a>
        </div>

        <div class="rounded-xl border border-stone-200 bg-white p-6 space-y-4">
            <?php $__empty_1 = true; $__currentLoopData = $timeline; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <div class="border-l-2 border-stone-300 pl-4 pb-4 last:pb-0 space-y-1">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="font-mono text-xs font-semibold text-stone-900"><?php echo e($item->aksi); ?></span>
                        <span class="font-mono text-xs text-stone-500">
                            <?php echo e($item->waktu->timezone('Asia/Jakarta')->format('d/m/Y H:i:s')); ?> WIB
                        </span>
                    </div>
                    <div class="text-xs text-stone-700">
                        Pelaku: <span class="font-medium"><?php echo e($item->pengguna?->nama ?? 'Pelanggan / Sistem'); ?></span>
                    </div>
                    <?php if(! empty($item->detail)): ?>
                        <div class="font-mono text-xs text-stone-500">
                            <?php echo e(json_encode($item->detail, JSON_UNESCAPED_UNICODE)); ?>

                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <p class="text-sm text-stone-500">Belum ada aktivitas tercatat untuk pesanan ini.</p>
            <?php endif; ?>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/html/tugas3/menu-teras/resources/views/log/timeline.blade.php ENDPATH**/ ?>