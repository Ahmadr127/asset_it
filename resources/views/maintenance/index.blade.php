@extends('layouts.app')

@section('title', 'Maintenance')

@section('content')
<div class="space-y-4">
    <x-card padding="false">
        <x-slot name="title">Preventive Maintenance</x-slot>
        <x-slot name="subtitle">Riwayat pemeriksaan dan perawatan perangkat</x-slot>
        <x-slot name="actions">
            @if(auth()->user()->hasPermission('maintenance.create'))
                <a href="{{ route('maintenance.create') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">
                    <i class="bi bi-plus-lg"></i> Buat Maintenance
                </a>
            @endif
        </x-slot>

        <form method="GET" class="px-4 py-3 border-b border-gray-100 grid grid-cols-1 md:grid-cols-6 gap-2 items-end">
            <div class="md:col-span-2">
                <label class="block text-xs font-semibold text-gray-600 mb-1">Pencarian</label>
                <input type="text" name="search" value="{{ $search }}" placeholder="Nomor, kode aset, pengguna..."
                       class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Bulan</label>
                <input type="month" name="month" value="{{ $month }}" class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md">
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
                <select name="status" class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md">
                    <option value="">Semua</option>
                    @foreach($statuses as $status)
                        <option value="{{ $status }}" {{ request('status') === $status ? 'selected' : '' }}>{{ $status }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex gap-2">
                <button class="px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark"><i class="bi bi-search"></i></button>
                <a href="{{ route('maintenance.index') }}" class="px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">Reset</a>
            </div>
        </form>

        <x-table :columns="['Nomor', 'Tanggal', 'Aset', 'Jenis', 'Teknisi', 'Hasil', 'Status', 'Approval', 'Aksi']" :pagination="$records" class="border-0 rounded-none shadow-none">
            @foreach($records as $record)
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-2.5 font-semibold text-sp-navy">
                        <a href="{{ route('maintenance.show', $record) }}" class="hover:underline">{{ $record->maintenance_no }}</a>
                    </td>
                    <td class="px-4 py-2.5 text-xs">{{ $record->maintenance_date->format('d/m/Y') }}</td>
                    <td class="px-4 py-2.5">
                        <div class="font-semibold">{{ $record->asset_code_snapshot }}</div>
                        <div class="text-[11px] text-gray-400">{{ $record->pic_name_snapshot ?: '—' }}</div>
                    </td>
                    <td class="px-4 py-2.5 text-xs">{{ $record->device_type_snapshot ?: $record->asset?->deviceType?->name }}</td>
                    <td class="px-4 py-2.5 text-xs">{{ $record->technician?->name ?: '—' }}</td>
                    <td class="px-4 py-2.5">
                        @php
                            $healthColor = match($record->evaluated_status) {
                                'BAIK' => 'bg-emerald-100 text-emerald-700',
                                'PERHATIAN' => 'bg-amber-100 text-amber-700',
                                'KRITIS' => 'bg-red-100 text-red-700',
                                default => 'bg-gray-100 text-gray-600',
                            };
                        @endphp
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $healthColor }}">{{ str_replace('_', ' ', $record->evaluated_status) }}</span>
                    </td>
                    <td class="px-4 py-2.5 text-xs">{{ $record->status }}</td>
                    <td class="px-4 py-2.5 text-xs">
                        @if($record->approval_status === 'Menunggu Persetujuan')
                            <span class="text-amber-600 font-semibold">Menunggu</span>
                        @else
                            {{ $record->approval_status }}
                        @endif
                    </td>
                    <td class="px-4 py-2.5">
                        <div class="flex items-center gap-2">
                            <a href="{{ route('maintenance.show', $record) }}" class="text-sp-primary text-xs font-semibold hover:underline">Detail</a>
                            <a href="{{ route('maintenance.print', $record) }}" target="_blank" class="text-gray-500 text-xs font-semibold hover:underline">Cetak</a>
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-table>
    </x-card>
</div>
@endsection
