@extends('layouts.app')

@section('title', $location->exists ? 'Edit Lokasi' : 'Tambah Lokasi')

@section('content')
<div class="max-w-full mx-auto">
    <x-card>
        <x-slot name="title">{{ $location->exists ? 'Edit Lokasi' : 'Tambah Lokasi' }}</x-slot>
        <x-slot name="subtitle">Lengkapi data lokasi di bawah ini</x-slot>
        <x-slot name="actions">
            <a href="{{ route('locations.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
        </x-slot>

        <form action="{{ $location->exists ? route('locations.update', $location) : route('locations.store') }}" method="POST">
            @csrf
            @if($location->exists) @method('PUT') @endif

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <x-input name="name" label="Nama Lokasi" :value="$location->name" :required="true" />
                <x-input name="building" label="Gedung" :value="$location->building" />
                <x-input name="floor" label="Lantai" :value="$location->floor" />
                <x-input name="room" label="Ruangan" :value="$location->room" />

                <label class="flex items-center gap-2 text-sm text-gray-700">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" {{ old('is_active', $location->is_active ?? true) ? 'checked' : '' }} class="rounded border-gray-300 text-sp-primary focus:ring-sp-primary">
                    Aktif
                </label>
            </div>

            <div class="flex justify-end gap-2 mt-4 pt-3 border-t border-gray-100">
                <a href="{{ route('locations.index') }}" class="px-4 py-2 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">Batal</a>
                <button class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">
                    <i class="bi bi-check-lg"></i> Simpan
                </button>
            </div>
        </form>
    </x-card>
</div>
@endsection
