@extends('layouts.app')

@section('title', $deviceType->exists ? 'Edit Jenis Perangkat' : 'Tambah Jenis Perangkat')

@section('content')
<div class="max-w-full mx-auto">
    <x-card>
        <x-slot name="title">{{ $deviceType->exists ? 'Edit Jenis Perangkat' : 'Tambah Jenis Perangkat' }}</x-slot>
        <x-slot name="actions">
            <a href="{{ route('device-types.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
        </x-slot>

        <form action="{{ $deviceType->exists ? route('device-types.update', $deviceType) : route('device-types.store') }}" method="POST">
            @csrf
            @if($deviceType->exists) @method('PUT') @endif

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <x-input name="name" label="Nama Jenis" :value="$deviceType->name" :required="true" />
                <x-input name="code" label="Kode" :value="$deviceType->code" :required="true" placeholder="contoh: printer" />
                <x-input name="icon" label="Ikon Bootstrap" :value="$deviceType->icon" placeholder="bi-printer" />

                <div class="mb-3">
                    <label class="block text-sm font-semibold text-sp-navy mb-1">Kategori <span class="text-red-500">*</span></label>
                    <select name="category" class="w-full text-sm px-3 py-2 border border-gray-300 rounded-md">
                        @foreach($categories as $value => $label)
                            <option value="{{ $value }}" {{ old('category', $deviceType->category ?? 'pc') === $value ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <x-input name="maintenance_interval_days" label="Interval Maintenance (hari)" type="number" :value="$deviceType->maintenance_interval_days ?? 90" :required="true" />

                <div class="mb-3">
                    <label class="block text-sm font-semibold text-sp-navy mb-1">Tipe Interval</label>
                    <select name="interval_type" class="w-full text-sm px-3 py-2 border border-gray-300 rounded-md">
                        @foreach(['Mingguan', 'Bulanan', 'Triwulanan', 'Semesteran', 'Tahunan', 'Kustom'] as $type)
                            <option value="{{ $type }}" {{ old('interval_type', $deviceType->interval_type ?? 'Triwulanan') === $type ? 'selected' : '' }}>{{ $type }}</option>
                        @endforeach
                    </select>
                </div>

                <x-input name="sort_order" label="Urutan Tampil" type="number" :value="$deviceType->sort_order ?? 0" />

                <div class="flex items-center gap-4">
                    <label class="flex items-center gap-2 text-sm text-gray-700">
                        <input type="hidden" name="has_battery" value="0">
                        <input type="checkbox" name="has_battery" value="1" {{ old('has_battery', $deviceType->has_battery ?? false) ? 'checked' : '' }} class="rounded text-sp-primary">
                        Punya Baterai
                    </label>
                    <label class="flex items-center gap-2 text-sm text-gray-700">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" {{ old('is_active', $deviceType->is_active ?? true) ? 'checked' : '' }} class="rounded text-sp-primary">
                        Aktif
                    </label>
                </div>
            </div>

            <div class="flex justify-end gap-2 mt-4 pt-3 border-t border-gray-100">
                <a href="{{ route('device-types.index') }}" class="px-4 py-2 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">Batal</a>
                <button class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark"><i class="bi bi-check-lg"></i> Simpan</button>
            </div>
        </form>
    </x-card>
</div>
@endsection
