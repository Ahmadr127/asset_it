<?php $__env->startSection('title', 'Detail Maintenance'); ?>

<?php $__env->startSection('content'); ?>
<div class="space-y-4">
    <?php if (isset($component)) { $__componentOriginal53747ceb358d30c0105769f8471417f6 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal53747ceb358d30c0105769f8471417f6 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.card','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('card'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
         <?php $__env->slot('title', null, []); ?> <?php echo e($maintenance->maintenance_no); ?> — <?php echo e($maintenance->asset_code_snapshot); ?> <?php $__env->endSlot(); ?>
         <?php $__env->slot('subtitle', null, []); ?> <?php echo e($maintenance->device_type_snapshot); ?> · <?php echo e($maintenance->maintenance_date->format('d/m/Y')); ?> <?php $__env->endSlot(); ?>
         <?php $__env->slot('actions', null, []); ?> 
            <a href="<?php echo e(route('maintenance.index')); ?>" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
            <a href="<?php echo e(route('maintenance.print', $maintenance)); ?>" target="_blank" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">
                <i class="bi bi-printer"></i> Cetak
            </a>
            <?php if($maintenance->status === 'Draft' && auth()->user()->hasPermission('maintenance.update')): ?>
                <a href="<?php echo e(route('maintenance.edit', $maintenance)); ?>" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">
                    <i class="bi bi-pencil"></i> Edit
                </a>
                <form action="<?php echo e(route('maintenance.complete', $maintenance)); ?>" method="POST" onsubmit="return confirm('Selesaikan maintenance ini? Data akan dievaluasi dan jadwal berikutnya dibuat.')">
                    <?php echo csrf_field(); ?>
                    <button class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-emerald-600 hover:bg-emerald-700">
                        <i class="bi bi-check2-circle"></i> Selesaikan
                    </button>
                </form>
            <?php endif; ?>
            <?php if($maintenance->status === 'Selesai' && auth()->user()->hasPermission('maintenance.edit_completed')): ?>
                <a href="<?php echo e(route('maintenance.edit', $maintenance)); ?>" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">
                    <i class="bi bi-pencil"></i> Edit
                </a>
            <?php endif; ?>
            <?php if(auth()->user()->hasPermission('maintenance.delete')): ?>
                <form action="<?php echo e(route('maintenance.destroy', $maintenance)); ?>" method="POST" onsubmit="return confirm('Hapus maintenance ini?')">
                    <?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?>
                    <button class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-red-600 hover:bg-red-700">
                        <i class="bi bi-trash"></i> Hapus
                    </button>
                </form>
            <?php endif; ?>
         <?php $__env->endSlot(); ?>

        <div class="grid grid-cols-2 md:grid-cols-4 gap-3 text-sm mb-4">
            <div><div class="text-[11px] uppercase font-semibold text-gray-400">Status</div><div class="font-semibold"><?php echo e($maintenance->status); ?></div></div>
            <div><div class="text-[11px] uppercase font-semibold text-gray-400">Teknisi</div><div><?php echo e($maintenance->technician?->name ?: '—'); ?></div></div>
            <div><div class="text-[11px] uppercase font-semibold text-gray-400">Pengguna</div><div><?php echo e($maintenance->pic_name_snapshot ?: '—'); ?></div></div>
            <div><div class="text-[11px] uppercase font-semibold text-gray-400">Lokasi</div><div><?php echo e($maintenance->location_snapshot ?: '—'); ?></div></div>
            <div><div class="text-[11px] uppercase font-semibold text-gray-400">Unit Kerja</div><div><?php echo e($maintenance->organization_unit_snapshot ?: '—'); ?></div></div>
            <div><div class="text-[11px] uppercase font-semibold text-gray-400">Hostname</div><div><?php echo e($maintenance->hostname_snapshot ?: '—'); ?></div></div>
            <div><div class="text-[11px] uppercase font-semibold text-gray-400">Jadwal Berikutnya</div><div><?php echo e($maintenance->next_maintenance_date?->format('d/m/Y') ?: '—'); ?></div></div>
            <div><div class="text-[11px] uppercase font-semibold text-gray-400">Approval</div><div><?php echo e($maintenance->approval_status); ?></div></div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
            <div class="rounded-lg border p-3 <?php echo e($maintenance->evaluated_status === 'KRITIS' ? 'border-red-200 bg-red-50' : ($maintenance->evaluated_status === 'PERHATIAN' ? 'border-amber-200 bg-amber-50' : 'border-emerald-200 bg-emerald-50')); ?>">
                <div class="text-[11px] uppercase font-semibold text-gray-500">Hasil Evaluasi</div>
                <div class="text-xl font-extrabold text-sp-navy"><?php echo e(str_replace('_', ' ', $maintenance->evaluated_status)); ?></div>
                <div class="text-xs text-gray-500">Dievaluasi <?php echo e($maintenance->evaluated_at?->format('d/m/Y H:i') ?: '—'); ?></div>
            </div>
            <div class="rounded-lg border border-gray-200 p-3">
                <div class="text-[11px] uppercase font-semibold text-gray-500">Kondisi Fisik</div>
                <div class="text-lg font-bold text-sp-navy"><?php echo e($maintenance->physical_condition ?: '—'); ?></div>
            </div>
            <div class="rounded-lg border border-gray-200 p-3">
                <div class="text-[11px] uppercase font-semibold text-gray-500">Tindak Lanjut</div>
                <div class="text-lg font-bold text-sp-navy"><?php echo e($maintenance->follow_up_status ?: '—'); ?></div>
            </div>
        </div>

        <?php if($maintenance->approval_status === 'Menunggu Persetujuan' && auth()->user()->hasPermission('maintenance.approve')): ?>
            <form action="<?php echo e(route('maintenance.approve', $maintenance)); ?>" method="POST" class="mt-4 border border-amber-200 bg-amber-50 rounded-lg p-3 flex flex-col md:flex-row gap-2 items-end">
                <?php echo csrf_field(); ?>
                <div class="flex-1">
                    <label class="block text-xs font-semibold text-amber-800 mb-1">Catatan Approval (opsional)</label>
                    <input name="approval_notes" class="w-full text-sm px-3 py-2 border border-amber-300 rounded-md">
                </div>
                <button class="px-4 py-2 text-sm font-semibold text-white rounded-md bg-amber-600 hover:bg-amber-700"><i class="bi bi-shield-check"></i> Setujui</button>
            </form>
        <?php endif; ?>

        <?php if($maintenance->approval_status === 'Disetujui'): ?>
            <div class="mt-4 text-xs text-emerald-700 border border-emerald-200 bg-emerald-50 rounded-lg p-2">
                Disetujui oleh <?php echo e($maintenance->approver?->name ?: '—'); ?> pada <?php echo e($maintenance->approved_at?->format('d/m/Y H:i')); ?>.
                <?php echo e($maintenance->approval_notes); ?>

            </div>
        <?php endif; ?>
     <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal53747ceb358d30c0105769f8471417f6)): ?>
<?php $attributes = $__attributesOriginal53747ceb358d30c0105769f8471417f6; ?>
<?php unset($__attributesOriginal53747ceb358d30c0105769f8471417f6); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal53747ceb358d30c0105769f8471417f6)): ?>
<?php $component = $__componentOriginal53747ceb358d30c0105769f8471417f6; ?>
<?php unset($__componentOriginal53747ceb358d30c0105769f8471417f6); ?>
<?php endif; ?>

    <?php if (isset($component)) { $__componentOriginal53747ceb358d30c0105769f8471417f6 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal53747ceb358d30c0105769f8471417f6 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.card','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('card'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
         <?php $__env->slot('title', null, []); ?> Hasil Pemeriksaan <?php $__env->endSlot(); ?>
        <?php if (isset($component)) { $__componentOriginalba7df668fb838a9b31c21c3a9c78c227 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalba7df668fb838a9b31c21c3a9c78c227 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.dynamic-values','data' => ['groups' => $groups,'values' => $values]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('dynamic-values'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['groups' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($groups),'values' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($values)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalba7df668fb838a9b31c21c3a9c78c227)): ?>
<?php $attributes = $__attributesOriginalba7df668fb838a9b31c21c3a9c78c227; ?>
<?php unset($__attributesOriginalba7df668fb838a9b31c21c3a9c78c227); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalba7df668fb838a9b31c21c3a9c78c227)): ?>
<?php $component = $__componentOriginalba7df668fb838a9b31c21c3a9c78c227; ?>
<?php unset($__componentOriginalba7df668fb838a9b31c21c3a9c78c227); ?>
<?php endif; ?>
        <?php if($groups->isEmpty()): ?><p class="text-xs text-gray-400">Tidak ada data pemeriksaan tersimpan.</p><?php endif; ?>

        <?php if(!empty($maintenance->evaluation_data['items'])): ?>
            <h4 class="text-sm font-bold text-sp-navy mt-4 mb-2">Evaluasi Threshold</h4>
            <div class="overflow-x-auto border border-gray-200 rounded-lg">
                <table class="w-full text-sm min-w-max">
                    <thead class="bg-gray-50"><tr>
                        <th class="px-3 py-2 text-left font-semibold text-gray-600">Field</th>
                        <th class="px-3 py-2 text-left font-semibold text-gray-600">Nilai</th>
                        <th class="px-3 py-2 text-left font-semibold text-gray-600">Warning</th>
                        <th class="px-3 py-2 text-left font-semibold text-gray-600">Kritis</th>
                        <th class="px-3 py-2 text-left font-semibold text-gray-600">Level</th>
                    </tr></thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php $__currentLoopData = $maintenance->evaluation_data['items']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <tr>
                                <td class="px-3 py-2"><?php echo e($item['label']); ?></td>
                                <td class="px-3 py-2 font-semibold"><?php echo e($item['value']); ?><?php echo e($item['unit'] ? ' '.$item['unit'] : ''); ?></td>
                                <td class="px-3 py-2 text-xs"><?php echo e($item['warning'] ?? '—'); ?></td>
                                <td class="px-3 py-2 text-xs"><?php echo e($item['critical'] ?? '—'); ?></td>
                                <td class="px-3 py-2">
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold <?php echo e($item['level'] === 'KRITIS' ? 'bg-red-100 text-red-700' : ($item['level'] === 'PERHATIAN' ? 'bg-amber-100 text-amber-700' : ($item['level'] === 'BAIK' ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-600'))); ?>"><?php echo e($item['level']); ?></span>
                                </td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <?php if(!empty($maintenance->evaluation_data['declines'])): ?>
            <div class="mt-3 border border-amber-200 bg-amber-50 rounded-lg p-3 text-xs text-amber-800">
                <strong>Penurunan signifikan:</strong>
                <?php $__currentLoopData = $maintenance->evaluation_data['declines']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $decline): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <span class="inline-block mr-2"><?php echo e($decline['label']); ?> turun <?php echo e($decline['drop']); ?> (<?php echo e($decline['previous']); ?> → <?php echo e($decline['current']); ?>)</span>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
        <?php endif; ?>
     <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal53747ceb358d30c0105769f8471417f6)): ?>
<?php $attributes = $__attributesOriginal53747ceb358d30c0105769f8471417f6; ?>
<?php unset($__attributesOriginal53747ceb358d30c0105769f8471417f6); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal53747ceb358d30c0105769f8471417f6)): ?>
<?php $component = $__componentOriginal53747ceb358d30c0105769f8471417f6; ?>
<?php unset($__componentOriginal53747ceb358d30c0105769f8471417f6); ?>
<?php endif; ?>

    <?php if (isset($component)) { $__componentOriginal53747ceb358d30c0105769f8471417f6 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal53747ceb358d30c0105769f8471417f6 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.card','data' => ['padding' => 'false']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('card'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['padding' => 'false']); ?>
         <?php $__env->slot('title', null, []); ?> Checklist Perawatan <?php $__env->endSlot(); ?>
        <?php if (isset($component)) { $__componentOriginal163c8ba6efb795223894d5ffef5034f5 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal163c8ba6efb795223894d5ffef5034f5 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.table','data' => ['columns' => ['Item', 'Status', 'Catatan'],'empty' => 'Tidak ada checklist.']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('table'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['columns' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(['Item', 'Status', 'Catatan']),'empty' => 'Tidak ada checklist.']); ?>
            <?php $__currentLoopData = $maintenance->checklistResults; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $result): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <tr>
                    <td class="px-4 py-2.5"><?php echo e($result->checklist_name); ?></td>
                    <td class="px-4 py-2.5">
                        <?php
                            // Warna mengikuti status checklist saat ini (samakan dengan form).
                            $checklistStatusColor = match ($result->status) {
                                'Sudah dilakukan', 'Baik' => 'bg-green-100 text-green-700',
                                'Tidak diperlukan' => 'bg-gray-100 text-gray-700',
                                'Belum dilakukan', 'Rusak' => 'bg-red-100 text-red-700',
                                default => 'bg-amber-100 text-amber-700',
                            };
                        ?>
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold whitespace-nowrap <?php echo e($checklistStatusColor); ?>"><?php echo e($result->status); ?></span>
                    </td>
                    <td class="px-4 py-2.5 text-xs"><?php echo e($result->notes ?: '—'); ?></td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
         <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal163c8ba6efb795223894d5ffef5034f5)): ?>
<?php $attributes = $__attributesOriginal163c8ba6efb795223894d5ffef5034f5; ?>
<?php unset($__attributesOriginal163c8ba6efb795223894d5ffef5034f5); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal163c8ba6efb795223894d5ffef5034f5)): ?>
<?php $component = $__componentOriginal163c8ba6efb795223894d5ffef5034f5; ?>
<?php unset($__componentOriginal163c8ba6efb795223894d5ffef5034f5); ?>
<?php endif; ?>
     <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal53747ceb358d30c0105769f8471417f6)): ?>
<?php $attributes = $__attributesOriginal53747ceb358d30c0105769f8471417f6; ?>
<?php unset($__attributesOriginal53747ceb358d30c0105769f8471417f6); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal53747ceb358d30c0105769f8471417f6)): ?>
<?php $component = $__componentOriginal53747ceb358d30c0105769f8471417f6; ?>
<?php unset($__componentOriginal53747ceb358d30c0105769f8471417f6); ?>
<?php endif; ?>

        <?php if (isset($component)) { $__componentOriginal53747ceb358d30c0105769f8471417f6 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal53747ceb358d30c0105769f8471417f6 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.card','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('card'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
         <?php $__env->slot('title', null, []); ?> Keterangan <?php $__env->endSlot(); ?>
        <?php if($maintenance->notes): ?>
            <div class="text-sm whitespace-pre-line"><?php echo e($maintenance->notes); ?></div>
        <?php elseif($maintenance->user_complaint || $maintenance->findings || $maintenance->root_cause || $maintenance->actions_taken || $maintenance->recommendation || $maintenance->spare_parts_needed): ?>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-sm">
                <?php $__currentLoopData = [
                    'user_complaint' => 'Keluhan Pengguna',
                    'findings' => 'Temuan',
                    'root_cause' => 'Akar Masalah',
                    'actions_taken' => 'Tindakan',
                    'recommendation' => 'Rekomendasi',
                    'spare_parts_needed' => 'Spare Part',
                ]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $field => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php if($maintenance->{$field}): ?>
                        <div class="border-b border-dashed border-gray-100 pb-2">
                            <div class="text-[11px] uppercase font-semibold text-gray-400"><?php echo e($label); ?></div>
                            <div><?php echo e($maintenance->{$field}); ?></div>
                        </div>
                    <?php endif; ?>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
        <?php else: ?>
            <p class="text-sm text-gray-400">Tidak ada keterangan.</p>
        <?php endif; ?>
     <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal53747ceb358d30c0105769f8471417f6)): ?>
<?php $attributes = $__attributesOriginal53747ceb358d30c0105769f8471417f6; ?>
<?php unset($__attributesOriginal53747ceb358d30c0105769f8471417f6); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal53747ceb358d30c0105769f8471417f6)): ?>
<?php $component = $__componentOriginal53747ceb358d30c0105769f8471417f6; ?>
<?php unset($__componentOriginal53747ceb358d30c0105769f8471417f6); ?>
<?php endif; ?>

    <?php if (isset($component)) { $__componentOriginal53747ceb358d30c0105769f8471417f6 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal53747ceb358d30c0105769f8471417f6 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.card','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('card'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
         <?php $__env->slot('title', null, []); ?> Dokumentasi <?php $__env->endSlot(); ?>
        <?php if(auth()->user()->hasPermission('maintenance.update')): ?>
            <form action="<?php echo e(route('maintenance.attachments.upload', $maintenance)); ?>" method="POST" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-3 gap-3 items-end mb-4">
                <?php echo csrf_field(); ?>
                <div><label class="block text-xs font-semibold text-gray-600 mb-1">Kategori</label>
                    <select name="attachment_category" class="w-full text-sm px-3 py-2 border border-gray-300 rounded-md"><option>DOKUMEN</option><option>FOTO</option><option>HASIL_TEST</option></select>
                </div>
                <div><label class="block text-xs font-semibold text-gray-600 mb-1">File</label><input type="file" name="attachments[]" multiple class="w-full text-sm"></div>
                <button class="px-4 py-2 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">Unggah</button>
            </form>
        <?php endif; ?>
        <div class="space-y-2">
            <?php $__empty_1 = true; $__currentLoopData = $maintenance->attachments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $attachment): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <div class="flex items-center justify-between text-sm border border-gray-200 rounded-lg px-3 py-2">
                    <div>
                        <i class="bi bi-file-earmark"></i>
                        <span class="font-semibold"><?php echo e($attachment->original_name); ?></span>
                        <span class="text-xs text-gray-400"> · <?php echo e($attachment->category); ?> · <?php echo e(number_format($attachment->size_bytes / 1024, 1)); ?> KB · <?php echo e($attachment->uploader?->name); ?></span>
                    </div>
                    <?php if(auth()->user()->hasPermission('maintenance.update')): ?>
                        <form action="<?php echo e(route('maintenance.attachments.destroy', [$maintenance, $attachment])); ?>" method="POST" onsubmit="return confirm('Hapus lampiran ini?')">
                            <?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?>
                            <button class="text-red-600 text-xs font-semibold hover:underline">Hapus</button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <p class="text-xs text-gray-400">Belum ada dokumentasi.</p>
            <?php endif; ?>
        </div>
     <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal53747ceb358d30c0105769f8471417f6)): ?>
<?php $attributes = $__attributesOriginal53747ceb358d30c0105769f8471417f6; ?>
<?php unset($__attributesOriginal53747ceb358d30c0105769f8471417f6); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal53747ceb358d30c0105769f8471417f6)): ?>
<?php $component = $__componentOriginal53747ceb358d30c0105769f8471417f6; ?>
<?php unset($__componentOriginal53747ceb358d30c0105769f8471417f6); ?>
<?php endif; ?>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\programming\asset_it\resources\views/maintenance/show.blade.php ENDPATH**/ ?>