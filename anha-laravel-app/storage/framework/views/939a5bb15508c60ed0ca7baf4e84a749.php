<?php
    $current = max(1, (int) data_get($meta ?? [], 'current_page', request('page', 1)));
    $last = max(1, (int) data_get($meta ?? [], 'last_page', 1));
    $total = (int) data_get($meta ?? [], 'total', 0);
?>

<div class="flex flex-col gap-3 text-sm text-muted-foreground sm:flex-row sm:items-center sm:justify-between">
    <p>Total <?php echo e(number_format($total, 0, ',', '.')); ?> data</p>
    <div class="flex items-center gap-2">
        <?php $prev = request()->fullUrlWithQuery(['page' => max(1, $current - 1)]); ?>
        <?php $next = request()->fullUrlWithQuery(['page' => min($last, $current + 1)]); ?>
        <a class="btn btn-outline <?php echo e($current <= 1 ? 'pointer-events-none opacity-50' : ''); ?>" href="<?php echo e($prev); ?>">
            <i data-lucide="chevron-left" class="h-4 w-4"></i>
            Sebelumnya
        </a>
        <span>Halaman <?php echo e($current); ?> / <?php echo e($last); ?></span>
        <a class="btn btn-outline <?php echo e($current >= $last ? 'pointer-events-none opacity-50' : ''); ?>" href="<?php echo e($next); ?>">
            Berikutnya
            <i data-lucide="chevron-right" class="h-4 w-4"></i>
        </a>
    </div>
</div>
<?php /**PATH /Users/apphome/Documents/ANHA/ANHA/anha-laravel-app/resources/views/partials/pagination.blade.php ENDPATH**/ ?>