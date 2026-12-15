<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames(([
    'groups' => [],
    'values' => [],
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
    'groups' => [],
    'values' => [],
]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>

<?php $__currentLoopData = $groups; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $group): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
    <?php
        $rows = $values[$group->code] ?? [];
        if (! $group->is_repeatable && empty($rows)) { $rows = [0 => []]; }
        ksort($rows);
    ?>
    <?php if(count($rows) > 0 && collect($rows)->filter(fn($row) => collect($row)->filter(fn($v) => $v !== null && $v !== '')->isNotEmpty())->isNotEmpty()): ?>
        <div class="mb-4">
            <h4 class="text-sm font-bold text-sp-navy mb-2 flex items-center gap-2">
                <i class="bi <?php echo e($group->icon ?: 'bi-list-check'); ?>"></i> <?php echo e($group->name); ?>

            </h4>
            <?php $__currentLoopData = $rows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $rowIndex => $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php
                    $visible = collect($row)->filter(fn($v) => $v !== null && $v !== '');
                ?>
                <?php if($visible->isNotEmpty()): ?>
                    <?php if($group->is_repeatable): ?>
                        <div class="text-xs font-semibold text-gray-500 mb-1 mt-2">Baris <?php echo e($rowIndex + 1); ?></div>
                    <?php endif; ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-x-4 gap-y-2 text-sm">
                        <?php $__currentLoopData = $group->fields; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $field): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <?php $value = $row[$field->code] ?? null; ?>
                            <?php if($value !== null && $value !== ''): ?>
                                <div class="flex justify-between gap-3 border-b border-dashed border-gray-100 py-1">
                                    <span class="text-gray-500"><?php echo e($field->label); ?></span>
                                    <span class="font-semibold text-sp-navy text-right">
                                        <?php if($field->input_type === 'boolean'): ?>
                                            <?php echo e($value ? 'Ya' : 'Tidak'); ?>

                                        <?php elseif(in_array($field->input_type, ['select', 'radio'])): ?>
                                            <?php echo e($field->optionList()[$value] ?? $value); ?>

                                        <?php else: ?>
                                            <?php echo e($value); ?><?php echo e($field->unit ? ' '.$field->unit : ''); ?>

                                        <?php endif; ?>
                                    </span>
                                </div>
                            <?php endif; ?>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                <?php endif; ?>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    <?php endif; ?>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
<?php /**PATH C:\programming\asset_it\resources\views/components/dynamic-values.blade.php ENDPATH**/ ?>