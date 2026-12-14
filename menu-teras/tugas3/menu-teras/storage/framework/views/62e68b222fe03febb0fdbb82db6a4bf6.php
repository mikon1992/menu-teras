<!DOCTYPE html>
<html lang="<?php echo e(str_replace('_', '-', app()->getLocale())); ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">

    <title><?php echo $__env->yieldContent('title', $title ?? config('app.name', 'Menu Teras')); ?></title>

    <?php echo app('Illuminate\Foundation\Vite')(['resources/css/app.css', 'resources/js/app.js']); ?>
    <?php echo $__env->yieldPushContent('head'); ?>
</head>
<body class="min-h-screen bg-stone-50 text-stone-900 antialiased">
    <div class="min-h-screen max-w-lg mx-auto flex flex-col bg-white shadow-xs">
        <header class="sticky top-0 z-30 bg-white/95 backdrop-blur-xs border-b border-stone-200 px-4 py-3 flex items-center justify-between">
            <span class="font-semibold text-base tracking-tight text-stone-900">
                <?php echo e(config('app.name', 'Menu Teras')); ?>

            </span>
            <?php echo $__env->yieldContent('header-right'); ?>
        </header>

        <main class="flex-1 px-4 py-4">
            <?php if(session('sukses')): ?>
                <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-sm text-emerald-800">
                    <?php echo e(session('sukses')); ?>

                </div>
            <?php endif; ?>

            <?php if(session('galat')): ?>
                <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-sm text-rose-800">
                    <?php echo e(session('galat')); ?>

                </div>
            <?php endif; ?>

            <?php echo $__env->yieldContent('content'); ?>
            <?php echo e($slot ?? ''); ?>

        </main>

        <?php if (! empty(trim($__env->yieldContent('footer')))): ?>
            <footer class="sticky bottom-0 z-30 bg-white border-t border-stone-200 px-4 py-3">
                <?php echo $__env->yieldContent('footer'); ?>
            </footer>
        <?php endif; ?>
    </div>

    <?php echo $__env->yieldPushContent('scripts'); ?>
</body>
</html>
<?php /**PATH /var/www/html/tugas3/menu-teras/resources/views/layouts/publik.blade.php ENDPATH**/ ?>