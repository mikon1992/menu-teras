<?php $__env->startSection('title', 'Kelola Akun — ' . config('app.name', 'Menu Teras')); ?>

<?php $__env->startSection('content'); ?>
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-xl font-semibold text-stone-900">Kelola Akun Staf</h1>
                <p class="text-sm text-stone-600">Daftar akun pengguna, status aktif, hak akses villa, dan PIN.</p>
            </div>
            <a href="<?php echo e(route('akun.create')); ?>"
               class="inline-flex items-center rounded-lg bg-stone-900 px-4 py-2 text-sm font-medium text-white hover:bg-stone-800">
                + Tambah Akun
            </a>
        </div>

        <div class="overflow-x-auto rounded-xl border border-stone-200 bg-white">
            <table class="min-w-full divide-y divide-stone-200 text-sm">
                <thead class="bg-stone-50 text-left text-xs font-medium uppercase text-stone-500">
                    <tr>
                        <th class="px-4 py-3">Nama</th>
                        <th class="px-4 py-3">Username</th>
                        <th class="px-4 py-3">Role</th>
                        <th class="px-4 py-3">Akses Villa</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-200">
                    <?php $__currentLoopData = $daftarPengguna; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <tr>
                            <td class="px-4 py-3 font-medium text-stone-900">
                                <?php echo e($item->nama); ?>

                                <?php if($item->is_owner_utama): ?>
                                    <span class="ml-1 rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-800">
                                        Owner Utama
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3 text-stone-600 font-mono text-xs"><?php echo e($item->username); ?></td>
                            <td class="px-4 py-3 text-stone-700"><?php echo e($item->role->label()); ?></td>
                            <td class="px-4 py-3">
                                <?php if($item->akses_villa): ?>
                                    <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-medium text-emerald-800">Ya</span>
                                <?php else: ?>
                                    <span class="rounded-full bg-stone-100 px-2 py-0.5 text-xs font-medium text-stone-600">Tidak</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3">
                                <?php if($item->aktif): ?>
                                    <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-medium text-emerald-800">Aktif</span>
                                <?php else: ?>
                                    <span class="rounded-full bg-rose-100 px-2 py-0.5 text-xs font-medium text-rose-800">Nonaktif</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex items-center gap-2">
                                    <a href="<?php echo e(route('akun.pin', $item)); ?>"
                                       class="rounded-md border border-stone-300 px-2.5 py-1 text-xs font-medium text-stone-700 hover:bg-stone-100">
                                        Lihat PIN
                                    </a>
                                    <a href="<?php echo e(route('akun.edit', $item)); ?>"
                                       class="rounded-md border border-stone-300 px-2.5 py-1 text-xs font-medium text-stone-700 hover:bg-stone-100">
                                        Ubah
                                    </a>
                                    <?php if(! $item->is_owner_utama && $item->id !== auth()->id()): ?>
                                        <form method="POST" action="<?php echo e(route('akun.toggle-aktif', $item)); ?>">
                                            <?php echo csrf_field(); ?>
                                            <?php echo method_field('PATCH'); ?>
                                            <button type="submit"
                                                    class="rounded-md border border-stone-300 px-2.5 py-1 text-xs font-medium <?php echo e($item->aktif ? 'text-rose-700 hover:bg-rose-50' : 'text-emerald-700 hover:bg-emerald-50'); ?>">
                                                <?php echo e($item->aktif ? 'Nonaktifkan' : 'Aktifkan'); ?>

                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </tbody>
            </table>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/html/tugas3/menu-teras/resources/views/akun/index.blade.php ENDPATH**/ ?>