<?php $__env->startSection('content'); ?>
    <?php
        $action = $mode === 'create' ? route('categories.store') : route('categories.update', $id);
        $fieldValue = fn($name, $default = '') => old($name, data_get($item, $name, $default));
        $truthy = function ($value) {
            if (is_string($value)) {
                return in_array(strtolower($value), ['1', 'true', 'active', 'aktif', 'yes', 'ya'], true);
            }

            return in_array($value, [true, 1], true);
        };
    ?>

    <div class="min-h-screen p-4 md:p-6">
        <div class="mx-auto max-w-4xl space-y-4">
            <a href="<?php echo e(route('categories.index')); ?>" class="btn btn-ghost">
                <i data-lucide="arrow-left" class="h-4 w-4"></i>
                Kembali ke daftar kategori
            </a>

            <?php echo $__env->make('partials.alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

            <section class="card">
                <div class="border-b border-border p-6">
                    <h2 class="flex items-center gap-2 text-xl font-semibold">
                        <i data-lucide="<?php echo e($mode === 'create' ? 'plus' : 'pencil'); ?>" class="h-5 w-5 text-primary"></i>
                        <?php echo e($title); ?>

                    </h2>
                    <p class="text-sm text-muted-foreground">Atur nama, kode, deskripsi, status, dan foto kategori.</p>
                </div>

                <form method="post" action="<?php echo e($action); ?>" enctype="multipart/form-data" class="space-y-5 p-6"
                    data-loading-label="Menyimpan...">
                    <?php echo csrf_field(); ?>
                    <?php if($mode === 'edit'): ?>
                        <?php echo method_field('PUT'); ?>
                    <?php endif; ?>

                    <div class="grid gap-4 md:grid-cols-2">
                        <div class="space-y-1.5">
                            <label for="kode" class="text-sm font-medium">Kode</label>
                            <input id="kode" name="kode" type="text" class="form-input"
                                value="<?php echo e($fieldValue('kode')); ?>">
                            <?php $__errorArgs = ['kode'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                <p class="text-xs text-destructive"><?php echo e($message); ?></p>
                            <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        </div>

                        <div class="space-y-1.5">
                            <label for="nama" class="text-sm font-medium">Nama</label>
                            <input id="nama" name="nama" type="text" class="form-input"
                                value="<?php echo e($fieldValue('nama')); ?>">
                            <?php $__errorArgs = ['nama'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                <p class="text-xs text-destructive"><?php echo e($message); ?></p>
                            <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        </div>

                        <div class="md:col-span-2 space-y-1.5">
                            <label for="deskripsi" class="text-sm font-medium">Deskripsi</label>
                            <textarea id="deskripsi" name="deskripsi" class="form-textarea" rows="4"><?php echo e($fieldValue('deskripsi')); ?></textarea>
                            <?php $__errorArgs = ['deskripsi'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                <p class="text-xs text-destructive"><?php echo e($message); ?></p>
                            <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        </div>

                        <div class="space-y-1.5">
                            <label class="flex items-center justify-between rounded-lg border border-border px-3 py-2">
                                <span class="text-sm font-medium">Tampilkan di landing</span>
                                <input type="checkbox" name="landing" value="1"
                                    class="h-4 w-4 rounded border-input text-primary" <?php if($truthy($fieldValue('landing', false))): echo 'checked'; endif; ?>>
                            </label>
                            <?php $__errorArgs = ['landing'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                <p class="text-xs text-destructive"><?php echo e($message); ?></p>
                            <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        </div>

                        <div class="space-y-1.5">
                            <label class="flex items-center justify-between rounded-lg border border-border px-3 py-2">
                                <span class="text-sm font-medium">Aktif</span>
                                <input type="checkbox" name="status_active" value="1"
                                    class="h-4 w-4 rounded border-input text-primary" <?php if($truthy($fieldValue('status_active', true))): echo 'checked'; endif; ?>>
                            </label>
                            <?php $__errorArgs = ['status_active'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                <p class="text-xs text-destructive"><?php echo e($message); ?></p>
                            <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                        </div>

                        <div class="md:col-span-2 space-y-1.5">
                            <label for="foto" class="flex items-center gap-2 text-sm font-medium">
                                <i data-lucide="upload" class="h-4 w-4 text-muted-foreground"></i>
                                Foto kategori
                            </label>
                            <input id="foto" name="foto" type="file" accept="image/*"
                                class="form-input h-auto py-2" data-webp data-preview-target="#preview-foto">
                            <div id="preview-foto" class="mt-3 flex flex-wrap gap-3">
                                <?php $__currentLoopData = $photos; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $photo): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <img src="<?php echo e($photo); ?>" alt=""
                                        class="h-20 w-20 rounded-lg border border-border object-cover">
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </div>
                            <?php $__errorArgs = ['foto'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                                <p class="text-xs text-destructive"><?php echo e($message); ?></p>
                            <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                            <p class="text-xs text-muted-foreground">Format gambar jpeg,png,jpg,webp dan ukuran maximum 2mb</p>
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 border-t border-border pt-5">
                        <a href="<?php echo e(route('categories.index')); ?>" class="btn btn-outline">
                            <i data-lucide="x" class="h-4 w-4"></i>
                            Batal
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i data-lucide="save" class="h-4 w-4"></i>
                            Simpan
                        </button>
                    </div>
                </form>
            </section>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.dashboard', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /Users/apphome/Documents/ANHA/ANHA/anha-laravel-app/resources/views/admin/catalog/categories/form.blade.php ENDPATH**/ ?>