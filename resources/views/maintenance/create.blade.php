@extends('layouts.app')

@section('title', 'Buat Maintenance')

@section('content')
<div class="max-w-5xl mx-auto space-y-4">
    @if(! $asset)
        <x-card>
            <x-slot name="title">Pilih Aset</x-slot>
            <x-slot name="subtitle">Pilih perangkat yang akan di-maintenance</x-slot>
            <form method="GET" action="{{ route('maintenance.create') }}" class="grid grid-cols-1 md:grid-cols-3 gap-3 items-end">
                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Aset</label>
                    <select name="asset_id" class="w-full text-sm px-3 py-2 border border-gray-300 rounded-md" required>
                        <option value="">— Pilih Aset —</option>
                        @foreach($assets as $option)
                            <option value="{{ $option->id }}">{{ $option->asset_code }} — {{ $option->deviceType?->name }} — {{ trim(($option->brand ?? '').' '.($option->model ?? '')) }}</option>
                        @endforeach
                    </select>
                </div>
                <button class="px-4 py-2 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">Lanjut</button>
            </form>
            <p class="text-xs text-gray-400 mt-3">Form pemeriksaan akan menyesuaikan jenis perangkat yang dipilih.</p>
        </x-card>
    @else
        @include('maintenance._form')
    @endif
</div>
@endsection
