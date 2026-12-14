<?php $__env->startSection('title', 'Checklist Tugas & Laporan Kerusakan — ' . config('app.name', 'Menu Teras')); ?>

<?php $__env->startSection('content'); ?>
    <div class="space-y-8">
        <div>
            <h1 class="text-xl font-semibold text-stone-900">Checklist Tugas & Laporan Kerusakan (UI-12)</h1>
            <p class="text-sm text-stone-600">Daftar tugas operasional sesuai periode dan pelaporan kerusakan fasilitas.</p>
        </div>

        <?php if($errors->any()): ?>
            <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 space-y-1">
                <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $err): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <div><?php echo e($err); ?></div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
        <?php endif; ?>

        <?php if(in_array($pengguna->role->value, ['owner', 'kasir'], true)): ?>
            <section class="rounded-xl border border-stone-200 bg-white p-5 space-y-4">
                <h2 class="text-base font-semibold text-stone-900">
                    <?php echo e($pengguna->role->value === 'kasir' ? 'Buat Tugas Ad-Hoc' : 'Tambah Tugas Baru'); ?>

                </h2>

                <form method="POST" action="<?php echo e(route('checklist.tugas.store')); ?>" class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
                    <?php echo csrf_field(); ?>
                    <div class="sm:col-span-2">
                        <label class="block text-xs text-stone-600 mb-1">Judul Tugas</label>
                        <input name="judul" type="text" required class="w-full rounded-lg border border-stone-300 px-3 py-1.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs text-stone-600 mb-1">Frekuensi</label>
                        <select name="frekuensi" required class="w-full rounded-lg border border-stone-300 bg-white px-3 py-1.5 text-sm">
                            <?php $__currentLoopData = $frekuensiList; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $f): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($f->value); ?>"><?php echo e(strtoupper($f->value)); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                    </div>
                    <div class="flex gap-2 items-end">
                        <div class="flex-1">
                            <label class="block text-xs text-stone-600 mb-1">Role Target</label>
                            <select name="role_target" required class="w-full rounded-lg border border-stone-300 bg-white px-3 py-1.5 text-sm">
                                <?php $__currentLoopData = $roleList; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <option value="<?php echo e($r->value); ?>"><?php echo e($r->label()); ?></option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>
                        </div>
                        <button type="submit" class="rounded-lg bg-stone-900 px-3.5 py-1.5 text-sm font-medium text-white hover:bg-stone-800">
                            + Simpan
                        </button>
                    </div>
                </form>
            </section>
        <?php endif; ?>

        <section class="rounded-xl border border-stone-200 bg-white p-5 space-y-4">
            <h2 class="text-base font-semibold text-stone-900">Daftar Tugas Periode Ini</h2>

            <?php if($tugasList->isEmpty()): ?>
                <p class="text-sm text-stone-500">Belum ada tugas untuk role Anda.</p>
            <?php else: ?>
                <div class="divide-y divide-stone-200">
                    <?php $__currentLoopData = $tugasList; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $baris): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <?php
                            /** @var \App\Models\Tugas $t */
                            $t = $baris['tugas'];
                            $selesai = $baris['sudah_selesai'];
                            /** @var ?\App\Models\IsianTugas $isian */
                            $isian = $baris['isian_terbaru'];
                        ?>
                        <div class="py-3 flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <div class="font-medium text-stone-900"><?php echo e($t->judul); ?></div>
                                <div class="text-xs text-stone-500">
                                    Frekuensi: <span class="font-mono"><?php echo e($t->frekuensi->value); ?></span> ·
                                    Target: <span class="font-mono"><?php echo e($t->role_target); ?></span>
                                    <?php if($selesai && $isian !== null): ?>
                                        · Selesai oleh <?php echo e($isian->pegawai->nama); ?> (<?php echo e($isian->updated_at?->timezone('Asia/Jakarta')->format('d/m H:i')); ?> WIB)
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="flex items-center gap-2">
                                <?php if($selesai): ?>
                                    <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-800">Selesai</span>
                                <?php else: ?>
                                    <form method="POST" action="<?php echo e(route('checklist.tugas.centang', $t)); ?>">
                                        <?php echo csrf_field(); ?>
                                        <button type="submit" class="rounded-lg bg-stone-900 px-3 py-1.5 text-xs font-medium text-white hover:bg-stone-800">
                                            Centang Selesai
                                        </button>
                                    </form>
                                <?php endif; ?>

                                <?php if($pengguna->role->value === 'owner'): ?>
                                    <form method="POST" action="<?php echo e(route('checklist.tugas.destroy', $t)); ?>">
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

        <?php if($pengguna->role->value === 'owner'): ?>
            <section class="rounded-xl border border-stone-200 bg-white p-5 space-y-3">
                <h2 class="text-base font-semibold text-stone-900">Rekap Pengerjaan Tugas</h2>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-stone-200 text-xs">
                        <thead class="bg-stone-50 text-left uppercase text-stone-500">
                            <tr>
                                <th class="px-3 py-2">Tanggal</th>
                                <th class="px-3 py-2">Tugas</th>
                                <th class="px-3 py-2">Pegawai</th>
                                <th class="px-3 py-2">Waktu Catat (WIB)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-200">
                            <?php $__empty_1 = true; $__currentLoopData = $rekapIsian; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                <tr>
                                    <td class="px-3 py-2 font-mono"><?php echo e($r->tanggal->toDateString()); ?></td>
                                    <td class="px-3 py-2 font-medium"><?php echo e($r->tugas->judul); ?></td>
                                    <td class="px-3 py-2"><?php echo e($r->pegawai->nama); ?></td>
                                    <td class="px-3 py-2 font-mono"><?php echo e($r->updated_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i')); ?> WIB</td>
                                </tr>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                <tr>
                                    <td colspan="4" class="px-3 py-4 text-center text-stone-500">Belum ada pengerjaan tugas tercatat.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php endif; ?>

        <section class="rounded-xl border border-stone-200 bg-white p-5 space-y-5">
            <h2 class="text-base font-semibold text-stone-900">Laporan Kerusakan Fasilitas</h2>

            <form method="POST" action="<?php echo e(route('checklist.kerusakan.store')); ?>" class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                <?php echo csrf_field(); ?>
                <div>
                    <label class="block text-xs text-stone-600 mb-1">Fasilitas</label>
                    <input name="fasilitas" type="text" required placeholder="contoh: AC Lantai 1" class="w-full rounded-lg border border-stone-300 px-3 py-1.5 text-sm">
                </div>
                <div>
                    <label class="block text-xs text-stone-600 mb-1">Deskripsi Kerusakan</label>
                    <input name="deskripsi" type="text" required placeholder="Keterangan singkat" class="w-full rounded-lg border border-stone-300 px-3 py-1.5 text-sm">
                </div>
                <div>
                    <button type="submit" class="w-full rounded-lg bg-stone-900 px-4 py-1.5 text-sm font-medium text-white hover:bg-stone-800">
                        Kirim Laporan Kerusakan
                    </button>
                </div>
            </form>

            <div class="divide-y divide-stone-200">
                <?php $__currentLoopData = $laporanKerusakan; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $lap): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <div class="py-3 flex flex-wrap items-center justify-between gap-3 text-sm">
                        <div>
                            <div class="font-medium text-stone-900"><?php echo e($lap->fasilitas); ?></div>
                            <div class="text-xs text-stone-600"><?php echo e($lap->deskripsi); ?></div>
                            <div class="text-[11px] text-stone-400">
                                Pelapor: <?php echo e($lap->pelapor->nama); ?> · <?php echo e($lap->created_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i')); ?> WIB
                            </div>
                        </div>

                        <div class="flex items-center gap-2">
                            <?php if($pengguna->role->value === 'owner'): ?>
                                <form method="POST" action="<?php echo e(route('checklist.kerusakan.status', $lap)); ?>" class="flex items-center gap-1.5">
                                    <?php echo csrf_field(); ?>
                                    <?php echo method_field('PATCH'); ?>
                                    <select name="status" class="rounded-lg border border-stone-300 bg-white px-2.5 py-1 text-xs">
                                        <?php $__currentLoopData = $statusKerusakanList; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $st): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <option value="<?php echo e($st->value); ?>" <?php if($lap->status === $st): echo 'selected'; endif; ?>><?php echo e(ucfirst($st->value)); ?></option>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </select>
                                    <button type="submit" class="rounded-md border border-stone-300 px-2.5 py-1 text-xs font-medium text-stone-700 hover:bg-stone-100">
                                        Ubah Status
                                    </button>
                                </form>
                            <?php else: ?>
                                <span class="rounded-full bg-stone-100 px-2.5 py-0.5 text-xs font-medium text-stone-700">
                                    <?php echo e(ucfirst($lap->status->value)); ?>

                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
        </section>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/html/tugas3/menu-teras/resources/views/checklist/index.blade.php ENDPATH**/ ?>