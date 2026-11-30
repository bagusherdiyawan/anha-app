<?php $__env->startSection('content'); ?>
<?php
    $api = app(\App\Services\ApiClient::class);
    $truthy = function ($value) {
        if (is_string($value)) {
            return in_array(strtolower($value), ['1', 'true', 'active', 'aktif', 'yes', 'ya'], true);
        }

        return in_array($value, [true, 1], true);
    };
    $rewardTypeLabels = [
        'voucher_discount' => 'Voucher Diskon',
        'direct_discount' => 'Diskon Langsung',
        'physical_item' => 'Barang Fisik',
    ];
?>

<div class="space-y-5 p-4 md:p-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="flex items-center gap-2 text-2xl font-bold tracking-tight">
                <i data-lucide="circle-dollar-sign" class="h-6 w-6 text-primary"></i>
                Program Reward
            </h2>
            <p class="text-sm text-muted-foreground">Kelola program reward loyalitas pelanggan.</p>
        </div>
        <a href="<?php echo e(route('rewards.create')); ?>" class="btn btn-primary">
            <i data-lucide="plus" class="h-4 w-4"></i>
            Tambah Reward
        </a>
    </div>

    <?php echo $__env->make('partials.alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <form method="get" class="card flex flex-wrap items-end gap-3 p-4">
        <div class="w-full space-y-1.5 sm:w-64">
            <label for="q" class="text-sm font-medium">Cari</label>
            <div class="relative">
                <i data-lucide="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground"></i>
                <input id="q" name="q" class="form-input pl-9" value="<?php echo e(request('q')); ?>" placeholder="Cari nama reward...">
            </div>
        </div>
        <div class="w-full space-y-1.5 sm:w-44">
            <label for="type" class="text-sm font-medium">Tipe</label>
            <select id="type" name="type" class="form-input">
                <option value="all">Semua</option>
                <option value="voucher_discount" <?php if(request('type') === 'voucher_discount'): echo 'selected'; endif; ?>>Voucher Diskon</option>
                <option value="direct_discount" <?php if(request('type') === 'direct_discount'): echo 'selected'; endif; ?>>Diskon Langsung</option>
                <option value="physical_item" <?php if(request('type') === 'physical_item'): echo 'selected'; endif; ?>>Barang Fisik</option>
            </select>
        </div>
        <div class="w-full space-y-1.5 sm:w-32">
            <label for="limit" class="text-sm font-medium">Limit</label>
            <select id="limit" name="limit" class="form-input">
                <?php $__currentLoopData = ['20' => '20', '10' => '10', '50' => '50', '100' => '100']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($value); ?>" <?php if(request('limit', '20') === $value): echo 'selected'; endif; ?>><?php echo e($label); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
        </div>
        <button class="btn btn-outline w-full sm:w-auto" type="submit">
            <i data-lucide="sliders-horizontal" class="h-4 w-4"></i>
            Terapkan
        </button>
    </form>

    <section class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="table-header">
                    <tr>
                        <th class="px-4 py-3 text-left font-medium">Reward</th>
                        <th class="px-4 py-3 text-left font-medium">Tipe</th>
                        <th class="px-4 py-3 text-left font-medium">Poin</th>
                        <th class="px-4 py-3 text-left font-medium">Stok</th>
                        <th class="px-4 py-3 text-left font-medium">Status</th>
                        <th class="px-4 py-3 text-right font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $rows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <?php
                            $image = $api->firstAssetUrl(data_get($row, 'image_url'));
                            $isActive = $truthy(data_get($row, 'is_active'));
                            $type = data_get($row, 'type');
                        ?>
                        <tr class="border-t border-border">
                            <td class="px-4 py-3 align-middle">
                                <div class="flex items-center gap-3">
                                    <?php if($image): ?>
                                        <img src="<?php echo e($image); ?>" alt="" class="h-11 w-11 rounded-md border border-border object-cover">
                                    <?php else: ?>
                                        <span class="flex h-11 w-11 items-center justify-center rounded-md border border-border bg-muted text-xs text-muted-foreground">No Img</span>
                                    <?php endif; ?>
                                    <span><?php echo e(data_get($row, 'name', '-')); ?></span>
                                </div>
                            </td>
                            <td class="px-4 py-3 align-middle">
                                <span class="badge badge-secondary"><?php echo e($rewardTypeLabels[$type] ?? $type ?? '-'); ?></span>
                            </td>
                            <td class="px-4 py-3 align-middle"><?php echo e(data_get($row, 'points_required', '-')); ?></td>
                            <td class="px-4 py-3 align-middle"><?php echo e(data_get($row, 'stock', '-')); ?></td>
                            <td class="px-4 py-3 align-middle">
                                <span class="inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-xs font-semibold <?php echo e($isActive ? 'bg-emerald-500/10 text-emerald-700' : 'bg-muted text-muted-foreground'); ?>">
                                    <i data-lucide="<?php echo e($isActive ? 'check-circle-2' : 'x-circle'); ?>" class="h-3.5 w-3.5"></i>
                                    <?php echo e($isActive ? 'Aktif' : 'Nonaktif'); ?>

                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex flex-wrap justify-end gap-2">
                                    <form method="post" action="<?php echo e(route('rewards.toggle', data_get($row, 'id'))); ?>" data-confirm="Ubah status reward ini?">
                                        <?php echo csrf_field(); ?>
                                        <?php echo method_field('PATCH'); ?>
                                        <button class="btn btn-outline px-2 py-1 text-xs" type="submit">
                                            <i data-lucide="power" class="h-3.5 w-3.5"></i>
                                            Toggle
                                        </button>
                                    </form>
                                    <a href="<?php echo e(route('rewards.edit', data_get($row, 'id'))); ?>" class="btn btn-outline px-2 py-1 text-xs">
                                        <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                                        Edit
                                    </a>
                                    <form method="post" action="<?php echo e(route('rewards.destroy', data_get($row, 'id'))); ?>" data-confirm="Hapus reward ini?">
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
                            <td colspan="6" class="h-32 px-4 text-center text-muted-foreground">Belum ada reward.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <?php echo $__env->make('partials.pagination', ['meta' => $meta], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.dashboard', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /Users/apphome/Documents/ANHA/ANHA/anha-laravel-app/resources/views/admin/program/rewards/index.blade.php ENDPATH**/ ?>