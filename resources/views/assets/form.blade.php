@extends('layouts.app')

@section('title', $asset->exists ? 'Edit Aset' : 'Tambah Aset')

@section('content')
<div class="max-w-5xl mx-auto">
    <x-card>
        <x-slot name="title">{{ $asset->exists ? 'Edit Aset' : 'Tambah Aset' }}</x-slot>
        <x-slot name="subtitle">Data inventaris dan spesifikasi perangkat</x-slot>
        <x-slot name="actions">
            <a href="{{ $asset->exists ? route('assets.show', $asset) : route('assets.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
        </x-slot>

        <form action="{{ $asset->exists ? route('assets.update', $asset) : route('assets.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            @if($asset->exists) @method('PUT') @endif

            <h4 class="text-sm font-bold text-sp-navy mb-2 border-b border-gray-100 pb-1">Identitas Perangkat</h4>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 mb-4">
                <x-input name="asset_code" label="Kode Aset" :value="$asset->asset_code" help="Kosongkan untuk dibuat otomatis" />
                <x-input name="inventory_number" label="Nomor Inventaris" :value="$asset->inventory_number" />
                <x-input name="hostname" label="Hostname" :value="$asset->hostname" help="Default sama dengan kode aset" />

                <div class="mb-3">
                    <label class="block text-sm font-semibold text-sp-navy mb-1">Jenis Perangkat <span class="text-red-500">*</span></label>
                    <select name="device_type_id" id="device_type_id" class="w-full text-sm px-3 py-2 border border-gray-300 rounded-md" required>
                        @foreach($types as $type)
                            <option value="{{ $type->id }}" {{ old('device_type_id', $asset->device_type_id) == $type->id ? 'selected' : '' }}>{{ $type->name }}</option>
                        @endforeach
                    </select>
                </div>

                <x-input name="brand" label="Merek" :value="$asset->brand" />
                <x-input name="model" label="Model" :value="$asset->model" />
                <x-input name="serial_number" label="Serial Number" :value="$asset->serial_number" />

                @if($types->firstWhere('id', $asset->device_type_id)?->category === 'pc' || ! $asset->exists)
                    <x-input name="processor" label="Prosesor" :value="$asset->processor" />
                    <x-input name="ram_gb" label="RAM (GB)" type="number" step="0.5" :value="$asset->ram_gb" />
                    <x-input name="storage_summary" label="Ringkasan Storage" :value="$asset->storage_summary" placeholder="SSD 512 GB + HDD 1 TB" />
                    <x-input name="gpu" label="GPU" :value="$asset->gpu" />
                    <x-input name="operating_system" label="Sistem Operasi" :value="$asset->operating_system" />
                @endif

                <x-input name="ip_address" label="IP Address" :value="$asset->ip_address" />
                <x-input name="mac_address" label="MAC Address" :value="$asset->mac_address" />
            </div>

            <h4 class="text-sm font-bold text-sp-navy mb-2 border-b border-gray-100 pb-1">Penempatan & Status</h4>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 mb-4">
                <x-searchable-select name="location_id" label="Lokasi"
                    :options="$locations->map(fn($l) => ['value' => $l->id, 'label' => $l->label()])"
                    :selected="old('location_id', $asset->location_id)" placeholder="Pilih lokasi..." />

                <x-searchable-select name="current_employee_id" label="Pengguna Utama"
                    :options="$employees->map(fn($e) => ['value' => $e->id, 'label' => $e->full_name.' — '.$e->nik])"
                    :selected="old('current_employee_id', $asset->current_employee_id)" placeholder="Belum ada pengguna..." />

                <x-searchable-select name="current_organization_unit_id" label="Unit Kerja"
                    :options="$units->map(fn($u) => ['value' => $u->id, 'label' => $u->name])"
                    :selected="old('current_organization_unit_id', $asset->current_organization_unit_id)" placeholder="Pilih unit..." />

                <div class="mb-3">
                    <label class="block text-sm font-semibold text-sp-navy mb-1">Status Aset <span class="text-red-500">*</span></label>
                    <select name="asset_status" class="w-full text-sm px-3 py-2 border border-gray-300 rounded-md">
                        @foreach($statuses as $status)
                            <option value="{{ $status }}" {{ old('asset_status', $asset->asset_status) === $status ? 'selected' : '' }}>{{ $status }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label class="block text-sm font-semibold text-sp-navy mb-1">Kondisi Fisik</label>
                    <select name="physical_condition" class="w-full text-sm px-3 py-2 border border-gray-300 rounded-md">
                        <option value="">—</option>
                        @foreach($conditions as $condition)
                            <option value="{{ $condition }}" {{ old('physical_condition', $asset->physical_condition) === $condition ? 'selected' : '' }}>{{ $condition }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label class="block text-sm font-semibold text-sp-navy mb-1">Status Garansi</label>
                    <select name="warranty_status" class="w-full text-sm px-3 py-2 border border-gray-300 rounded-md">
                        @foreach($warrantyStatuses as $warranty)
                            <option value="{{ $warranty }}" {{ old('warranty_status', $asset->warranty_status) === $warranty ? 'selected' : '' }}>{{ $warranty }}</option>
                        @endforeach
                    </select>
                </div>

                <x-input name="purchase_date" label="Tanggal Pembelian" type="date" :value="$asset->purchase_date?->format('Y-m-d')" />
                <x-input name="warranty_until" label="Garansi Sampai" type="date" :value="$asset->warranty_until?->format('Y-m-d')" />
                <x-input name="maintenance_interval_days" label="Interval Maintenance (hari)" type="number" :value="$asset->maintenance_interval_days" help="Kosongkan untuk mengikuti jenis perangkat" />

                <div class="mb-3">
                    <label class="block text-sm font-semibold text-sp-navy mb-1">Foto Perangkat</label>
                    <input type="file" name="photo" accept="image/*" class="w-full text-sm">
                    @if($asset->photo_path)
                        <img src="{{ asset('storage/'.$asset->photo_path) }}" class="mt-2 h-16 rounded border" alt="Foto">
                    @endif
                </div>

                <label class="flex items-center gap-2 text-sm text-gray-700 mt-6">
                    <input type="hidden" name="has_battery" value="0">
                    <input type="checkbox" name="has_battery" value="1" {{ old('has_battery', $asset->has_battery) ? 'checked' : '' }} class="rounded text-sp-primary">
                    Memiliki Baterai
                </label>

                <div class="md:col-span-2 lg:col-span-3">
                    <label class="block text-sm font-semibold text-sp-navy mb-1">Catatan</label>
                    <textarea name="notes" rows="2" class="w-full text-sm px-3 py-2 border border-gray-300 rounded-md">{{ old('notes', $asset->notes) }}</textarea>
                </div>
            </div>

            <h4 class="text-sm font-bold text-sp-navy mb-2 border-b border-gray-100 pb-1">Spesifikasi Tambahan per Jenis</h4>
            <x-dynamic-fields :groups="$groups" :values="$values" />

            <div class="flex justify-end gap-2 mt-4 pt-3 border-t border-gray-100">
                <a href="{{ $asset->exists ? route('assets.show', $asset) : route('assets.index') }}" class="px-4 py-2 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">Batal</a>
                <button class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark"><i class="bi bi-check-lg"></i> Simpan Aset</button>
            </div>
        </form>
    </x-card>
</div>
@endsection
