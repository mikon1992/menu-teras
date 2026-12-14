<?php $__env->startSection('title', 'Operasional Villa — ' . config('app.name', 'Menu Teras')); ?>

<?php $__env->startSection('content'); ?>
    <div class="space-y-8">
        <div>
            <h1 class="text-xl font-semibold text-stone-900">Operasional Villa (UI-13)</h1>
            <p class="text-sm text-stone-600">Checklist tugas unit Villa dan jadwal sewa tempat (khusus akses Villa).</p>
        </div>

        <?php if($pengguna->role->value === 'owner'): ?>
            <section class="rounded-xl border border-stone-200 bg-white p-5 space-y-4">
                <h2 class="text-base font-semibold text-stone-900">Kelola Tugas Villa</h2>

                <form method="POST" action="<?php echo e(route('villa.tugas.store')); ?>" class="flex flex-wrap items-end gap-3">
                    <?php echo csrf_field(); ?>
                    <div class="flex-1 min-w-52">
                        <label class="block text-xs text-stone-600 mb-1">Judul Tugas Villa</label>
                        <input name="judul" type="text" required class="w-full rounded-lg border border-stone-300 px-3 py-1.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs text-stone-600 mb-1">Frekuensi</label>
                        <select name="frekuensi" required class="rounded-lg border border-stone-300 bg-white px-3 py-1.5 text-sm">
                            <?php $__currentLoopData = $frekuensiList; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $f): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($f->value); ?>"><?php echo e(strtoupper($f->value)); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>
                    <button type="submit" class="rounded-lg bg-stone-900 px-4 py-1.5 text-sm font-medium text-white hover:bg-stone-800">
                        + Tambah Tugas Villa
                    </button>
                </form>
            </section>
        <?php endif; ?>

        <section class="rounded-xl border border-stone-200 bg-white p-5 space-y-4">
            <h2 class="text-base font-semibold text-stone-900">Tugas Operasional Villa</h2>

            <?php if($tugasVilla->isEmpty()): ?>
                <p class="text-sm text-stone-500">Belum ada tugas operasional Villa.</p>
            <?php else: ?>
                <div class="divide-y divide-stone-200">
                    <?php $__currentLoopData = $tugasVilla; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $baris): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <?php
                            /** @var \App\Models\Tugas $t */
                            $t = $baris['tugas'];
                            $selesai = $baris['sudah_selesai'];
                        ?>
                        <div class="py-3 flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <div class="font-medium text-stone-900"><?php echo e($t->judul); ?></div>
                                <div class="text-xs text-stone-500 font-mono">Frekuensi: <?php echo e($t->frekuensi->value); ?></div>
                            </div>

                            <div class="flex items-center gap-2">
                                <?php if($selesai): ?>
                                    <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-800">Selesai</span>
                                <?php else: ?>
                                    <form method="POST" action="<?php echo e(route('villa.tugas.centang', $t)); ?>">
                                        <?php echo csrf_field(); ?>
                                        <button type="submit" class="rounded-lg bg-stone-900 px-3 py-1.5 text-xs font-medium text-white hover:bg-stone-800">
                                            Tandai Selesai
                                        </button>
                                    </form>
                                <?php endif; ?>

                                <?php if($pengguna->role->value === 'owner'): ?>
                                    <form method="POST" action="<?php echo e(route('villa.tugas.destroy', $t)); ?>">
                                        <?php echo csrf_field(); ?>
                                        <?php echo method_field('DELETE'); ?>
                                        <button type="submit" class="rounded-lg border border-rose-200 px-2.5 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-50">
                                            Hapus
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="rounded-xl border border-stone-200 bg-white p-5 space-y-3">
            <h2 class="text-base font-semibold text-stone-900">Jadwal Sewa Tempat Terbaru</h2>
            <div class="divide-y divide-stone-200 text-sm">
                <?php $__empty_1 = true; $__currentLoopData = $sewaList; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $sewa): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <div class="py-2.5 flex items-center justify-between gap-3">
                        <div>
                            <div class="font-medium text-stone-900"><?php echo e($sewa->unit); ?> — <?php echo e($sewa->penyewa); ?></div>
                            <div class="text-xs font-mono text-stone-500"><?php echo e($sewa->tanggal_mulai->toDateString()); ?> s.d. <?php echo e($sewa->tanggal_selesai->toDateString()); ?></div>
                        </div>
                        <div class="font-medium">Rp <?php echo e(number_format($sewa->tarif, 0, ',', '.')); ?></div>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <p class="text-sm text-stone-500 py-2">Belum ada jadwal sewa tempat.</p>
                <?php endif; ?>
            </div>
        </section>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/html/tugas3/menu-teras/resources/views/villa/index.blade.php ENDPATH**/ ?>