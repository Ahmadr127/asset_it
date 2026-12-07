@extends('layouts.app')

@section('title', 'Lokasi')

@section('content')
<div class="space-y-4">
    <x-card padding="false">
        <x-slot name="title">Lokasi & Ruangan</x-slot>
        <x-slot name="subtitle">Daftar gedung, lantai, dan ruangan tempat aset ditempatkan</x-slot>
        <x-slot name="actions">
            @if(auth()->user()->hasPermission('master.manage'))
                <form action="{{ route('locations.sync') }}" method="POST" onsubmit="return confirm('Sinkronkan lokasi dari API?')" class="inline">
                    @csrf
                    <button class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">
                        <i class="bi bi-arrow-repeat"></i> Sinkron API
                    </button>
                </form>
                <a href="{{ route('locations.create') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark transition-colors">
                    <i class="bi bi-plus-lg"></i> Tambah Lokasi
                </a>
            @endif
        </x-slot>

        <form method="GET" class="px-4 py-3 border-b border-gray-100 flex flex-wrap gap-2 items-end">
            <div class="flex-1 min-w-[220px]">
                <label class="block text-xs font-semibold text-gray-600 mb-1">Pencarian</label>
                <input type="text" name="search" value="{{ $search }}" placeholder="Nama, gedung, atau ruangan..."
                       class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-sp-primary/20 focus:border-sp-primary">
            </div>
            <button class="px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">
                <i class="bi bi-search"></i> Cari
            </button>
            @if($search)
                <a href="{{ route('locations.index') }}" class="px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">Reset</a>
            @endif
        </form>

        <x-table :columns="['Nama', 'Gedung', 'Lantai', 'Ruangan', 'Status', 'Aksi']" :pagination="$locations" class="border-0 rounded-none shadow-none">
            @foreach($locations as $location)
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-2.5 font-semibold text-sp-navy">{{ $location->name }}</td>
                    <td class="px-4 py-2.5">{{ $location->building ?: '—' }}</td>
                    <td class="px-4 py-2.5">{{ $location->floor ?: '—' }}</td>
                    <td class="px-4 py-2.5">{{ $location->room ?: '—' }}</td>
                    <td class="px-4 py-2.5">
                        <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $location->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-600' }}">
                            {{ $location->is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </td>
                    <td class="px-4 py-2.5">
                        @if(auth()->user()->hasPermission('master.manage'))
                            <div class="flex items-center gap-2">
                                <a href="{{ route('locations.edit', $location) }}" class="text-sp-primary hover:underline text-xs font-semibold">Edit</a>
                                <form action="{{ route('locations.destroy', $location) }}" method="POST" onsubmit="return confirm('Hapus lokasi ini?')">
                                    @csrf @method('DELETE')
                                    <button class="text-red-600 hover:underline text-xs font-semibold">Hapus</button>
                                </form>
                            </div>
                        @else
                            <span class="text-gray-400 text-xs">—</span>
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-table>
    </x-card>
</div>
@endsection
