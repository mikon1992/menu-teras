<?php $__env->startSection('title', 'Beri Masukan — ' . config('app.name', 'Menu Teras')); ?>

<?php $__env->startSection('content'); ?>
    <?php if($pesanan === null): ?>
        <section class="py-10 text-center space-y-3">
            <div class="inline-flex h-12 w-12 items-center justify-center rounded-full bg-rose-100 text-rose-700 font-semibold">
                !
            </div>
            <h1 class="text-lg font-semibold text-stone-900">Pesanan tidak ditemukan</h1>
            <p class="text-sm text-stone-600">
                Nomor pesanan yang Anda buka tidak valid atau sudah dibatalkan.
            </p>
        </section>
    <?php else: ?>
        <div class="space-y-6">
            <div class="rounded-xl bg-stone-100 px-4 py-3 space-y-1">
                <div class="text-xs text-stone-500">Masukan untuk Pesanan</div>
                <div class="flex items-center justify-between">
                    <span class="font-mono text-base font-bold text-stone-900"><?php echo e($pesanan->nomor_pesanan); ?></span>
                    <span class="text-xs font-medium text-stone-600">Meja <?php echo e($pesanan->meja->nomor); ?></span>
                </div>
            </div>

            <?php if($errors->any()): ?>
                <div class="rounded-lg border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs text-rose-800 space-y-1">
                    <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $err): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <div><?php echo e($err); ?></div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
            <?php endif; ?>

            <?php if($itemDiantar->isEmpty()): ?>
                <div class="rounded-xl border border-stone-200 bg-white p-6 text-center text-sm text-stone-600">
                    Belum ada item pada pesanan ini yang sudah diantar ke meja.
                </div>
            <?php else: ?>
                <div class="space-y-4">
                    <?php $__currentLoopData = $itemDiantar; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <div class="rounded-xl border border-stone-200 bg-white p-4 space-y-3">
                            <div>
                                <div class="font-medium text-stone-900">
                                    <?php echo e($item->nama_item); ?>

                                    <?php if($item->nama_varian): ?>
                                        <span class="text-stone-500">(<?php echo e($item->nama_varian); ?>)</span>
                                    <?php endif; ?>
                                </div>
                                <div class="text-xs text-stone-500"><?php echo e($item->jumlah); ?>x</div>
                            </div>

                            <?php if($item->ulasan !== null): ?>
                                <div class="rounded-lg bg-emerald-50 border border-emerald-200 p-3 space-y-1 text-xs text-emerald-900">
                                    <div class="font-semibold">Sudah diulas · Rating <?php echo e($item->ulasan->rating); ?>/5</div>
                                    <?php if($item->ulasan->komentar): ?>
                                        <div>"<?php echo e($item->ulasan->komentar); ?>"</div>
                                    <?php endif; ?>
                                </div>
                            <?php else: ?>
                                <form method="POST" action="<?php echo e(route('publik.masukan.store')); ?>" class="space-y-3">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="nomor_pesanan" value="<?php echo e($pesanan->nomor_pesanan); ?>">
                                    <input type="hidden" name="item_pesanan_id" value="<?php echo e($item->id); ?>">

                                    <div>
                                        <label class="block text-xs font-medium text-stone-700 mb-1">Rating (1 - 5)</label>
                                        <select name="rating" required class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm">
                                            <option value="5">5 — Sangat Puas</option>
                                            <option value="4">4 — Puas</option>
                                            <option value="3">3 — Cukup</option>
                                            <option value="2">2 — Kurang</option>
                                            <option value="1">1 — Sangat Kurang</option>
                                        </select>
                                    </div>

                                    <div>
                                        <label class="block text-xs font-medium text-stone-700 mb-1">Komentar (Opsional)</label>
                                        <textarea name="komentar" rows="2" placeholder="Tulis masukan Anda..."
                                                  class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm"></textarea>
                                    </div>

                                    <button type="submit" class="w-full rounded-lg bg-stone-900 px-4 py-2 text-sm font-medium text-white hover:bg-stone-800">
                                        Kirim Ulasan
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.publik', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/html/tugas3/menu-teras/resources/views/publik/masukan.blade.php ENDPATH**/ ?>