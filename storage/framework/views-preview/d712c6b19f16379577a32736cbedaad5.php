<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames(([
    'columns' => [],
    'pagination' => null,
    'empty' => 'Tidak ada data.',
    'perPage' => null,
    'perPageOptions' => [5, 10, 25, 50, 100],
]));

foreach ($attributes->all() as $__key => $__value) {
    if (in_array($__key, $__propNames)) {
        $$__key = $$__key ?? $__value;
    } else {
        $__newAttributes[$__key] = $__value;
    }
}

$attributes = new \Illuminate\View\ComponentAttributeBag($__newAttributes);

unset($__propNames);
unset($__newAttributes);

foreach (array_filter(([
    'columns' => [],
    'pagination' => null,
    'empty' => 'Tidak ada data.',
    'perPage' => null,
    'perPageOptions' => [5, 10, 25, 50, 100],
]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>

<?php
    $perPage = $perPage ?? (int) request('per_page', 10);
?>

<div <?php echo e($attributes->merge(['class' => 'bg-white rounded-lg border border-gray-200 shadow-sm overflow-hidden'])); ?>>
    <div class="overflow-x-auto">
        <table class="w-full text-sm min-w-max">
            <thead>
                <tr class="bg-gray-100">
                    <?php $__currentLoopData = $columns; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $column): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <th class="px-4 py-2.5 text-left font-semibold text-gray-700 whitespace-nowrap">
                            <?php echo e(is_array($column) ? ($column['label'] ?? '') : $column); ?>

                        </th>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-100">
                <?php if(!$slot->isEmpty()): ?>
                    <?php echo e($slot); ?>

                <?php else: ?>
                    <tr>
                        <td colspan="<?php echo e(count($columns) ?: 1); ?>" class="px-4 py-8 text-center text-gray-500"><?php echo e($empty); ?></td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if($pagination): ?>
        <div class="flex flex-col sm:flex-row items-center justify-between gap-2 px-4 py-3 border-t border-gray-100">
            <div class="flex items-center gap-2">
                <label for="per-page-<?php echo e(Str::slug($pagination->path())); ?>" class="text-xs text-gray-500">Tampilkan</label>
                <select
                    id="per-page-<?php echo e(Str::slug($pagination->path())); ?>"
                    onchange="const p = new URLSearchParams(window.location.search); p.set('per_page', this.value); p.delete('page'); window.location = window.location.pathname + '?' + p.toString();"
                    class="px-2 py-1 text-xs border border-gray-300 rounded-md bg-white focus:outline-none focus:ring-2 focus:ring-sp-primary/20 focus:border-sp-primary"
                >
                    <?php $__currentLoopData = $perPageOptions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $option): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($option); ?>" <?php echo e($perPage == $option ? 'selected' : ''); ?>><?php echo e($option); ?></option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
                <label for="per-page-<?php echo e(Str::slug($pagination->path())); ?>" class="text-xs text-gray-500">per halaman</label>
            </div>
            <p class="text-xs text-gray-500">
                Menampilkan <?php echo e($pagination->firstItem() ?? 0); ?>–<?php echo e($pagination->lastItem() ?? 0); ?> dari <?php echo e($pagination->total()); ?> data
            </p>
            <div class="text-sm"><?php echo e($pagination->links()); ?></div>
        </div>
    <?php endif; ?>
</div>
<?php /**PATH C:\programming\asset_it\resources\views/components/table.blade.php ENDPATH**/ ?>