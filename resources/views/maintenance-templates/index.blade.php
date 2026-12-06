@extends('layouts.app')

@section('title', 'Template Maintenance')

@php
    $optionText = function ($field) {
        return collect($field->options ?? [])->map(fn ($label, $value) => $value.'|'.$label)->implode("\n");
    };
@endphp

@section('content')
<div class="space-y-4">
    <x-card>
        <x-slot name="title">Template Maintenance & Field Dinamis</x-slot>
        <x-slot name="subtitle">Kelola grup, field pemeriksaan, checklist, dan threshold per jenis perangkat</x-slot>
        <form method="GET" class="flex flex-wrap gap-2 items-end">
            <div class="min-w-[240px]">
                <label class="block text-xs font-semibold text-gray-600 mb-1">Jenis Perangkat</label>
                <select name="device_type_id" onchange="this.form.submit()" class="w-full text-sm px-3 py-2 border border-gray-300 rounded-md">
                    @foreach($types as $type)
                        <option value="{{ $type->id }}" {{ $selectedType?->id == $type->id ? 'selected' : '' }}>{{ $type->name }} ({{ $type->category }})</option>
                    @endforeach
                </select>
            </div>
            <a href="{{ route('maintenance-templates.index') }}" class="px-3 py-2 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">Reset</a>
        </form>
    </x-card>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-4">
        <div class="xl:col-span-2 space-y-4">
            <x-card>
                <x-slot name="title">Grup & Field — {{ $selectedType?->name }}</x-slot>
                <x-slot name="subtitle">Field inilah yang muncul pada form maintenance sesuai jenis perangkat</x-slot>

                @foreach($groups as $group)
                    <div class="border border-gray-200 rounded-lg mb-4">
                        <div class="flex flex-wrap items-center justify-between gap-2 px-3 py-2 bg-gray-50 rounded-t-lg border-b border-gray-100">
                            <div class="text-sm font-bold text-sp-navy">
                                <i class="bi {{ $group->icon ?: 'bi-list-check' }}"></i>
                                {{ $group->name }}
                                <span class="text-[10px] uppercase bg-white border border-gray-200 px-2 py-0.5 rounded-full text-gray-500">{{ $group->scope }}</span>
                                @if($group->is_repeatable)<span class="text-[10px] uppercase bg-sp-primary/10 text-sp-primary px-2 py-0.5 rounded-full">repeat {{ $group->min_rows }}–{{ $group->max_rows }}</span>@endif
                            </div>
                            <div class="flex items-center gap-3 text-xs">
                                <details class="relative">
                                    <summary class="cursor-pointer text-sp-primary font-semibold">Edit</summary>
                                    <form action="{{ route('maintenance-templates.groups.update', $group) }}" method="POST" class="absolute right-0 z-20 mt-2 w-72 bg-white border border-gray-200 rounded-lg p-3 shadow-lg space-y-2">
                                        @csrf @method('PUT')
                                        <input name="name" value="{{ $group->name }}" class="w-full text-sm px-2 py-1.5 border border-gray-300 rounded-md" placeholder="Nama grup">
                                        <div class="grid grid-cols-2 gap-2">
                                            <label class="text-xs">Urutan<input type="number" name="sort_order" value="{{ $group->sort_order }}" class="w-full text-sm px-2 py-1.5 border border-gray-300 rounded-md"></label>
                                            <label class="text-xs">Min<input type="number" name="min_rows" value="{{ $group->min_rows }}" class="w-full text-sm px-2 py-1.5 border border-gray-300 rounded-md"></label>
                                            <label class="text-xs">Max<input type="number" name="max_rows" value="{{ $group->max_rows }}" class="w-full text-sm px-2 py-1.5 border border-gray-300 rounded-md"></label>
                                            <label class="flex items-center gap-1 text-xs mt-4"><input type="checkbox" name="is_repeatable" value="1" {{ $group->is_repeatable ? 'checked' : '' }}> Repeatable</label>
                                        </div>
                                        <label class="flex items-center gap-1 text-xs"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" {{ $group->is_active ? 'checked' : '' }}> Aktif</label>
                                        <button class="w-full px-3 py-1.5 text-xs font-semibold text-white bg-sp-primary rounded-md">Simpan</button>
                                    </form>
                                </details>
                                <form action="{{ route('maintenance-templates.groups.destroy', $group) }}" method="POST" onsubmit="return confirm('Hapus grup dan semua field di dalamnya?')">
                                    @csrf @method('DELETE')
                                    <button class="text-red-600 font-semibold">Hapus</button>
                                </form>
                            </div>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full text-sm min-w-max">
                                <thead><tr class="bg-white border-b border-gray-100">
                                    <th class="px-3 py-1.5 text-left font-semibold text-gray-500">Kode</th>
                                    <th class="px-3 py-1.5 text-left font-semibold text-gray-500">Label</th>
                                    <th class="px-3 py-1.5 text-left font-semibold text-gray-500">Tipe</th>
                                    <th class="px-3 py-1.5 text-left font-semibold text-gray-500">Satuan</th>
                                    <th class="px-3 py-1.5 text-left font-semibold text-gray-500">Wajib</th>
                                    <th class="px-3 py-1.5 text-left font-semibold text-gray-500">Evaluasi</th>
                                    <th class="px-3 py-1.5"></th>
                                </tr></thead>
                                <tbody class="divide-y divide-gray-50">
                                    @foreach($group->fields as $field)
                                        <tr>
                                            <td class="px-3 py-1.5 font-mono text-xs">{{ $field->code }}</td>
                                            <td class="px-3 py-1.5">{{ $field->label }}</td>
                                            <td class="px-3 py-1.5 text-xs">{{ $inputTypes[$field->input_type] ?? $field->input_type }}</td>
                                            <td class="px-3 py-1.5 text-xs">{{ $field->unit ?: '—' }}</td>
                                            <td class="px-3 py-1.5 text-xs">{{ $field->required_on_complete ? 'Wajib selesai' : ($field->required ? 'Wajib' : '—') }}</td>
                                            <td class="px-3 py-1.5 text-xs">{{ $field->is_evaluable ? ($field->threshold_code ?: 'ya') : '—' }}</td>
                                            <td class="px-3 py-1.5 text-right">
                                                <details class="relative inline-block text-left">
                                                    <summary class="cursor-pointer text-sp-primary text-xs font-semibold">Edit</summary>
                                                    <form action="{{ route('maintenance-templates.fields.update', $field) }}" method="POST" class="absolute right-0 z-30 mt-2 w-80 bg-white border border-gray-200 rounded-lg p-3 shadow-xl space-y-2">
                                                        @csrf @method('PUT')
                                                        <input type="hidden" name="code" value="{{ $field->code }}">
                                                        <input name="label" value="{{ $field->label }}" class="w-full text-sm px-2 py-1.5 border border-gray-300 rounded-md" placeholder="Label">
                                                        <div class="grid grid-cols-2 gap-2">
                                                            <select name="input_type" class="text-sm px-2 py-1.5 border border-gray-300 rounded-md">
                                                                @foreach($inputTypes as $value => $label)
                                                                    <option value="{{ $value }}" {{ $field->input_type === $value ? 'selected' : '' }}>{{ $label }}</option>
                                                                @endforeach
                                                            </select>
                                                            <input name="unit" value="{{ $field->unit }}" class="text-sm px-2 py-1.5 border border-gray-300 rounded-md" placeholder="Satuan">
                                                            <input type="number" step="any" name="min" value="{{ $field->min }}" class="text-sm px-2 py-1.5 border border-gray-300 rounded-md" placeholder="Min">
                                                            <input type="number" step="any" name="max" value="{{ $field->max }}" class="text-sm px-2 py-1.5 border border-gray-300 rounded-md" placeholder="Max">
                                                            <input type="number" name="sort_order" value="{{ $field->sort_order }}" class="text-sm px-2 py-1.5 border border-gray-300 rounded-md" placeholder="Urutan">
                                                            <input name="threshold_code" value="{{ $field->threshold_code }}" class="text-sm px-2 py-1.5 border border-gray-300 rounded-md" placeholder="Threshold code">
                                                        </div>
                                                        <textarea name="options_text" rows="3" class="w-full text-xs px-2 py-1.5 border border-gray-300 rounded-md" placeholder="Opsi: value|label per baris">{{ $optionText($field) }}</textarea>
                                                        <textarea name="help_text" rows="2" class="w-full text-xs px-2 py-1.5 border border-gray-300 rounded-md" placeholder="Bantuan">{{ $field->help_text }}</textarea>
                                                        <div class="flex flex-wrap gap-3 text-xs">
                                                            <label class="flex items-center gap-1"><input type="checkbox" name="required" value="1" {{ $field->required ? 'checked' : '' }}> Wajib</label>
                                                            <label class="flex items-center gap-1"><input type="checkbox" name="required_on_complete" value="1" {{ $field->required_on_complete ? 'checked' : '' }}> Wajib saat selesai</label>
                                                            <label class="flex items-center gap-1"><input type="checkbox" name="is_evaluable" value="1" {{ $field->is_evaluable ? 'checked' : '' }}> Evaluable</label>
                                                        </div>
                                                        <button class="w-full px-3 py-1.5 text-xs font-semibold text-white bg-sp-primary rounded-md">Simpan</button>
                                                    </form>
                                                </details>
                                                <form action="{{ route('maintenance-templates.fields.destroy', $field) }}" method="POST" class="inline" onsubmit="return confirm('Hapus field ini?')">
                                                    @csrf @method('DELETE')
                                                    <button class="text-red-600 text-xs font-semibold ml-2">Hapus</button>
                                                </form>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <details class="px-3 py-2 border-t border-gray-100">
                            <summary class="cursor-pointer text-xs font-semibold text-sp-primary">+ Tambah Field</summary>
                            <form action="{{ route('maintenance-templates.fields.store', $group) }}" method="POST" class="grid grid-cols-2 md:grid-cols-4 gap-2 mt-2">
                                @csrf
                                <input name="code" class="text-sm px-2 py-1.5 border border-gray-300 rounded-md" placeholder="kode_field" required>
                                <input name="label" class="text-sm px-2 py-1.5 border border-gray-300 rounded-md" placeholder="Label" required>
                                <select name="input_type" class="text-sm px-2 py-1.5 border border-gray-300 rounded-md">
                                    @foreach($inputTypes as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
                                </select>
                                <input name="unit" class="text-sm px-2 py-1.5 border border-gray-300 rounded-md" placeholder="Satuan">
                                <input type="number" step="any" name="min" class="text-sm px-2 py-1.5 border border-gray-300 rounded-md" placeholder="Min">
                                <input type="number" step="any" name="max" class="text-sm px-2 py-1.5 border border-gray-300 rounded-md" placeholder="Max">
                                <input name="threshold_code" class="text-sm px-2 py-1.5 border border-gray-300 rounded-md" placeholder="Threshold code">
                                <input type="number" name="sort_order" class="text-sm px-2 py-1.5 border border-gray-300 rounded-md" placeholder="Urutan">
                                <textarea name="options_text" rows="2" class="col-span-2 text-sm px-2 py-1.5 border border-gray-300 rounded-md" placeholder="Opsi (value|label per baris)"></textarea>
                                <input name="help_text" class="col-span-2 text-sm px-2 py-1.5 border border-gray-300 rounded-md" placeholder="Bantuan">
                                <label class="flex items-center gap-1 text-xs"><input type="checkbox" name="required_on_complete" value="1"> Wajib saat selesai</label>
                                <label class="flex items-center gap-1 text-xs"><input type="checkbox" name="is_evaluable" value="1"> Evaluable</label>
                                <button class="px-3 py-1.5 text-xs font-semibold text-white bg-sp-primary rounded-md">Tambah Field</button>
                            </form>
                        </details>
                    </div>
                @endforeach

                @if($groups->isEmpty())
                    <p class="text-sm text-gray-400 mb-3">Belum ada grup field untuk jenis ini.</p>
                @endif

                <details class="border border-dashed border-sp-primary/40 rounded-lg p-3">
                    <summary class="cursor-pointer text-sm font-semibold text-sp-primary">+ Tambah Grup Field</summary>
                    <form action="{{ route('maintenance-templates.groups.store') }}" method="POST" class="grid grid-cols-2 md:grid-cols-4 gap-2 mt-3">
                        @csrf
                        <select name="scope" class="text-sm px-2 py-1.5 border border-gray-300 rounded-md">
                            <option value="maintenance">Maintenance</option>
                            <option value="asset">Aset (spesifikasi)</option>
                        </select>
                        <select name="device_type_id" class="text-sm px-2 py-1.5 border border-gray-300 rounded-md">
                            <option value="">Semua jenis (pakai kategori)</option>
                            @foreach($types as $type)<option value="{{ $type->id }}" {{ $selectedType?->id == $type->id ? 'selected' : '' }}>{{ $type->name }}</option>@endforeach
                        </select>
                        <input name="category" value="{{ $selectedType?->category }}" class="text-sm px-2 py-1.5 border border-gray-300 rounded-md" placeholder="Kategori (pc/printer/ups/scanner)">
                        <input name="code" class="text-sm px-2 py-1.5 border border-gray-300 rounded-md" placeholder="kode_grup" required>
                        <input name="name" class="text-sm px-2 py-1.5 border border-gray-300 rounded-md" placeholder="Nama grup" required>
                        <input name="icon" class="text-sm px-2 py-1.5 border border-gray-300 rounded-md" placeholder="bi-icon">
                        <input type="number" name="sort_order" class="text-sm px-2 py-1.5 border border-gray-300 rounded-md" placeholder="Urutan">
                        <div class="flex items-center gap-2">
                            <label class="flex items-center gap-1 text-xs"><input type="checkbox" name="is_repeatable" value="1"> Repeatable</label>
                        </div>
                        <input type="number" name="min_rows" class="text-sm px-2 py-1.5 border border-gray-300 rounded-md" placeholder="Min baris">
                        <input type="number" name="max_rows" value="1" class="text-sm px-2 py-1.5 border border-gray-300 rounded-md" placeholder="Max baris">
                        <input name="condition_asset_field" class="text-sm px-2 py-1.5 border border-gray-300 rounded-md" placeholder="Syarat: asset_field (mis. has_battery)">
                        <input name="condition_equals" class="text-sm px-2 py-1.5 border border-gray-300 rounded-md" placeholder="Nilai syarat (mis. true)">
                        <button class="px-3 py-1.5 text-xs font-semibold text-white bg-sp-primary rounded-md">Tambah Grup</button>
                    </form>
                </details>
            </x-card>
        </div>

        <div class="space-y-4">
            <x-card>
                <x-slot name="title">Checklist — {{ $selectedType?->name }}</x-slot>
                <div class="space-y-1 mb-3 max-h-72 overflow-auto">
                    @foreach($checklists as $checklist)
                        <div class="flex items-center justify-between text-sm border border-gray-100 rounded px-2 py-1.5">
                            <div>
                                <div class="font-semibold">{{ $checklist->name }}</div>
                                <div class="text-[11px] text-gray-400 font-mono">{{ $checklist->code }} · {{ $checklist->category ?: ($checklist->deviceType?->name ?: 'semua') }}</div>
                            </div>
                            <form action="{{ route('maintenance-templates.checklists.destroy', $checklist) }}" method="POST" onsubmit="return confirm('Hapus checklist ini?')">
                                @csrf @method('DELETE')
                                <button class="text-red-600 text-xs font-semibold">Hapus</button>
                            </form>
                        </div>
                    @endforeach
                    @if($checklists->isEmpty())<p class="text-xs text-gray-400">Belum ada checklist.</p>@endif
                </div>
                <form action="{{ route('maintenance-templates.checklists.store') }}" method="POST" class="space-y-2 border-t border-gray-100 pt-3">
                    @csrf
                    <input type="hidden" name="category" value="{{ $selectedType?->category }}">
                    <input name="code" class="w-full text-sm px-2 py-1.5 border border-gray-300 rounded-md" placeholder="kode_checklist" required>
                    <input name="name" class="w-full text-sm px-2 py-1.5 border border-gray-300 rounded-md" placeholder="Nama item checklist" required>
                    <input type="number" name="sort_order" class="w-full text-sm px-2 py-1.5 border border-gray-300 rounded-md" placeholder="Urutan">
                    <button class="w-full px-3 py-1.5 text-xs font-semibold text-white bg-sp-primary rounded-md">Tambah Checklist</button>
                </form>
            </x-card>

            <x-card>
                <x-slot name="title">Threshold — {{ $selectedType?->name }}</x-slot>
                <div class="space-y-1 mb-3 max-h-80 overflow-auto">
                    @foreach($thresholds as $threshold)
                        <div class="flex items-center justify-between text-sm border border-gray-100 rounded px-2 py-1.5">
                            <div>
                                <div class="font-semibold">{{ $threshold->threshold_code }}</div>
                                <div class="text-[11px] text-gray-400">{{ $threshold->direction }} · warning {{ $threshold->warning_value }} · kritis {{ $threshold->critical_value }}</div>
                            </div>
                            <form action="{{ route('maintenance-templates.thresholds.destroy', $threshold) }}" method="POST" onsubmit="return confirm('Hapus threshold ini?')">
                                @csrf @method('DELETE')
                                <button class="text-red-600 text-xs font-semibold">Hapus</button>
                            </form>
                        </div>
                    @endforeach
                    @if($thresholds->isEmpty())<p class="text-xs text-gray-400">Belum ada threshold.</p>@endif
                </div>
                <form action="{{ route('maintenance-templates.thresholds.store') }}" method="POST" class="space-y-2 border-t border-gray-100 pt-3">
                    @csrf
                    <input type="hidden" name="category" value="{{ $selectedType?->category }}">
                    <input name="threshold_code" class="w-full text-sm px-2 py-1.5 border border-gray-300 rounded-md" placeholder="threshold_code" required>
                    <div class="grid grid-cols-2 gap-2">
                        <input type="number" step="any" name="warning_value" class="text-sm px-2 py-1.5 border border-gray-300 rounded-md" placeholder="Warning">
                        <input type="number" step="any" name="critical_value" class="text-sm px-2 py-1.5 border border-gray-300 rounded-md" placeholder="Kritis">
                    </div>
                    <select name="direction" class="w-full text-sm px-2 py-1.5 border border-gray-300 rounded-md">
                        <option value="ABOVE">ABOVE (makin tinggi makin buruk)</option>
                        <option value="BELOW">BELOW (makin rendah makin buruk)</option>
                    </select>
                    <input name="reference" class="w-full text-sm px-2 py-1.5 border border-gray-300 rounded-md" placeholder="Referensi">
                    <button class="w-full px-3 py-1.5 text-xs font-semibold text-white bg-sp-primary rounded-md">Tambah Threshold</button>
                </form>
            </x-card>
        </div>
    </div>
</div>
@endsection
