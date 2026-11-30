<?php $__env->startSection('content'); ?>
<?php
    $api = app(\App\Services\ApiClient::class);
    $truthy = function ($value) {
        if (is_string($value)) {
            return in_array(strtolower($value), ['1', 'true', 'active', 'aktif', 'yes', 'ya'], true);
        }

        return in_array($value, [true, 1], true);
    };
    $formatCurrency = fn ($value) => 'Rp '.number_format((float) ($value ?? 0), 0, ',', '.');
    $formatRating = fn ($value) => number_format((float) ($value ?? 0), 1, ',', '.');
?>

<div class="space-y-5 p-4 md:p-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="flex items-center gap-2 text-2xl font-bold tracking-tight">
                <i data-lucide="package" class="h-6 w-6 text-primary"></i>
                Produk
            </h2>
            <p class="text-sm text-muted-foreground">Kelola katalog produk ANHA Elektrik.</p>
        </div>
        <a href="<?php echo e(route('products.create')); ?>" class="btn btn-primary">
            <i data-lucide="plus" class="h-4 w-4"></i>
            Tambah Produk
        </a>
    </div>

    <?php echo $__env->make('partials.alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <form method="get" class="card flex flex-wrap items-end gap-3 p-4">
        <div class="w-full space-y-1.5 sm:w-64">
            <label for="q" class="text-sm font-medium">Cari</label>
            <div class="relative">
                <i data-lucide="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground"></i>
                <input id="q" name="q" class="form-input pl-9" value="<?php echo e(request('q')); ?>" placeholder="Cari nama, kode, atau barcode...">
            </div>
        </div>
        <div class="w-full space-y-1.5 sm:w-44">
            <label for="status_active_ritel" class="text-sm font-medium">Status Ritel</label>
            <select id="status_active_ritel" name="status_active_ritel" class="form-input">
                <option value="all">Semua</option>
                <option value="active" <?php if(request('status_active_ritel') === 'active'): echo 'selected'; endif; ?>>Aktif</option>
                <option value="inactive" <?php if(request('status_active_ritel') === 'inactive'): echo 'selected'; endif; ?>>Nonaktif</option>
            </select>
        </div>
        <div class="w-full space-y-1.5 sm:w-44">
            <label for="status_active_grosir" class="text-sm font-medium">Status Grosir</label>
            <select id="status_active_grosir" name="status_active_grosir" class="form-input">
                <option value="all">Semua</option>
                <option value="active" <?php if(request('status_active_grosir') === 'active'): echo 'selected'; endif; ?>>Aktif</option>
                <option value="inactive" <?php if(request('status_active_grosir') === 'inactive'): echo 'selected'; endif; ?>>Nonaktif</option>
            </select>
        </div>
        <div class="w-full space-y-1.5 sm:w-72">
            <label for="kategori" class="text-sm font-medium">Kategori</label>
            <select id="kategori" name="kategori" class="form-input">
                <option value="all">Semua kategori</option>
                <?php $__currentLoopData = ($filterOptions['categories'] ?? []); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $optionValue => $optionLabel): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($optionValue); ?>" <?php if((string) request('kategori') === (string) $optionValue): echo 'selected'; endif; ?>><?php echo e($optionLabel); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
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
                        <th class="px-4 py-3 text-left font-medium">Produk</th>
                        <th class="px-4 py-3 text-left font-medium">Kode</th>
                        <th class="px-4 py-3 text-left font-medium">Kategori</th>
                        <th class="px-4 py-3 text-left font-medium">Rating</th>
                        <th class="px-4 py-3 text-left font-medium">Harga Ritel</th>
                        <th class="px-4 py-3 text-left font-medium">Stok</th>
                        <th class="px-4 py-3 text-left font-medium">Ritel</th>
                        <th class="px-4 py-3 text-left font-medium">Grosir</th>
                        <th class="px-4 py-3 text-left font-medium">Ketersediaan</th>
                        <th class="px-4 py-3 text-right font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $rows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <?php
                            $image = $api->firstAssetUrl(data_get($row, 'foto'));
                            $ritelActive = $truthy(data_get($row, 'status_ritel'));
                            $grosirActive = $truthy(data_get($row, 'status_grosir'));
                            $isAvailable = $truthy(data_get($row, 'is_available', true));
                        ?>
                        <tr class="border-t border-border">
                            <td class="px-4 py-3 align-middle">
                                <div class="flex items-center gap-3">
                                    <?php if($image): ?>
                                        <img src="<?php echo e($image); ?>" alt="" class="h-11 w-11 rounded-md border border-border object-cover">
                                    <?php else: ?>
                                        <span class="flex h-11 w-11 items-center justify-center rounded-md border border-border bg-muted text-xs text-muted-foreground">No Img</span>
                                    <?php endif; ?>
                                    <span><?php echo e(data_get($row, 'nama_barang', '-')); ?></span>
                                </div>
                            </td>
                            <td class="px-4 py-3 align-middle"><?php echo e(data_get($row, 'kode_barang', '-')); ?></td>
                            <td class="px-4 py-3 align-middle"><?php echo e(data_get($row, 'nama_kategori', '-')); ?></td>
                            <td class="px-4 py-3 align-middle">
                                <span class="inline-flex items-center gap-1 font-medium text-amber-600">
                                    <i data-lucide="star" class="h-3.5 w-3.5 fill-amber-400 text-amber-500"></i>
                                    <?php echo e($formatRating(data_get($row, 'rating'))); ?>

                                </span>
                            </td>
                            <td class="px-4 py-3 align-middle">
                                <span class="font-semibold">
                                    <?php echo e($formatCurrency(data_get($row, 'harga_ritel'))); ?>

                                </span>
                                <span>
                                     / <?php echo e(data_get($row, 'satuan_nama')); ?>

                                </span>
                            </td>
                            <td class="px-4 py-3 align-middle">
                                <span class="font-semibold <?php echo e((int) data_get($row, 'stock', 0) <= 0 ? 'text-rose-600' : ''); ?>">
                                    <?php echo e((int) data_get($row, 'stock', 0)); ?>

                                </span>
                            </td>
                            <td class="px-4 py-3 align-middle">
                                <span class="inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-xs font-semibold <?php echo e($ritelActive ? 'bg-emerald-500/10 text-emerald-700' : 'bg-muted text-muted-foreground'); ?>">
                                    <i data-lucide="<?php echo e($ritelActive ? 'check-circle-2' : 'x-circle'); ?>" class="h-3.5 w-3.5"></i>
                                    <?php echo e($ritelActive ? 'Aktif' : 'Nonaktif'); ?>

                                </span>
                            </td>
                            <td class="px-4 py-3 align-middle">
                                <span class="inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-xs font-semibold <?php echo e($grosirActive ? 'bg-emerald-500/10 text-emerald-700' : 'bg-muted text-muted-foreground'); ?>">
                                    <i data-lucide="<?php echo e($grosirActive ? 'check-circle-2' : 'x-circle'); ?>" class="h-3.5 w-3.5"></i>
                                    <?php echo e($grosirActive ? 'Aktif' : 'Nonaktif'); ?>

                                </span>
                            </td>
                            <td class="px-4 py-3 align-middle">
                                <span class="inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-xs font-semibold <?php echo e($isAvailable ? 'bg-emerald-500/10 text-emerald-700' : 'bg-rose-500/10 text-rose-700'); ?>">
                                    <i data-lucide="<?php echo e($isAvailable ? 'check-circle-2' : 'x-circle'); ?>" class="h-3.5 w-3.5"></i>
                                    <?php echo e($isAvailable ? 'Tersedia' : 'Habis'); ?>

                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex flex-wrap justify-end gap-2">
                                    <form method="post" action="<?php echo e(route('products.availability', data_get($row, 'id'))); ?>" data-confirm="Tandai produk ini sebagai <?php echo e($isAvailable ? 'Habis' : 'Tersedia'); ?>?">
                                        <?php echo csrf_field(); ?>
                                        <?php echo method_field('PATCH'); ?>
                                        <input type="hidden" name="is_available" value="<?php echo e($isAvailable ? '0' : '1'); ?>">
                                        <button class="btn btn-outline px-2 py-1 text-xs" type="submit">
                                            <i data-lucide="<?php echo e($isAvailable ? 'toggle-right' : 'toggle-left'); ?>" class="h-3.5 w-3.5"></i>
                                            Tandai <?php echo e($isAvailable ? 'Habis' : 'Tersedia'); ?>

                                        </button>
                                    </form>
                                    <form method="post" action="<?php echo e(route('products.status', data_get($row, 'id'))); ?>" data-confirm="<?php echo e($ritelActive ? 'Matikan' : 'Aktifkan'); ?> status ritel produk ini?">
                                        <?php echo csrf_field(); ?>
                                        <?php echo method_field('PATCH'); ?>
                                        <input type="hidden" name="status_channel" value="ritel">
                                        <input type="hidden" name="status_active_ritel" value="<?php echo e($ritelActive ? '0' : '1'); ?>">
                                        <input type="hidden" name="status_active_grosir" value="<?php echo e($grosirActive ? '1' : '0'); ?>">
                                        <button class="btn btn-outline px-2 py-1 text-xs" type="submit">
                                            <i data-lucide="<?php echo e($ritelActive ? 'toggle-right' : 'toggle-left'); ?>" class="h-3.5 w-3.5"></i>
                                            <?php echo e($ritelActive ? 'Matikan' : 'Aktifkan'); ?> Ritel
                                        </button>
                                    </form>
                                    <form method="post" action="<?php echo e(route('products.status', data_get($row, 'id'))); ?>" data-confirm="<?php echo e($grosirActive ? 'Matikan' : 'Aktifkan'); ?> status grosir produk ini?">
                                        <?php echo csrf_field(); ?>
                                        <?php echo method_field('PATCH'); ?>
                                        <input type="hidden" name="status_channel" value="grosir">
                                        <input type="hidden" name="status_active_ritel" value="<?php echo e($ritelActive ? '1' : '0'); ?>">
                                        <input type="hidden" name="status_active_grosir" value="<?php echo e($grosirActive ? '0' : '1'); ?>">
                                        <button class="btn btn-outline px-2 py-1 text-xs" type="submit">
                                            <i data-lucide="<?php echo e($grosirActive ? 'toggle-right' : 'toggle-left'); ?>" class="h-3.5 w-3.5"></i>
                                            <?php echo e($grosirActive ? 'Matikan' : 'Aktifkan'); ?> Grosir
                                        </button>
                                    </form>
                                    <a href="<?php echo e(route('products.edit', data_get($row, 'id'))); ?>" class="btn btn-outline px-2 py-1 text-xs">
                                        <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                                        Edit
                                    </a>
                                    <form method="post" action="<?php echo e(route('products.destroy', data_get($row, 'id'))); ?>" data-confirm="Hapus produk ini?">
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
                            <td colspan="10" class="h-32 px-4 text-center text-muted-foreground">Belum ada produk.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <?php echo $__env->make('partials.pagination', ['meta' => $meta], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.dashboard', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /Users/apphome/Documents/ANHA/ANHA/anha-laravel-app/resources/views/admin/catalog/products/index.blade.php ENDPATH**/ ?>