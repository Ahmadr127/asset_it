@extends('layouts.app')

@section('title', 'Jenis Perangkat')

@section('content')
<div class="space-y-4">
    <x-card padding="false">
        <x-slot name="title">Jenis Perangkat</x-slot>
        <x-slot name="subtitle">Master jenis perangkat, interval maintenance, dan template field</x-slot>
        <x-slot name="actions">
            @if(auth()->user()->hasPermission('master.manage'))
                <a href="{{ route('device-types.create') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">
                    <i class="bi bi-plus-lg"></i> Tambah Jenis
                </a>
            @endif
        </x-slot>

        <x-table :columns="['Urutan', 'Nama', 'Kode', 'Kategori', 'Interval', 'Baterai', 'Aset', 'Grup Field', 'Status', 'Aksi']" class="border-0 rounded-none shadow-none">
            @foreach($types as $type)
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-2.5 text-xs text-gray-500">{{ $type->sort_order }}</td>
                    <td class="px-4 py-2.5 font-semibold text-sp-navy">
                        <i class="bi {{ $type->icon ?: 'bi-hdd-stack' }} mr-1"></i> {{ $type->name }}
                    </td>
                    <td class="px-4 py-2.5 font-mono text-xs">{{ $type->code }}</td>
                    <td class="px-4 py-2.5">{{ \App\Http\Controllers\DeviceTypeController::CATEGORIES[$type->category] ?? $type->category }}</td>
                    <td class="px-4 py-2.5">{{ $type->maintenance_interval_days }} hari <span class="text-xs text-gray-500">({{ $type->interval_type }})</span></td>
                    <td class="px-4 py-2.5">{{ $type->has_battery ? 'Ya' : 'Tidak' }}</td>
                    <td class="px-4 py-2.5">{{ $type->assets_count }}</td>
                    <td class="px-4 py-2.5">
                        <a href="{{ route('maintenance-templates.index', ['device_type_id' => $type->id]) }}" class="text-sp-primary text-xs font-semibold hover:underline">{{ $type->field_groups_count }} grup</a>
                    </td>
                    <td class="px-4 py-2.5">
                        <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $type->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-600' }}">{{ $type->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                    </td>
                    <td class="px-4 py-2.5">
                        @if(auth()->user()->hasPermission('master.manage'))
                            <div class="flex items-center gap-2">
                                <a href="{{ route('device-types.edit', $type) }}" class="text-sp-primary hover:underline text-xs font-semibold">Edit</a>
                                <form action="{{ route('device-types.destroy', $type) }}" method="POST" onsubmit="return confirm('Hapus jenis perangkat ini?')">
                                    @csrf @method('DELETE')
                                    <button class="text-red-600 hover:underline text-xs font-semibold">Hapus</button>
                                </form>
                            </div>
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-table>
    </x-card>
</div>
@endsection
