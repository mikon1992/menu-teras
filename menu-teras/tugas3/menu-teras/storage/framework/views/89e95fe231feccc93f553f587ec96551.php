<?php $__env->startSection('title', '403 — Akses Ditolak'); ?>

<?php $__env->startSection('content'); ?>
    <div class="py-10 text-center space-y-4">
        <div class="inline-flex h-12 w-12 items-center justify-center rounded-full bg-rose-100 text-rose-700 font-semibold">
            403
        </div>
        <h1 class="text-xl font-semibold text-stone-900">Akses Ditolak</h1>
        <p class="text-sm text-stone-600">
            <?php echo e($exception->getMessage() ?: 'Anda tidak memiliki hak akses untuk membuka halaman ini.'); ?>

        </p>

        <?php if(auth()->guard()->check()): ?>
            <div class="pt-2">
                <a href="<?php echo e(route(auth()->user()->role->ruteBeranda())); ?>"
                   class="inline-flex items-center rounded-lg bg-stone-900 px-4 py-2 text-sm font-medium text-white hover:bg-stone-800">
                    Kembali ke Beranda
                </a>
            </div>
        <?php endif; ?>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.publik', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/html/tugas3/menu-teras/resources/views/errors/403.blade.php ENDPATH**/ ?>