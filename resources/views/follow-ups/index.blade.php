@extends('layouts.app')

@section('title', 'Tindak Lanjut')

@section('content')
<div class="space-y-4">
    <x-card padding="false">
        <x-slot name="title">Tindak Lanjut</x-slot>
        <x-slot name="subtitle">Pekerjaan lanjutan dari hasil maintenance atau temuan manual</x-slot>

        <form method="GET" class="px-4 py-3 border-b border-gray-100 flex flex-wrap gap-2 items-end">
            <div class="flex-1 min-w-[200px]">
                <label class="block text-xs font-semibold text-gray-600 mb-1">Pencarian</label>
                <input type="text" name="search" value="{{ $search }}" class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md" placeholder="Judul atau PIC...">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Status</label>
                <select name="status" class="px-3 py-1.5 text-sm border border-gray-300 rounded-md">
                    <option value="open" {{ $status === 'open' ? 'selected' : '' }}>Terbuka (semua)</option>
                    <option value="late" {{ $status === 'late' ? 'selected' : '' }}>Terlambat</option>
                    @foreach($statuses as $option)
                        <option value="{{ $option }}" {{ $status === $option ? 'selected' : '' }}>{{ $option }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Prioritas</label>
                <select name="priority" class="px-3 py-1.5 text-sm border border-gray-300 rounded-md">
                    <option value="">Semua</option>
                    @foreach($priorities as $priority)
                        <option value="{{ $priority }}" {{ request('priority') === $priority ? 'selected' : '' }}>{{ $priority }}</option>
                    @endforeach
                </select>
            </div>
            <button class="px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark"><i class="bi bi-search"></i></button>
            <a href="{{ route('follow-ups.index') }}" class="px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">Reset</a>
        </form>

        <x-table :columns="['Judul', 'Aset', 'Prioritas', 'Status', 'PIC', 'Target', 'Aksi']" :pagination="$followUps" class="border-0 rounded-none shadow-none">
            @foreach($followUps as $followUp)
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-2.5">
                        <div class="font-semibold text-sp-navy">{{ $followUp->title }}</div>
                        @if($followUp->is_auto_generated)<span class="text-[10px] uppercase text-gray-400">otomatis</span>@endif
                    </td>
                    <td class="px-4 py-2.5 text-xs">{{ $followUp->asset?->asset_code ?: '—' }}</td>
                    <td class="px-4 py-2.5">
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $followUp->priority === 'Kritis' ? 'bg-red-100 text-red-700' : ($followUp->priority === 'Tinggi' ? 'bg-orange-100 text-orange-700' : 'bg-gray-100 text-gray-600') }}">{{ $followUp->priority }}</span>
                    </td>
                    <td class="px-4 py-2.5 text-xs">{{ $followUp->status }}</td>
                    <td class="px-4 py-2.5 text-xs">{{ $followUp->pic_name ?: $followUp->pic?->name ?: '—' }}</td>
                    <td class="px-4 py-2.5 text-xs {{ $followUp->target_date && $followUp->target_date->isPast() && $followUp->isOpen() ? 'text-red-600 font-semibold' : '' }}">{{ $followUp->target_date?->format('d/m/Y') ?: '—' }}</td>
                    <td class="px-4 py-2.5">
                        <details class="relative inline-block">
                            <summary class="cursor-pointer text-sp-primary text-xs font-semibold">Ubah</summary>
                            <div class="absolute right-0 z-30 mt-2 w-80 bg-white border border-gray-200 rounded-lg p-3 shadow-xl">
                                <form action="{{ route('follow-ups.update', $followUp) }}" method="POST" class="space-y-2">
                                    @csrf @method('PUT')
                                    <input name="title" value="{{ $followUp->title }}" class="w-full text-sm px-2 py-1.5 border border-gray-300 rounded-md" required>
                                    <textarea name="description" rows="2" class="w-full text-sm px-2 py-1.5 border border-gray-300 rounded-md" placeholder="Deskripsi">{{ $followUp->description }}</textarea>
                                    <div class="grid grid-cols-2 gap-2">
                                        <select name="priority" class="text-sm px-2 py-1.5 border border-gray-300 rounded-md">
                                            @foreach($priorities as $priority)<option value="{{ $priority }}" {{ $followUp->priority === $priority ? 'selected' : '' }}>{{ $priority }}</option>@endforeach
                                        </select>
                                        <select name="status" class="text-sm px-2 py-1.5 border border-gray-300 rounded-md">
                                            @foreach($statuses as $option)<option value="{{ $option }}" {{ $followUp->status === $option ? 'selected' : '' }}>{{ $option }}</option>@endforeach
                                        </select>
                                        <input type="date" name="target_date" value="{{ $followUp->target_date?->format('Y-m-d') }}" class="text-sm px-2 py-1.5 border border-gray-300 rounded-md">
                                        <input name="pic_name" value="{{ $followUp->pic_name }}" class="text-sm px-2 py-1.5 border border-gray-300 rounded-md" placeholder="PIC">
                                    </div>
                                    <textarea name="resolution" rows="2" class="w-full text-sm px-2 py-1.5 border border-gray-300 rounded-md" placeholder="Resolusi">{{ $followUp->resolution }}</textarea>
                                    <input type="hidden" name="asset_id" value="{{ $followUp->asset_id }}">
                                    <button class="w-full px-3 py-1.5 text-xs font-semibold text-white bg-sp-primary rounded-md">Simpan</button>
                                </form>
                                <form action="{{ route('follow-ups.destroy', $followUp) }}" method="POST" class="mt-2" onsubmit="return confirm('Hapus tindak lanjut ini?')">
                                    @csrf @method('DELETE')
                                    <button class="w-full px-3 py-1.5 text-xs font-semibold text-red-600 border border-red-200 rounded-md">Hapus</button>
                                </form>
                            </div>
                        </details>
                    </td>
                </tr>
            @endforeach
        </x-table>
    </x-card>

    @if(auth()->user()->hasPermission('followup.manage'))
        <x-card>
            <x-slot name="title">Tambah Tindak Lanjut</x-slot>
            <form action="{{ route('follow-ups.store') }}" method="POST" class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
                @csrf
                <div class="md:col-span-2"><label class="block text-xs font-semibold text-gray-600 mb-1">Judul</label><input name="title" class="w-full text-sm px-3 py-2 border border-gray-300 rounded-md" required></div>
                <div><label class="block text-xs font-semibold text-gray-600 mb-1">Aset</label>
                    <select name="asset_id" class="w-full text-sm px-3 py-2 border border-gray-300 rounded-md">
                        <option value="">—</option>
                        @foreach($assets as $asset)<option value="{{ $asset->id }}">{{ $asset->asset_code }}</option>@endforeach
                    </select>
                </div>
                <div><label class="block text-xs font-semibold text-gray-600 mb-1">Prioritas</label>
                    <select name="priority" class="w-full text-sm px-3 py-2 border border-gray-300 rounded-md">@foreach($priorities as $priority)<option value="{{ $priority }}">{{ $priority }}</option>@endforeach</select>
                </div>
                <div><label class="block text-xs font-semibold text-gray-600 mb-1">PIC</label><input name="pic_name" class="w-full text-sm px-3 py-2 border border-gray-300 rounded-md"></div>
                <div><label class="block text-xs font-semibold text-gray-600 mb-1">Target</label><input type="date" name="target_date" class="w-full text-sm px-3 py-2 border border-gray-300 rounded-md"></div>
                <div class="md:col-span-2"><label class="block text-xs font-semibold text-gray-600 mb-1">Deskripsi</label><input name="description" class="w-full text-sm px-3 py-2 border border-gray-300 rounded-md"></div>
                <button class="px-4 py-2 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">Simpan</button>
            </form>
        </x-card>
    @endif
</div>
@endsection
