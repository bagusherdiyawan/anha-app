<?php $__env->startSection('content'); ?>
<?php
    $formatDate = function ($value) {
        if (! $value) {
            return '-';
        }

        try {
            return \Illuminate\Support\Carbon::parse($value)->format('d M Y H:i');
        } catch (\Throwable) {
            return $value;
        }
    };
    $statusLabels = $statusOptions ?? [
        'submitted' => 'Baru',
        'read' => 'Dibaca',
        'replied' => 'Dibalas',
    ];
    $categoryLabels = $categoryOptions ?? [
        'product' => 'Produk',
        'service' => 'Layanan',
        'delivery' => 'Pengiriman',
        'app' => 'Aplikasi',
        'other' => 'Lainnya',
    ];
?>

<div class="space-y-5 p-4 md:p-6">
    <div>
        <h2 class="flex items-center gap-2 text-2xl font-bold tracking-tight">
            <i data-lucide="message-square-more" class="h-6 w-6 text-primary"></i>
            Kritik & Saran
        </h2>
        <p class="text-sm text-muted-foreground">Pantau dan tanggapi masukan dari pelanggan.</p>
    </div>

    <?php echo $__env->make('partials.alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <form method="get" class="card flex flex-col gap-3 p-4 md:flex-row md:items-end">
        <div class="flex-1 space-y-1.5">
            <label for="q" class="text-sm font-medium">Cari</label>
            <div class="relative">
                <i data-lucide="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground"></i>
                <input id="q" name="q" class="form-input pl-9" value="<?php echo e(request('q')); ?>" placeholder="Cari pelanggan atau pesan...">
            </div>
        </div>
        <div class="space-y-1.5">
            <label for="status" class="text-sm font-medium">Status</label>
            <select id="status" name="status" class="form-input min-w-44">
                <option value="all">Semua</option>
                <?php $__currentLoopData = $statusLabels; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($value); ?>" <?php if(request('status') === $value): echo 'selected'; endif; ?>><?php echo e($label); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
        </div>
        <div class="space-y-1.5">
            <label for="category" class="text-sm font-medium">Kategori</label>
            <select id="category" name="category" class="form-input min-w-44">
                <option value="all">Semua</option>
                <?php $__currentLoopData = $categoryLabels; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($value); ?>" <?php if(request('category') === $value): echo 'selected'; endif; ?>><?php echo e($label); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
        </div>
        <button class="btn btn-outline" type="submit">
            <i data-lucide="sliders-horizontal" class="h-4 w-4"></i>
            Terapkan
        </button>
    </form>

    <section class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="table-header">
                    <tr>
                        <th class="px-4 py-3 text-left font-medium">Tanggal</th>
                        <th class="px-4 py-3 text-left font-medium">Pelanggan</th>
                        <th class="px-4 py-3 text-left font-medium">Kategori</th>
                        <th class="px-4 py-3 text-left font-medium">Pesan</th>
                        <th class="px-4 py-3 text-left font-medium">Status</th>
                        <th class="px-4 py-3 text-right font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $rows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <?php
                            $category = data_get($row, 'category');
                            $status = data_get($row, 'status');
                        ?>
                        <tr class="border-t border-border">
                            <td class="px-4 py-3 align-top"><?php echo e($formatDate(data_get($row, 'created_at'))); ?></td>
                            <td class="px-4 py-3 align-top"><?php echo e(data_get($row, 'user.name', '-')); ?></td>
                            <td class="px-4 py-3 align-top">
                                <span class="badge badge-secondary"><?php echo e($categoryLabels[$category] ?? $category ?? '-'); ?></span>
                            </td>
                            <td class="max-w-xs px-4 py-3 align-top">
                                <span class="line-clamp-3"><?php echo e(data_get($row, 'message', '-')); ?></span>
                            </td>
                            <td class="px-4 py-3 align-top">
                                <span class="badge badge-secondary"><?php echo e($statusLabels[$status] ?? $status ?? '-'); ?></span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex flex-wrap justify-end gap-2">
                                    <a href="<?php echo e(route('feedbacks.show', data_get($row, 'id'))); ?>" class="btn btn-outline px-2 py-1 text-xs">
                                        <i data-lucide="eye" class="h-3.5 w-3.5"></i>
                                        Detail
                                    </a>
                                    <form method="post" action="<?php echo e(route('feedbacks.reply', data_get($row, 'id'))); ?>" class="flex gap-2">
                                        <?php echo csrf_field(); ?>
                                        <input name="content" class="form-input h-8 w-44" placeholder="Balas..." value="">
                                        <button class="btn btn-primary px-2 py-1 text-xs" type="submit">
                                            <i data-lucide="send" class="h-3.5 w-3.5"></i>
                                            Kirim
                                        </button>
                                    </form>
                                    <form method="post" action="<?php echo e(route('feedbacks.destroy', data_get($row, 'id'))); ?>" data-confirm="Hapus kritik dan saran ini?">
                                        <?php echo csrf_field(); ?>
                                        <?php echo method_field('DELETE'); ?>
                                        <button class="btn btn-danger px-2 py-1 text-xs" type="submit">
                                            <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr>
                            <td colspan="6" class="h-32 px-4 text-center text-muted-foreground">Belum ada kritik dan saran.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <?php echo $__env->make('partials.pagination', ['meta' => $meta], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.dashboard', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /Users/apphome/Documents/ANHA/ANHA/anha-laravel-app/resources/views/admin/program/feedbacks/index.blade.php ENDPATH**/ ?>