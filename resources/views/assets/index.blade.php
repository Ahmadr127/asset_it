@extends('layouts.app')

@section('title', 'Master Aset')

@section('content')
<div class="space-y-4">
    <x-card padding="false">
        <x-slot name="title">Master Aset</x-slot>
        <x-slot name="subtitle">Seluruh perangkat yang dikelola tim IT</x-slot>
        <x-slot name="actions">
            @if(auth()->user()->hasPermission('asset.create'))
                <a href="{{ route('assets.create') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">
                    <i class="bi bi-plus-lg"></i> Tambah Aset
                </a>
            @endif
        </x-slot>

        <form method="GET" class="px-4 py-3 border-b border-gray-100 grid grid-cols-1 md:grid-cols-2 xl:grid-cols-6 gap-2 items-end">
            <div class="xl:col-span-2">
                <label class="block text-xs font-semibold text-gray-600 mb-1">Pencarian</label>
                <input type="text" name="search" value="{{ $search }}" placeholder="Kode, hostname, serial, merek..."
                       class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-sp-primary/20 focus:border-sp-primary">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Jenis</label>
                <select name="device_type_id" class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md">
                    <option value="">Semua</option>
                    @foreach($types as $type)
                        <option value="{{ $type->id }}" {{ request('device_type_id') == $type->id ? 'selected' : '' }}>{{ $type->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Status</label>
                <select name="asset_status" class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md">
                    <option value="">Semua</option>
                    @foreach($statuses as $status)
                        <option value="{{ $status }}" {{ request('asset_status') === $status ? 'selected' : '' }}>{{ $status }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Kesehatan</label>
                <select name="health" class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md">
                    <option value="">Semua</option>
                    @foreach(['BAIK', 'PERHATIAN', 'KRITIS', 'BELUM_DIEVALUASI'] as $health)
                        <option value="{{ $health }}" {{ request('health') === $health ? 'selected' : '' }}>{{ str_replace('_', ' ', $health) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-center gap-2">
                <label class="flex items-center gap-1.5 text-xs font-semibold text-gray-600">
                    <input type="checkbox" name="due" value="1" {{ request('due') ? 'checked' : '' }} class="rounded text-sp-primary"> Jatuh tempo
                </label>
                <button class="px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark"><i class="bi bi-search"></i></button>
                <a href="{{ route('assets.index') }}" class="px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">Reset</a>
            </div>
        </form>

        <x-table :columns="['Kode Aset', 'Jenis', 'Merek / Model', 'Pengguna', 'Lokasi', 'Kesehatan', 'Jadwal Berikutnya', 'Status', 'Aksi']" :pagination="$assets" class="border-0 rounded-none shadow-none">
            @foreach($assets as $asset)
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-2.5">
                        <a href="{{ route('assets.show', $asset) }}" class="font-semibold text-sp-navy hover:underline">{{ $asset->asset_code }}</a>
                        @if($asset->hostname && $asset->hostname !== $asset->asset_code)
                            <div class="text-[11px] text-gray-400">{{ $asset->hostname }}</div>
                        @endif
                    </td>
                    <td class="px-4 py-2.5">{{ $asset->deviceType?->name }}</td>
                    <td class="px-4 py-2.5">{{ trim(($asset->brand ?? '').' '.($asset->model ?? '')) ?: '—' }}</td>
                    <td class="px-4 py-2.5">{{ $asset->currentEmployee?->full_name ?: '—' }}</td>
                    <td class="px-4 py-2.5">{{ $asset->currentLocation?->label() ?: ($asset->location?->label() ?: '—') }}</td>
                    <td class="px-4 py-2.5">
                        @php
                            $healthColor = match($asset->current_health_status) {
                                'BAIK' => 'bg-emerald-100 text-emerald-700',
                                'PERHATIAN' => 'bg-amber-100 text-amber-700',
                                'KRITIS' => 'bg-red-100 text-red-700',
                                default => 'bg-gray-100 text-gray-600',
                            };
                        @endphp
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $healthColor }}">{{ str_replace('_', ' ', $asset->current_health_status) }}</span>
                    </td>
                    <td class="px-4 py-2.5 text-xs">
                        {{ $asset->next_maintenance_date?->format('d/m/Y') ?: '—' }}
                        @if($asset->next_maintenance_date && $asset->next_maintenance_date->isPast())
                            <span class="ml-1 text-red-600 font-semibold">terlambat</span>
                        @endif
                    </td>
                    <td class="px-4 py-2.5"><span class="text-xs">{{ $asset->asset_status }}</span></td>
                    <td class="px-4 py-2.5">
                        <div class="flex items-center gap-2">
                            <a href="{{ route('assets.show', $asset) }}" class="text-sp-primary hover:underline text-xs font-semibold">Detail</a>
                            @if(auth()->user()->hasPermission('maintenance.create'))
                                <a href="{{ route('maintenance.create', ['asset_id' => $asset->id]) }}" class="text-emerald-600 hover:underline text-xs font-semibold">Maintenance</a>
                            @endif
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-table>
    </x-card>
</div>
@endsection
