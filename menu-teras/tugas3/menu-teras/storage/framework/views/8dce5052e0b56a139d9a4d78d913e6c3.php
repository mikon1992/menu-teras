<!DOCTYPE html>
<html lang="<?php echo e(str_replace('_', '-', app()->getLocale())); ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">

    <title><?php echo $__env->yieldContent('title', $title ?? config('app.name', 'Menu Teras')); ?></title>

    <?php echo app('Illuminate\Foundation\Vite')(['resources/css/app.css', 'resources/js/app.js']); ?>
    <?php echo $__env->yieldPushContent('head'); ?>
</head>
<body class="min-h-screen bg-stone-50 text-stone-900 antialiased">
    <div class="min-h-screen flex flex-col">
        <header class="bg-white border-b border-stone-200 sticky top-0 z-30">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-14 flex items-center justify-between gap-4">
                <div class="flex items-center gap-4">
                    <a href="<?php echo e(auth()->check() ? route(auth()->user()->role->ruteBeranda()) : url('/')); ?>"
                       class="font-semibold text-base tracking-tight text-stone-900">
                        <?php echo e(config('app.name', 'Menu Teras')); ?>

                    </a>

                    <?php if(auth()->guard()->check()): ?>
                        <nav class="hidden sm:flex items-center gap-3 text-sm text-stone-600">
                            <a href="<?php echo e(route(auth()->user()->role->ruteBeranda())); ?>" class="hover:text-stone-900">
                                Beranda
                            </a>

                            <?php if(in_array(auth()->user()->role->value, ['kasir', 'owner'], true)): ?>
                                <a href="<?php echo e(route('pos.index')); ?>" class="hover:text-stone-900">
                                    POS Kasir
                                </a>
                                <a href="<?php echo e(route('kas.index')); ?>" class="hover:text-stone-900">
                                    Kas Laci
                                </a>
                                <a href="<?php echo e(route('sewa.index')); ?>" class="hover:text-stone-900">
                                    Sewa Tempat
                                </a>
                            <?php endif; ?>

                            <a href="<?php echo e(route('checklist.index')); ?>" class="hover:text-stone-900">
                                Checklist
                            </a>

                            <?php if(in_array(auth()->user()->role->value, ['bukti', 'kasir', 'owner'], true)): ?>
                                <a href="<?php echo e(route('bukti.index')); ?>" class="hover:text-stone-900">
                                    Bukti Transfer
                                </a>
                            <?php endif; ?>

                            <?php if(in_array(auth()->user()->role->value, ['barista', 'kitchen', 'owner'], true)): ?>
                                <a href="<?php echo e(route('dapur.index')); ?>" class="hover:text-stone-900">
                                    Layar Dapur
                                </a>
                            <?php endif; ?>

                            <?php if(in_array(auth()->user()->role->value, ['pramusaji', 'owner'], true)): ?>
                                <a href="<?php echo e(route('antar.index')); ?>" class="hover:text-stone-900">
                                    Antrean Antar
                                </a>
                            <?php endif; ?>

                            <?php if(auth()->user()->role->value === 'owner'): ?>
                                <a href="<?php echo e(route('menu.index')); ?>" class="hover:text-stone-900">
                                    Kelola Menu
                                </a>
                                <a href="<?php echo e(route('stok.index')); ?>" class="hover:text-stone-900">
                                    Stok & Resep
                                </a>
                                <a href="<?php echo e(route('keuangan.index')); ?>" class="hover:text-stone-900">
                                    Keuangan
                                </a>
                                <a href="<?php echo e(route('laporan.index')); ?>" class="hover:text-stone-900">
                                    Laporan
                                </a>
                                <a href="<?php echo e(route('pengaturan.index')); ?>" class="hover:text-stone-900">
                                    Pengaturan
                                </a>
                                <a href="<?php echo e(route('log.index')); ?>" class="hover:text-stone-900">
                                    Log & Troubleshooting
                                </a>
                            <?php endif; ?>

                            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('owner-utama')): ?>
                                <a href="<?php echo e(route('akun.index')); ?>" class="hover:text-stone-900">
                                    Kelola Akun
                                </a>
                            <?php endif; ?>

                            <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('akses-villa')): ?>
                                <a href="<?php echo e(route('villa.index')); ?>" class="hover:text-stone-900">
                                    Modul Villa
                                </a>
                            <?php endif; ?>
                        </nav>
                    <?php endif; ?>

                    <?php echo $__env->yieldContent('header-extra'); ?>
                </div>

                <div class="flex items-center gap-3 text-sm">
                    <?php echo $__env->yieldContent('header-actions'); ?>

                    <?php if(auth()->guard()->check()): ?>
                        <span class="hidden md:inline text-stone-600">
                            <?php echo e(auth()->user()->nama); ?> (<?php echo e(auth()->user()->role->label()); ?>)
                        </span>
                        <form method="POST" action="<?php echo e(route('logout')); ?>">
                            <?php echo csrf_field(); ?>
                            <button type="submit"
                                    class="rounded-md border border-stone-300 px-3 py-1.5 text-xs font-medium text-stone-700 hover:bg-stone-100">
                                Keluar
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </header>

        <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6">
            <?php if(session('sukses')): ?>
                <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    <?php echo e(session('sukses')); ?>

                </div>
            <?php endif; ?>

            <?php if(session('galat')): ?>
                <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    <?php echo e(session('galat')); ?>

                </div>
            <?php endif; ?>

            <?php echo $__env->yieldContent('content'); ?>
            <?php echo e($slot ?? ''); ?>

        </main>
    </div>

    <?php echo $__env->yieldPushContent('scripts'); ?>
</body>
</html>
<?php /**PATH /var/www/html/tugas3/menu-teras/resources/views/layouts/app.blade.php ENDPATH**/ ?>