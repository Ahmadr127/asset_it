@extends('layouts.app')

@section('title', $asset->exists ? 'Edit Aset' : 'Tambah Aset')

@php
    $masterType = $masterAssetType ?? ['id' => null, 'name' => 'F/A PERALATAN KOMPUTER'];
    $apiTypes = $options['assetTypes'] ?? collect();
    $apiLocations = $options['locations'] ?? collect();
    $apiStatuses = $options['statuses'] ?? collect();
    $apiConditions = $options['conditions'] ?? collect();
    $payload = $asset->api_payload ?? [];

    $matchId = function ($rows, $label) {
        if (! $label) return null;
        foreach ($rows as $row) {
            if (($row['name'] ?? null) === $label) return $row['id'];
        }
        return null;
    };

    // Tipe selalu tipe master yang dikelola aplikasi ini. Saat edit aset lama
    // bertipe lain, form tetap memakai tipe terkonfigurasi.
    $defaultTypeId = $masterType['id'] ?? ($apiTypes->first()['id'] ?? null);
    $payloadTypeId = $payload['asset_type_id'] ?? null;
    $payloadTypeExists = $payloadTypeId !== null
        && $apiTypes->contains(fn ($type) => (string) $type['id'] === (string) $payloadTypeId);
    $selectedTypeId = old('asset_type_id', $payloadTypeExists ? $payloadTypeId : $defaultTypeId);
    $selectedTypeName = $masterType['name'] ?? ($apiTypes->first()['name'] ?? null);

    $selected = [
        'asset_type_id' => $selectedTypeId,
        'api_location_id' => old('api_location_id', $payload['location_id'] ?? $matchId($apiLocations, $asset->location_label)),
        'status_id' => old('status_id', $payload['status_id'] ?? $matchId($apiStatuses, $asset->asset_status)),
        'condition_id' => old('condition_id', $payload['condition_id'] ?? $matchId($apiConditions, $asset->condition_label)),
    ];
@endphp

@section('content')
<div class="max-w-5xl mx-auto">
    <x-card>
        <x-slot name="title">{{ $asset->exists ? 'Edit Aset' : 'Tambah Aset' }}</x-slot>
        <x-slot name="subtitle">Data master dikirim ke API assets_rs, profil PM disimpan lokal</x-slot>
        <x-slot name="actions">
            <a href="{{ $asset->exists ? route('assets.show', $asset) : route('assets.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
        </x-slot>

        <form action="{{ $asset->exists ? route('assets.update', $asset) : route('assets.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            @if($asset->exists) @method('PUT') @endif

            <h4 class="text-sm font-bold text-sp-navy mb-2 border-b border-gray-100 pb-1 flex items-center gap-2"><i class="bi bi-cloud-upload"></i> Data Master Aset (assets_rs)</h4>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 mb-4">
                <div class="lg:col-span-2">
                    <x-input name="nama_fixed_asset" label="Nama Aset" :value="$asset->asset_name" :required="true" help="Nama perangkat pada master aset" />
                </div>
                <x-input name="kode_manual" label="Kode Aset RS" :value="$asset->api_payload['kode_manual'] ?? $asset->asset_code" help="Kosongkan agar mengikuti kode API" />
                <x-input name="kode" label="Kode Lama" :value="$payload['kode'] ?? null" />
                <x-input name="asset_number" label="Asset Number" :value="$asset->asset_number" />
                <x-input name="po" label="Nomor PO" :value="$asset->po" />

                <div class="mb-3">
                    <label class="block text-sm font-semibold text-sp-navy mb-1">Tipe Aset (API)</label>
                    @if($selectedTypeId)
                        <input type="hidden" name="asset_type_id" value="{{ $selectedTypeId }}">
                        <div class="w-full text-sm px-3 py-2 border border-gray-200 bg-gray-50 rounded-md font-semibold text-sp-navy">
                            {{ $selectedTypeName ?: 'F/A PERALATAN KOMPUTER' }}
                        </div>
                        <p class="mt-1 text-[11px] text-gray-500">Terkunci: aplikasi ini hanya mengelola aset tipe tersebut di master assets_rs.</p>
                    @else
                        <x-searchable-select name="asset_type_id" :options="collect($apiTypes)->map(fn($t) => ['value' => $t['id'], 'label' => $t['name']])" :selected="$selectedTypeId" placeholder="— Pilih —" />
                    @endif
                </div>

                <div class="mb-3">
                    <label class="block text-sm font-semibold text-sp-navy mb-1">Lokasi (API)</label>
                    <x-searchable-select name="api_location_id" :options="collect($apiLocations)->map(fn($l) => ['value' => $l['id'], 'label' => $l['name']])" :selected="$selected['api_location_id']" placeholder="— Pilih —" />
                </div>

                <div class="mb-3">
                    <label class="block text-sm font-semibold text-sp-navy mb-1">Status Aset (API)</label>
                    <x-searchable-select name="status_id" :options="collect($apiStatuses)->map(fn($s) => ['value' => $s['id'], 'label' => $s['name']])" :selected="$selected['status_id']" placeholder="— Pilih —" />
                </div>

                <div class="mb-3">
                    <label class="block text-sm font-semibold text-sp-navy mb-1">Kondisi Aset (API)</label>
                    <x-searchable-select name="condition_id" :options="collect($apiConditions)->map(fn($c) => ['value' => $c['id'], 'label' => $c['name']])" :selected="$selected['condition_id']" placeholder="— Pilih —" />
                </div>

                <div class="mb-3">
                    <label class="block text-sm font-semibold text-sp-navy mb-1">Merek (API)</label>
                    <input type="text" name="brand" value="{{ old('brand', $asset->brand) }}" list="brand-list" class="w-full text-sm px-3 py-2 border border-gray-300 rounded-md">
                    <datalist id="brand-list">
                        @foreach($options['brands'] ?? [] as $brand)
                            <option value="{{ $brand['name'] }}"></option>
                        @endforeach
                    </datalist>
                </div>
                <x-input name="vendor" label="Vendor" :value="$asset->vendor" />
                <x-input name="nilai_awal" label="Nilai Awal (Rp)" type="number" step="0.01" :value="$asset->nilai_awal" />
                <x-input name="efektif_mulai" label="Efektif Mulai" type="date" :value="$asset->efektif_mulai?->format('Y-m-d')" />
                <x-input name="taksiran_umur" label="Taksiran Umur (tahun)" type="number" :value="$asset->taksiran_umur" />

                <div class="md:col-span-2 lg:col-span-3">
                    <label class="block text-sm font-semibold text-sp-navy mb-1">Deskripsi</label>
                    <textarea name="deskripsi" rows="2" class="w-full text-sm px-3 py-2 border border-gray-300 rounded-md">{{ old('deskripsi', $asset->deskripsi) }}</textarea>
                </div>

                <label class="flex items-center gap-2 text-sm text-gray-700 mt-6">
                    <input type="hidden" name="harus_dicek_fisik" value="0">
                    <input type="checkbox" name="harus_dicek_fisik" value="1" {{ old('harus_dicek_fisik', $asset->harus_dicek_fisik) ? 'checked' : '' }} class="rounded text-sp-primary">
                    Harus dicek fisik
                </label>
            </div>

            <h4 class="text-sm font-bold text-sp-navy mb-2 border-b border-gray-100 pb-1 flex items-center gap-2"><i class="bi bi-pc-display"></i> Profil Preventive Maintenance</h4>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 mb-4">
                <div class="mb-3">
                    <label class="block text-sm font-semibold text-sp-navy mb-1">Jenis Perangkat PM</label>
                    <select name="device_type_id" id="device_type_id" class="w-full text-sm px-3 py-2 border border-gray-300 rounded-md">
                        <option value="">— Belum ditentukan —</option>
                        @foreach($types as $type)
                            <option value="{{ $type->id }}" {{ old('device_type_id', $asset->device_type_id) == $type->id ? 'selected' : '' }}>{{ $type->name }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-[11px] text-gray-500">Master <span class="font-mono">assets_rs</span> tidak memiliki jenis perangkat PM. Isi manual agar field &amp; checklist maintenance dinamis muncul.</p>
                </div>

                <div class="mb-3">
                    <label class="block text-sm font-semibold text-sp-navy mb-1">Kondisi Fisik PM</label>
                    <x-searchable-select name="physical_condition" :options="collect($physicalConditions)->map(fn($c) => ['value' => $c, 'label' => $c])" :selected="old('physical_condition', $asset->physical_condition)" placeholder="—" />
                </div>

                <x-input name="hostname" label="Hostname" :value="$asset->hostname" help="Default mengikuti nama aset" />

                @if($types->firstWhere('id', $asset->device_type_id)?->category === 'pc' || ! $asset->exists)
                    <x-input name="processor" label="Prosesor" :value="$asset->processor" />
                    <x-input name="ram_gb" label="RAM (GB)" type="number" step="0.5" :value="$asset->ram_gb" />
                    <x-input name="storage_summary" label="Ringkasan Storage" :value="$asset->storage_summary" placeholder="SSD 512 GB + HDD 1 TB" />
                    <x-input name="gpu" label="GPU" :value="$asset->gpu" />
                    <x-input name="operating_system" label="Sistem Operasi" :value="$asset->operating_system" />
                @endif

                <x-input name="ip_address" label="IP Address" :value="$asset->ip_address" />
                <x-input name="mac_address" label="MAC Address" :value="$asset->mac_address" />

                <x-searchable-select name="current_location_id" label="Lokasi PM Lokal"
                    :options="$locations->map(fn($l) => ['value' => $l->id, 'label' => $l->label()])"
                    :selected="old('current_location_id', $asset->current_location_id)" placeholder="Pilih lokasi..." />

                <x-searchable-select name="current_organization_unit_id" label="Unit Kerja PM"
                    :options="$units->map(fn($u) => ['value' => $u->id, 'label' => $u->name])"
                    :selected="old('current_organization_unit_id', $asset->current_organization_unit_id)" placeholder="Pilih unit..." />

                <div class="mb-3">
                    <label class="block text-sm font-semibold text-sp-navy mb-1">Status Garansi</label>
                    <x-searchable-select name="warranty_status" :options="collect($warrantyStatuses)->map(fn($w) => ['value' => $w, 'label' => $w])" :selected="old('warranty_status', $asset->warranty_status)" placeholder="— Pilih —" />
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
                    <label class="block text-sm font-semibold text-sp-navy mb-1">Catatan PM</label>
                    <textarea name="notes" rows="2" class="w-full text-sm px-3 py-2 border border-gray-300 rounded-md">{{ old('notes', $asset->notes) }}</textarea>
                </div>
            </div>


            <div class="flex justify-end gap-2 mt-4 pt-3 border-t border-gray-100">
                <a href="{{ $asset->exists ? route('assets.show', $asset) : route('assets.index') }}" class="px-4 py-2 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">Batal</a>
                <button class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark"><i class="bi bi-check-lg"></i> Simpan Aset</button>
            </div>
        </form>
    </x-card>
</div>
@endsection
