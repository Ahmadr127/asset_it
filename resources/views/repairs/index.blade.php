@extends('layouts.app')

@section('title', 'Perbaikan')

@section('content')
<div class="space-y-4">
    <x-card padding="false">
        <x-slot name="title">Riwayat Perbaikan</x-slot>
        <x-slot name="subtitle">Catatan perbaikan, penggantian komponen, dan upgrade perangkat</x-slot>

        <form method="GET" class="px-4 py-3 border-b border-gray-100 flex flex-wrap gap-2 items-end">
            <div class="flex-1 min-w-[220px]">
                <label class="block text-xs font-semibold text-gray-600 mb-1">Pencarian</label>
                <input type="text" name="search" value="{{ $search }}" placeholder="Kode aset, komponen, vendor..."
                       class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-sp-primary/20 focus:border-sp-primary">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Aset</label>
                <select name="asset_id" class="px-3 py-1.5 text-sm border border-gray-300 rounded-md">
                    <option value="">Semua</option>
                    @foreach($assets as $asset)
                        <option value="{{ $asset->id }}" {{ request('asset_id') == $asset->id ? 'selected' : '' }}>{{ $asset->asset_code }}</option>
                    @endforeach
                </select>
            </div>
            <button class="px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark"><i class="bi bi-search"></i> Cari</button>
            <a href="{{ route('repairs.index') }}" class="px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">Reset</a>
        </form>

        <x-table :columns="['Tanggal', 'Aset', 'Tipe', 'Komponen', 'Biaya', 'Vendor', 'Teknisi', 'Aksi']" :pagination="$repairs" class="border-0 rounded-none shadow-none">
            @foreach($repairs as $repair)
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-2.5 text-xs">{{ $repair->repair_date?->format('d/m/Y') }}</td>
                    <td class="px-4 py-2.5">
                        <a href="{{ route('assets.show', $repair->asset) }}" class="font-semibold text-sp-navy hover:underline">{{ $repair->asset?->asset_code }}</a>
                        <div class="text-[11px] text-gray-400">{{ $repair->asset?->deviceType?->name }}</div>
                    </td>
                    <td class="px-4 py-2.5 text-xs">{{ $repair->repair_type }}</td>
                    <td class="px-4 py-2.5 text-xs">
                        {{ $repair->component ?: '—' }}
                        @if($repair->new_part)
                            <div class="text-[11px] text-gray-400">→ {{ $repair->new_part }}</div>
                        @endif
                    </td>
                    <td class="px-4 py-2.5 text-xs">{{ $repair->cost !== null ? 'Rp '.number_format($repair->cost, 0, ',', '.') : '—' }}</td>
                    <td class="px-4 py-2.5 text-xs">{{ $repair->vendor ?: '—' }}</td>
                    <td class="px-4 py-2.5 text-xs">{{ $repair->technician_user_id ? ($technicians->firstWhere('id', $repair->technician_user_id)?->name ?? '—') : '—' }}</td>
                    <td class="px-4 py-2.5">
                        @if(auth()->user()->hasPermission('repair.manage'))
                            <form action="{{ route('repairs.destroy', $repair) }}" method="POST" onsubmit="return confirm('Hapus catatan perbaikan ini?')">
                                @csrf @method('DELETE')
                                <button class="text-red-600 text-xs font-semibold hover:underline">Hapus</button>
                            </form>
                        @else
                            <span class="text-gray-400 text-xs">—</span>
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-table>
    </x-card>

    @if(auth()->user()->hasPermission('repair.manage'))
        <x-card>
            <x-slot name="title">Tambah Catatan Perbaikan</x-slot>
            <form action="{{ route('repairs.store') }}" method="POST">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="mb-3">
                        <label class="block text-sm font-semibold text-sp-navy mb-1">Aset <span class="text-red-500">*</span></label>
                        <select name="asset_id" class="w-full text-sm px-3 py-2 border border-gray-300 rounded-md" required>
                            <option value="">— Pilih Aset —</option>
                            @foreach($assets as $asset)
                                <option value="{{ $asset->id }}" {{ old('asset_id') == $asset->id ? 'selected' : '' }}>{{ $asset->asset_code }} — {{ $asset->deviceType?->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <x-input name="repair_date" label="Tanggal Perbaikan" type="date" :value="now()->toDateString()" :required="true" />
                    <div class="mb-3">
                        <label class="block text-sm font-semibold text-sp-navy mb-1">Tipe Perbaikan <span class="text-red-500">*</span></label>
                        <select name="repair_type" class="w-full text-sm px-3 py-2 border border-gray-300 rounded-md">
                            @foreach(['Perbaikan', 'Penggantian', 'Upgrade', 'Preventif'] as $type)
                                <option value="{{ $type }}" {{ old('repair_type', 'Perbaikan') === $type ? 'selected' : '' }}>{{ $type }}</option>
                            @endforeach
                        </select>
                    </div>

                    <x-input name="component" label="Komponen" :value="old('component')" />
                    <x-input name="old_part" label="Part Lama" :value="old('old_part')" />
                    <x-input name="new_part" label="Part Baru" :value="old('new_part')" />
                    <x-input name="new_part_serial" label="Serial Part Baru" :value="old('new_part_serial')" />
                    <x-input name="cost" label="Biaya (Rp)" type="number" step="0.01" :value="old('cost')" />
                    <x-input name="vendor" label="Vendor" :value="old('vendor')" />

                    <div class="mb-3">
                        <label class="block text-sm font-semibold text-sp-navy mb-1">Tindak Lanjut Terkait</label>
                        <select name="follow_up_id" class="w-full text-sm px-3 py-2 border border-gray-300 rounded-md">
                            <option value="">— Tidak ada —</option>
                            @foreach($followUps as $followUp)
                                <option value="{{ $followUp->id }}" {{ old('follow_up_id') == $followUp->id ? 'selected' : '' }}>{{ $followUp->title }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="block text-sm font-semibold text-sp-navy mb-1">Teknisi</label>
                        <select name="technician_user_id" class="w-full text-sm px-3 py-2 border border-gray-300 rounded-md">
                            <option value="">—</option>
                            @foreach($technicians as $technician)
                                <option value="{{ $technician->id }}" {{ old('technician_user_id', auth()->id()) == $technician->id ? 'selected' : '' }}>{{ $technician->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="md:col-span-3">
                        <label class="block text-sm font-semibold text-sp-navy mb-1">Keterangan</label>
                        <textarea name="description" rows="2" class="w-full text-sm px-3 py-2 border border-gray-300 rounded-md">{{ old('description') }}</textarea>
                    </div>
                </div>

                <div class="flex justify-end pt-2">
                    <button class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">
                        <i class="bi bi-check-lg"></i> Simpan Perbaikan
                    </button>
                </div>
            </form>
        </x-card>
    @endif
</div>
@endsection
