@php
    $isEdit = $record !== null;
    $type = $asset->deviceType;
    $selectedTypeId = old('device_type_id', $asset->device_type_id);
    $checklistState = $checklist;
    $typeReloadUrl = $isEdit
        ? route('maintenance.edit', $record)
        : route('maintenance.create', ['asset_id' => $asset->id]);
@endphp

<x-card>
    <x-slot name="title">{{ $isEdit ? 'Edit Maintenance '.$record->maintenance_no : 'Form Maintenance — '.$asset->asset_code }}</x-slot>
    <x-slot name="subtitle">{{ $type?->name ?: 'Jenis perangkat belum ditentukan' }} · {{ trim(($asset->brand ?? '').' '.($asset->model ?? '')) }}</x-slot>
    <x-slot name="actions">
        <a href="{{ $isEdit ? route('maintenance.show', $record) : route('maintenance.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">
            <i class="bi bi-arrow-left"></i> Kembali
        </a>
    </x-slot>

    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 text-sm bg-sp-primary/5 border border-sp-primary/10 rounded-lg p-3 mb-4">
        <div><div class="text-[11px] uppercase font-semibold text-gray-400">Kode Aset</div><div class="font-bold text-sp-navy">{{ $asset->asset_code }}</div></div>
        <div><div class="text-[11px] uppercase font-semibold text-gray-400">Hostname</div><div>{{ $asset->hostname ?: '—' }}</div></div>
        <div><div class="text-[11px] uppercase font-semibold text-gray-400">Pengguna</div><div>{{ $asset->pic_name ?: '—' }}</div></div>
        <div><div class="text-[11px] uppercase font-semibold text-gray-400">Lokasi</div><div>{{ $asset->location_label ?: ($asset->currentLocation?->label() ?: '—') }}</div></div>
    </div>

    <form action="{{ $isEdit ? route('maintenance.update', $record) : route('maintenance.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        @if($isEdit) @method('PUT') @endif
        <input type="hidden" name="asset_id" value="{{ $asset->id }}">

        <div class="grid grid-cols-1 md:grid-cols-3 xl:grid-cols-6 gap-4 mb-4">
            <x-input name="maintenance_date" label="Tanggal Maintenance" type="date" :value="$record?->maintenance_date?->format('Y-m-d') ?? now()->toDateString()" :required="true" />
            <x-input name="check_time" label="Jam Pemeriksaan" type="time" :value="$record?->check_time" />
            <div class="mb-3">
                <label class="block text-sm font-semibold text-sp-navy mb-1">Teknisi</label>
                <select name="technician_user_id" class="w-full text-sm px-3 py-2 border border-gray-300 rounded-md">
                    @foreach($technicians as $technician)
                        <option value="{{ $technician->id }}" {{ old('technician_user_id', $record?->technician_user_id ?? auth()->id()) == $technician->id ? 'selected' : '' }}>{{ $technician->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="mb-3">
                <label class="block text-sm font-semibold text-sp-navy mb-1">Status</label>
                <select name="status" class="w-full text-sm px-3 py-2 border border-gray-300 rounded-md">
                    <option value="Draft" {{ old('status', $record?->status ?? 'Draft') === 'Draft' ? 'selected' : '' }}>Draft</option>
                    <option value="Selesai" {{ old('status', $record?->status) === 'Selesai' ? 'selected' : '' }}>Selesai</option>
                </select>
            </div>
            <div class="mb-3 md:col-span-2">
                <label class="block text-sm font-semibold text-sp-navy mb-1">Jenis Perangkat <span class="text-red-500">*</span></label>
                <select name="device_type_id" id="device_type_id"
                        data-reload-url="{{ $typeReloadUrl }}"
                        onchange="if (this.value) { window.location = this.dataset.reloadUrl + (this.dataset.reloadUrl.includes('?') ? '&' : '?') + 'device_type_id=' + encodeURIComponent(this.value); }"
                        class="w-full text-sm px-3 py-2 border border-gray-300 rounded-md @error('device_type_id') border-red-400 @enderror">
                    <option value="">— Pilih jenis perangkat —</option>
                    @foreach($deviceTypes as $deviceType)
                        <option value="{{ $deviceType->id }}" {{ (string) $selectedTypeId === (string) $deviceType->id ? 'selected' : '' }}>{{ $deviceType->name }}</option>
                    @endforeach
                </select>
                @error('device_type_id')
                    <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                @enderror
                <p class="mt-1 text-[11px] text-gray-500">
                    Jenis disimpan pada profil PM aset, bukan pada master <span class="font-mono">assets_rs</span>.
                    Mengubah jenis akan memuat ulang form dengan field, checklist, dan threshold yang sesuai;
                    nilai lama dari jenis sebelumnya dihapus saat disimpan.
                </p>
            </div>
        </div>

        <h4 class="text-sm font-bold text-sp-navy mb-2 border-b border-gray-100 pb-1 flex items-center gap-2"><i class="bi bi-clipboard-data"></i> Pemeriksaan {{ $type?->name }}</h4>
        <x-dynamic-fields :groups="$groups" :values="$values" />

        <h4 class="text-sm font-bold text-sp-navy mb-2 mt-4 border-b border-gray-100 pb-1 flex items-center gap-2"><i class="bi bi-check2-square"></i> Checklist Perawatan</h4>
        @if($checklists->isEmpty())
            <p class="text-xs text-gray-400 mb-4">Belum ada checklist untuk jenis ini.</p>
        @else
            <div class="overflow-x-auto border border-gray-200 rounded-lg mb-4">
                <table class="w-full text-sm min-w-max">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-3 py-2 text-left font-semibold text-gray-600">Item</th>
                            <th class="px-3 py-2 text-left font-semibold text-gray-600 w-48">Status</th>
                            <th class="px-3 py-2 text-left font-semibold text-gray-600 w-64">Catatan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($checklists as $item)
                            <tr>
                                <td class="px-3 py-2">{{ $item->name }}</td>
                                <td class="px-3 py-2">
                                    <select name="checklist[{{ $item->code }}][status]" class="w-full text-sm px-2 py-1.5 border border-gray-300 rounded-md">
                                        <option value="">—</option>
                                        @foreach($checklistStatuses as $status)
                                            <option value="{{ $status }}" {{ old("checklist.{$item->code}.status", $checklistState[$item->code]['status'] ?? '') === $status ? 'selected' : '' }}>{{ $status }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="px-3 py-2">
                                    <input type="text" name="checklist[{{ $item->code }}][notes]" value="{{ old("checklist.{$item->code}.notes", $checklistState[$item->code]['notes'] ?? '') }}" class="w-full text-sm px-2 py-1.5 border border-gray-300 rounded-md">
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <h4 class="text-sm font-bold text-sp-navy mb-2 mt-4 border-b border-gray-100 pb-1 flex items-center gap-2"><i class="bi bi-card-text"></i> Kondisi & Temuan</h4>
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4 mb-4">
            <div class="mb-3">
                <label class="block text-sm font-semibold text-sp-navy mb-1">Kondisi Fisik</label>
                <select name="physical_condition" class="w-full text-sm px-3 py-2 border border-gray-300 rounded-md">
                    <option value="">—</option>
                    @foreach($physicalConditions as $condition)
                        <option value="{{ $condition }}" {{ old('physical_condition', $record?->physical_condition) === $condition ? 'selected' : '' }}>{{ $condition }}</option>
                    @endforeach
                </select>
            </div>
            <div class="mb-3">
                <label class="block text-sm font-semibold text-sp-navy mb-1">Kondisi Akhir</label>
                <select name="final_condition" class="w-full text-sm px-3 py-2 border border-gray-300 rounded-md">
                    <option value="">—</option>
                    @foreach($finalConditions as $condition)
                        <option value="{{ $condition }}" {{ old('final_condition', $record?->final_condition) === $condition ? 'selected' : '' }}>{{ $condition }}</option>
                    @endforeach
                </select>
            </div>
            @foreach([
                'user_complaint' => 'Keluhan Pengguna',
                'findings' => 'Temuan',
                'root_cause' => 'Akar Masalah',
                'actions_taken' => 'Tindakan yang Dilakukan',
                'recommendation' => 'Rekomendasi',
                'spare_parts_needed' => 'Spare Part Dibutuhkan',
            ] as $field => $label)
                <div class="md:col-span-2">
                    <label class="block text-sm font-semibold text-sp-navy mb-1">{{ $label }}</label>
                    <textarea name="{{ $field }}" rows="2" class="w-full text-sm px-3 py-2 border border-gray-300 rounded-md">{{ old($field, $record?->{$field}) }}</textarea>
                </div>
            @endforeach
        </div>

        <h4 class="text-sm font-bold text-sp-navy mb-2 mt-4 border-b border-gray-100 pb-1 flex items-center gap-2"><i class="bi bi-arrow-repeat"></i> Tindak Lanjut & Jadwal Berikutnya</h4>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
            <div class="mb-3">
                <label class="block text-sm font-semibold text-sp-navy mb-1">Status Tindak Lanjut</label>
                <select name="follow_up_status" class="w-full text-sm px-3 py-2 border border-gray-300 rounded-md">
                    <option value="">—</option>
                    @foreach($followUpStatuses as $status)
                        <option value="{{ $status }}" {{ old('follow_up_status', $record?->follow_up_status) === $status ? 'selected' : '' }}>{{ $status }}</option>
                    @endforeach
                </select>
            </div>
            <x-input name="follow_up_pic" label="PIC Tindak Lanjut" :value="$record?->follow_up_pic" />
            <x-input name="follow_up_target_date" label="Target Tindak Lanjut" type="date" :value="$record?->follow_up_target_date?->format('Y-m-d')" />
        </div>

        <h4 class="text-sm font-bold text-sp-navy mb-2 mt-4 border-b border-gray-100 pb-1 flex items-center gap-2"><i class="bi bi-paperclip"></i> Dokumentasi</h4>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="mb-3">
                <label class="block text-sm font-semibold text-sp-navy mb-1">Kategori Lampiran</label>
                <select name="attachment_category" class="w-full text-sm px-3 py-2 border border-gray-300 rounded-md">
                    <option value="DOKUMEN">Dokumen</option>
                    <option value="FOTO">Foto</option>
                    <option value="HASIL_TEST">Hasil Test</option>
                </select>
            </div>
            <x-input name="attachments[]" label="Unggah Lampiran (maks 10 MB per file)" type="file" multiple />
        </div>

        @if($isEdit && $record->attachments->isNotEmpty())
            <div class="mt-3 space-y-1">
                @foreach($record->attachments as $attachment)
                    <div class="flex items-center justify-between text-xs border border-gray-200 rounded px-2 py-1.5">
                        <span><i class="bi bi-file-earmark"></i> {{ $attachment->original_name }} <span class="text-gray-400">({{ number_format($attachment->size_bytes / 1024, 1) }} KB)</span></span>
                        @if(auth()->user()->hasPermission('maintenance.update'))
                            <form action="{{ route('maintenance.attachments.destroy', [$record, $attachment]) }}" method="POST" onsubmit="return confirm('Hapus lampiran ini?')">
                                @csrf @method('DELETE')
                                <button class="text-red-600 font-semibold">Hapus</button>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif

        <div class="flex justify-end gap-2 mt-5 pt-3 border-t border-gray-100">
            <a href="{{ $isEdit ? route('maintenance.show', $record) : route('maintenance.index') }}" class="px-4 py-2 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">Batal</a>
            <button class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">
                <i class="bi bi-check-lg"></i> Simpan Maintenance
            </button>
        </div>
    </form>
</x-card>
