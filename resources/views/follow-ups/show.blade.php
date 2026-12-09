@extends('layouts.app')

@section('title', 'Tindak Lanjut — '.$followUp->title)

@section('content')
<div class="space-y-4">
    <x-card>
        <x-slot name="title">{{ $followUp->title }}</x-slot>
        <x-slot name="subtitle">
            {{ $followUp->asset?->asset_code }} · {{ $followUp->asset?->asset_name }}
        </x-slot>
        <x-slot name="actions">
            <a href="{{ route('follow-ups.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
        </x-slot>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
            <div><span class="text-gray-500">Status:</span> <span class="font-semibold">{{ $followUp->status }}</span></div>
            <div><span class="text-gray-500">Prioritas:</span> <span class="font-semibold">{{ $followUp->priority }}</span></div>
            <div><span class="text-gray-500">PIC:</span> <span class="font-semibold">{{ $followUp->pic_name ?: '—' }}</span></div>
            <div><span class="text-gray-500">Sumber:</span> <span class="font-semibold">{{ $followUp->record?->maintenance_no ?: ($followUp->is_auto_generated ? 'Otomatis' : 'Manual') }}</span></div>
            <div class="md:col-span-2"><span class="text-gray-500">Deskripsi:</span> <span class="font-semibold">{{ $followUp->description ?: '—' }}</span></div>
            @if($followUp->resolution)
                <div class="md:col-span-2"><span class="text-gray-500">Resolusi:</span> <span class="font-semibold">{{ $followUp->resolution }}</span></div>
            @endif
        </div>
    </x-card>

    <x-card>
        <x-slot name="title">Perbaikan / Penggantian Terkait</x-slot>
        <x-slot name="subtitle">{{ $followUp->repairs->count() }} aksi</x-slot>

        <x-table :columns="['Tanggal', 'Tipe', 'Komponen', 'Biaya', 'Vendor', 'Teknisi', 'Aksi']" :pagination="null" class="border-0 rounded-none shadow-none" empty="Belum ada aksi perbaikan/penggantian.">
            @foreach($followUp->repairs as $repair)
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-2.5 text-xs">{{ $repair->repair_date?->format('d/m/Y') }}</td>
                    <td class="px-4 py-2.5 text-xs font-semibold">{{ $repair->repair_type }}</td>
                    <td class="px-4 py-2.5 text-xs">{{ $repair->component ?: '—' }} @if($repair->new_part) (baru: {{ $repair->new_part }}) @endif</td>
                    <td class="px-4 py-2.5 text-xs">{{ $repair->cost ? number_format($repair->cost, 0, ',', '.') : '—' }}</td>
                    <td class="px-4 py-2.5 text-xs">{{ $repair->vendor ?: '—' }}</td>
                    <td class="px-4 py-2.5 text-xs">{{ $repair->technician?->name ?: '—' }}</td>
                    <td class="px-4 py-2.5">
                        <form action="{{ route('repairs.destroy', $repair) }}" method="POST" class="inline" onsubmit="return confirm('Hapus?')">
                            @csrf @method('DELETE')
                            <button class="text-red-600 hover:underline text-xs font-semibold">Hapus</button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </x-table>

        @if(auth()->user()->hasPermission('repair.manage'))
        <div class="mt-4 border-t border-gray-100 pt-4">
            <h4 class="text-sm font-bold text-sp-navy mb-2">Tambah Perbaikan / Penggantian</h4>
            <form action="{{ route('repairs.store') }}" method="POST" class="grid grid-cols-1 md:grid-cols-3 gap-3">
                @csrf
                <input type="hidden" name="asset_id" value="{{ $followUp->asset_id }}">
                <input type="hidden" name="follow_up_id" value="{{ $followUp->id }}">
                <input type="hidden" name="maintenance_record_id" value="{{ $followUp->maintenance_record_id }}">
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Tanggal</label>
                    <input type="date" name="repair_date" value="{{ now()->toDateString() }}" class="w-full text-sm px-2 py-1.5 border border-gray-300 rounded-md" required>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Tipe</label>
                    <select name="repair_type" class="w-full text-sm px-2 py-1.5 border border-gray-300 rounded-md">
                        @foreach($repairTypes as $t)
                            <option value="{{ $t }}">{{ $t }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Komponen</label>
                    <input type="text" name="component" class="w-full text-sm px-2 py-1.5 border border-gray-300 rounded-md">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Part Lama</label>
                    <input type="text" name="old_part" class="w-full text-sm px-2 py-1.5 border border-gray-300 rounded-md">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Part Baru</label>
                    <input type="text" name="new_part" class="w-full text-sm px-2 py-1.5 border border-gray-300 rounded-md">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Serial Part Baru</label>
                    <input type="text" name="new_part_serial" class="w-full text-sm px-2 py-1.5 border border-gray-300 rounded-md">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Biaya</label>
                    <input type="number" step="0.01" name="cost" class="w-full text-sm px-2 py-1.5 border border-gray-300 rounded-md">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Vendor</label>
                    <input type="text" name="vendor" class="w-full text-sm px-2 py-1.5 border border-gray-300 rounded-md">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Teknisi</label>
                    <select name="technician_user_id" class="w-full text-sm px-2 py-1.5 border border-gray-300 rounded-md">
                        <option value="">—</option>
                        @foreach($technicians as $t)
                            <option value="{{ $t->id }}">{{ $t->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-3">
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Deskripsi</label>
                    <textarea name="description" rows="2" class="w-full text-sm px-2 py-1.5 border border-gray-300 rounded-md"></textarea>
                </div>
                <div class="md:col-span-3">
                    <button type="submit" class="px-4 py-2 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">Simpan Aksi</button>
                </div>
            </form>
        </div>
        @endif
    </x-card>
</div>
@endsection