<?php $__env->startSection('title', 'Log Aktivitas & Troubleshooting — ' . config('app.name', 'Menu Teras')); ?>

<?php $__env->startSection('content'); ?>
    <div class="space-y-8">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-xl font-semibold text-stone-900">Log Aktivitas & Penanganan Pesanan Nyangkut</h1>
                <p class="text-sm text-stone-600">Audit seluruh kejadian sistem (append-only) dan penanganan pesanan yang tiketnya tertahan.</p>
            </div>

            <form method="POST" action="<?php echo e(route('log.ambang')); ?>" class="flex items-center gap-2">
                <?php echo csrf_field(); ?>
                <?php echo method_field('PUT'); ?>
                <label for="ambang_pesanan_nyangkut" class="text-xs font-medium text-stone-600">Ambang Nyangkut (mnt)</label>
                <input id="ambang_pesanan_nyangkut" name="ambang_pesanan_nyangkut" type="number" min="1" max="1440"
                       value="<?php echo e(old('ambang_pesanan_nyangkut', $ambangNyangkut)); ?>" required
                       class="w-20 rounded-lg border border-stone-300 bg-white px-2.5 py-1.5 text-sm">
                <button type="submit" class="rounded-lg bg-stone-900 px-3 py-1.5 text-xs font-medium text-white hover:bg-stone-800">
                    Simpan
                </button>
            </form>
        </div>

        <?php if($errors->any()): ?>
            <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 space-y-1">
                <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $err): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <div><?php echo e($err); ?></div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
        <?php endif; ?>

        <section class="rounded-xl border border-stone-200 bg-white p-5 space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-semibold text-stone-900">
                    Troubleshooting: Pesanan Nyangkut (&gt; <?php echo e($ambangNyangkut); ?> menit)
                </h2>
                <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800">
                    <?php echo e($pesananNyangkut->count()); ?> pesanan
                </span>
            </div>

            <?php if($pesananNyangkut->isEmpty()): ?>
                <p class="text-sm text-stone-500">Tidak ada pesanan yang tiketnya tertahan melewati ambang waktu.</p>
            <?php else: ?>
                <div class="divide-y divide-stone-200">
                    <?php $__currentLoopData = $pesananNyangkut; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $pesanan): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <div class="py-4 space-y-3">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <span class="font-mono text-sm font-bold text-stone-900"><?php echo e($pesanan->nomor_pesanan); ?></span>
                                        <span class="rounded-full bg-stone-100 px-2 py-0.5 text-xs text-stone-700">Meja <?php echo e($pesanan->meja->nomor); ?></span>
                                        <span class="text-xs text-stone-500"><?php echo e($pesanan->nama_pemesan); ?></span>
                                    </div>
                                    <div class="mt-2 space-y-1 text-xs">
                                        <?php $__currentLoopData = $pesanan->tiket; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $tiket): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <?php
                                                $notif = $tiket->notifikasiTelegram->sortByDesc('id')->first();
                                            ?>
                                            <div class="flex flex-wrap items-center gap-2 text-stone-700">
                                                <span class="font-semibold uppercase"><?php echo e($tiket->stasiun->value); ?></span>
                                                <span class="rounded bg-amber-100 px-1.5 py-0.5 font-medium text-amber-900"><?php echo e($tiket->status->value); ?></span>
                                                <span class="text-stone-400">|</span>
                                                <span class="text-stone-500">
                                                    Telegram:
                                                    <?php if($notif !== null): ?>
                                                        <span class="rounded px-1.5 py-0.5 font-medium <?php echo e($notif->status_kirim->value === 'terkirim' ? 'bg-emerald-100 text-emerald-800' : ($notif->status_kirim->value === 'gagal' ? 'bg-rose-100 text-rose-800' : 'bg-stone-100 text-stone-700')); ?>">
                                                            <?php echo e($notif->grup->value); ?>: <?php echo e($notif->status_kirim->value); ?> (<?php echo e($notif->percobaan); ?>x)
                                                        </span>
                                                    <?php else: ?>
                                                        belum ada notifikasi
                                                    <?php endif; ?>
                                                </span>
                                            </div>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="<?php echo e(route('log.timeline', $pesanan)); ?>"
                                       class="rounded-lg border border-stone-300 px-3 py-1.5 text-xs font-medium text-stone-700 hover:bg-stone-100">
                                        Timeline
                                    </a>

                                    <form method="POST" action="<?php echo e(route('log.void', $pesanan)); ?>" class="inline-flex items-center gap-1.5">
                                        <?php echo csrf_field(); ?>
                                        <input name="alasan" type="text" required placeholder="Alasan void wajib"
                                               class="w-44 rounded-lg border border-stone-300 px-2.5 py-1.5 text-xs">
                                        <button type="submit"
                                                class="rounded-lg bg-rose-700 px-3 py-1.5 text-xs font-medium text-white hover:bg-rose-800">
                                            Batalkan (Void)
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="rounded-xl border border-stone-200 bg-white p-5 space-y-4">
            <h2 class="text-base font-semibold text-stone-900">Filter Log Aktivitas</h2>

            <form method="GET" action="<?php echo e(route('log.index')); ?>" class="grid grid-cols-1 sm:grid-cols-6 gap-3 items-end">
                <div>
                    <label class="block text-xs text-stone-600 mb-1">Nomor Pesanan</label>
                    <input name="nomor_pesanan" type="text" value="<?php echo e($filter['nomor_pesanan']); ?>" placeholder="ORD-0101"
                           class="w-full rounded-lg border border-stone-300 px-3 py-1.5 text-sm font-mono">
                </div>
                <div>
                    <label class="block text-xs text-stone-600 mb-1">Pelaku</label>
                    <input name="pelaku" type="text" value="<?php echo e($filter['pelaku']); ?>" placeholder="nama / username"
                           class="w-full rounded-lg border border-stone-300 px-3 py-1.5 text-sm">
                </div>
                <div>
                    <label class="block text-xs text-stone-600 mb-1">Aksi</label>
                    <select name="aksi" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-1.5 text-sm">
                        <option value="">Semua Aksi</option>
                        <?php $__currentLoopData = $daftarAksi; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $opsiAksi): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($opsiAksi); ?>" <?php if($filter['aksi'] === $opsiAksi): echo 'selected'; endif; ?>><?php echo e($opsiAksi); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>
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
                <div class="flex gap-2">
                    <button type="submit" class="flex-1 rounded-lg bg-stone-900 px-3 py-1.5 text-sm font-medium text-white hover:bg-stone-800">
                        Filter
                    </button>
                    <a href="<?php echo e(route('log.index')); ?>" class="rounded-lg border border-stone-300 px-3 py-1.5 text-sm text-stone-700 hover:bg-stone-100">
                        Reset
                    </a>
                </div>
            </form>

            <?php if($pesananCocok->isNotEmpty()): ?>
                <div class="flex flex-wrap items-center gap-2 pt-1 text-xs">
                    <span class="text-stone-500">Lihat timeline pesanan:</span>
                    <?php $__currentLoopData = $pesananCocok; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <a href="<?php echo e(route('log.timeline', $p)); ?>"
                           class="rounded-md border border-stone-300 bg-stone-50 px-2.5 py-1 font-mono font-semibold text-stone-800 hover:bg-stone-100">
                            <?php echo e($p->nomor_pesanan); ?>

                        </a>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
            <?php endif; ?>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-stone-200 text-sm">
                    <thead class="bg-stone-50 text-left text-xs font-medium uppercase text-stone-500">
                        <tr>
                            <th class="px-3 py-2.5">Waktu (WIB)</th>
                            <th class="px-3 py-2.5">Pelaku</th>
                            <th class="px-3 py-2.5">Aksi</th>
                            <th class="px-3 py-2.5">Entitas</th>
                            <th class="px-3 py-2.5">Detail</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-200">
                        <?php $__empty_1 = true; $__currentLoopData = $logList; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $log): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <tr>
                                <td class="px-3 py-2.5 font-mono text-xs whitespace-nowrap">
                                    <?php echo e($log->waktu->timezone('Asia/Jakarta')->format('d/m/Y H:i:s')); ?> WIB
                                </td>
                                <td class="px-3 py-2.5">
                                    <?php echo e($log->pengguna?->nama ?? 'Pelanggan / Sistem'); ?>

                                    <?php if($log->pengguna): ?>
                                        <span class="text-xs text-stone-400">(<?php echo e($log->pengguna->role->value); ?>)</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-3 py-2.5 font-mono text-xs font-semibold text-stone-900"><?php echo e($log->aksi); ?></td>
                                <td class="px-3 py-2.5 text-xs text-stone-600"><?php echo e($log->entitas); ?> #<?php echo e($log->entitas_id ?? '-'); ?></td>
                                <td class="px-3 py-2.5 font-mono text-xs text-stone-600">
                                    <?php echo e(json_encode($log->detail, JSON_UNESCAPED_UNICODE)); ?>

                                </td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <tr>
                                <td colspan="5" class="px-3 py-6 text-center text-sm text-stone-500">
                                    Tidak ada catatan log untuk filter ini.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/html/tugas3/menu-teras/resources/views/log/index.blade.php ENDPATH**/ ?>