<?php $__env->startSection('title', 'Pengaturan Telegram — ' . config('app.name', 'Menu Teras')); ?>

<?php $__env->startSection('content'); ?>
    <div class="max-w-xl mx-auto space-y-6">
        <div>
            <h1 class="text-xl font-semibold text-stone-900">Pengaturan Notifikasi Telegram</h1>
            <p class="text-sm text-stone-600">Atur token bot Telegram dan chat ID 4 grup operasional.</p>
        </div>

        <form method="POST" action="<?php echo e(route('pengaturan.update')); ?>" class="rounded-xl border border-stone-200 bg-white p-6 space-y-4">
            <?php echo csrf_field(); ?>
            <?php echo method_field('PUT'); ?>

            <div>
                <label for="token_telegram" class="block text-sm font-medium text-stone-700 mb-1">
                    Token Bot Telegram
                </label>
                <?php if($punyaToken): ?>
                    <p class="mb-1.5 text-xs text-stone-500">
                        Token tersimpan: <span class="font-mono font-semibold text-stone-800"><?php echo e($tokenTersamar); ?></span>
                    </p>
                <?php endif; ?>
                <input
                    id="token_telegram"
                    name="token_telegram"
                    type="password"
                    autocomplete="off"
                    placeholder="<?php echo e($punyaToken ? 'Kosongkan jika tidak mengubah token' : 'Masukkan token bot Telegram'); ?>"
                    class="w-full rounded-lg border border-stone-300 px-3.5 py-2 text-sm font-mono"
                >
                <?php $__errorArgs = ['token_telegram'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                    <p class="mt-1 text-xs text-rose-600"><?php echo e($message); ?></p>
                <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="telegram_chat_id_barista" class="block text-xs font-medium text-stone-700 mb-1">Chat ID Grup Barista</label>
                    <input id="telegram_chat_id_barista" name="telegram_chat_id_barista" type="text"
                           value="<?php echo e(old('telegram_chat_id_barista', $chatIds['barista'])); ?>"
                           class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm font-mono">
                </div>
                <div>
                    <label for="telegram_chat_id_kitchen" class="block text-xs font-medium text-stone-700 mb-1">Chat ID Grup Kitchen</label>
                    <input id="telegram_chat_id_kitchen" name="telegram_chat_id_kitchen" type="text"
                           value="<?php echo e(old('telegram_chat_id_kitchen', $chatIds['kitchen'])); ?>"
                           class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm font-mono">
                </div>
                <div>
                    <label for="telegram_chat_id_pramusaji" class="block text-xs font-medium text-stone-700 mb-1">Chat ID Grup Pramusaji</label>
                    <input id="telegram_chat_id_pramusaji" name="telegram_chat_id_pramusaji" type="text"
                           value="<?php echo e(old('telegram_chat_id_pramusaji', $chatIds['pramusaji'])); ?>"
                           class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm font-mono">
                </div>
                <div>
                    <label for="telegram_chat_id_pengingat" class="block text-xs font-medium text-stone-700 mb-1">Chat ID Grup Pengingat</label>
                    <input id="telegram_chat_id_pengingat" name="telegram_chat_id_pengingat" type="text"
                           value="<?php echo e(old('telegram_chat_id_pengingat', $chatIds['pengingat'])); ?>"
                           class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm font-mono">
                </div>
            </div>

            <div class="pt-2">
                <button type="submit" class="w-full rounded-lg bg-stone-900 px-4 py-2.5 text-sm font-medium text-white hover:bg-stone-800">
                    Simpan Pengaturan Telegram
                </button>
            </div>
        </form>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/html/tugas3/menu-teras/resources/views/pengaturan/index.blade.php ENDPATH**/ ?>