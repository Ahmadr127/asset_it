@extends('layouts.app')

@section('title', 'Detail Maintenance')

@section('content')
<div class="space-y-4">
    <x-card>
        <x-slot name="title">{{ $maintenance->maintenance_no }} — {{ $maintenance->asset_code_snapshot }}</x-slot>
        <x-slot name="subtitle">{{ $maintenance->device_type_snapshot }} · {{ $maintenance->maintenance_date->format('d/m/Y') }}</x-slot>
        <x-slot name="actions">
            <a href="{{ route('maintenance.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
            <a href="{{ route('maintenance.print', $maintenance) }}" target="_blank" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">
                <i class="bi bi-printer"></i> Cetak
            </a>
            @if($maintenance->status === 'Draft' && auth()->user()->hasPermission('maintenance.update'))
                <a href="{{ route('maintenance.edit', $maintenance) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">
                    <i class="bi bi-pencil"></i> Edit
                </a>
                <form action="{{ route('maintenance.complete', $maintenance) }}" method="POST" onsubmit="return confirm('Selesaikan maintenance ini? Data akan dievaluasi dan jadwal berikutnya dibuat.')">
                    @csrf
                    <button class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-emerald-600 hover:bg-emerald-700">
                        <i class="bi bi-check2-circle"></i> Selesaikan
                    </button>
                </form>
            @endif
            @if($maintenance->status === 'Selesai' && auth()->user()->hasPermission('maintenance.edit_completed'))
                <a href="{{ route('maintenance.edit', $maintenance) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">
                    <i class="bi bi-pencil"></i> Edit
                </a>
            @endif
            @if(auth()->user()->hasPermission('maintenance.delete'))
                <form action="{{ route('maintenance.destroy', $maintenance) }}" method="POST" onsubmit="return confirm('Hapus maintenance ini?')">
                    @csrf @method('DELETE')
                    <button class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-red-600 hover:bg-red-700">
                        <i class="bi bi-trash"></i> Hapus
                    </button>
                </form>
            @endif
        </x-slot>

        <div class="grid grid-cols-2 md:grid-cols-4 gap-3 text-sm mb-4">
            <div><div class="text-[11px] uppercase font-semibold text-gray-400">Status</div><div><span class="inline-block px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $maintenance->status === 'Selesai' ? 'bg-green-100 text-green-700' : 'bg-amber-100 text-amber-700' }}">{{ $maintenance->status }}</span></div></div>
            <div><div class="text-[11px] uppercase font-semibold text-gray-400">Teknisi</div><div>{{ $maintenance->technician?->name ?: '—' }}</div></div>
            <div><div class="text-[11px] uppercase font-semibold text-gray-400">Pengguna</div><div>{{ $maintenance->pic_name_snapshot ?: '—' }}</div></div>
            <div><div class="text-[11px] uppercase font-semibold text-gray-400">Lokasi</div><div>{{ $maintenance->location_snapshot ?: '—' }}</div></div>
            <div><div class="text-[11px] uppercase font-semibold text-gray-400">Unit Kerja</div><div>{{ $maintenance->organization_unit_snapshot ?: '—' }}</div></div>
            <div><div class="text-[11px] uppercase font-semibold text-gray-400">Hostname</div><div>{{ $maintenance->hostname_snapshot ?: '—' }}</div></div>
            <div><div class="text-[11px] uppercase font-semibold text-gray-400">Jadwal Berikutnya</div><div>{{ $maintenance->next_maintenance_date?->format('d/m/Y') ?: '—' }}</div></div>
            <div><div class="text-[11px] uppercase font-semibold text-gray-400">Approval</div><div>{{ $maintenance->approval_status }}</div></div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
            <div class="rounded-lg border p-3 {{ $maintenance->evaluated_status === 'KRITIS' ? 'border-red-200 bg-red-50' : ($maintenance->evaluated_status === 'PERHATIAN' ? 'border-amber-200 bg-amber-50' : 'border-emerald-200 bg-emerald-50') }}">
                <div class="text-[11px] uppercase font-semibold text-gray-500">Hasil Evaluasi</div>
                <div class="text-xl font-extrabold text-sp-navy">{{ str_replace('_', ' ', $maintenance->evaluated_status) }}</div>
                <div class="text-xs text-gray-500">Dievaluasi {{ $maintenance->evaluated_at?->format('d/m/Y H:i') ?: '—' }}</div>
            </div>
            <div class="rounded-lg border border-gray-200 p-3">
                <div class="text-[11px] uppercase font-semibold text-gray-500">Kondisi Fisik</div>
                <div class="text-lg font-bold text-sp-navy">{{ $maintenance->physical_condition ?: '—' }}</div>
            </div>
            <div class="rounded-lg border border-gray-200 p-3">
                <div class="text-[11px] uppercase font-semibold text-gray-500">Tindak Lanjut</div>
                <div class="text-lg font-bold text-sp-navy">{{ $maintenance->follow_up_status ?: '—' }}</div>
            </div>
        </div>

        @if($maintenance->approval_status === 'Menunggu Persetujuan' && auth()->user()->hasPermission('maintenance.approve'))
            <form action="{{ route('maintenance.approve', $maintenance) }}" method="POST" class="mt-4 border border-amber-200 bg-amber-50 rounded-lg p-3 flex flex-col md:flex-row gap-2 items-end">
                @csrf
                <div class="flex-1">
                    <label class="block text-xs font-semibold text-amber-800 mb-1">Catatan Approval (opsional)</label>
                    <input name="approval_notes" class="w-full text-sm px-3 py-2 border border-amber-300 rounded-md">
                </div>
                <button class="px-4 py-2 text-sm font-semibold text-white rounded-md bg-amber-600 hover:bg-amber-700"><i class="bi bi-shield-check"></i> Setujui</button>
            </form>
        @endif

        @if($maintenance->approval_status === 'Disetujui')
            <div class="mt-4 text-xs text-emerald-700 border border-emerald-200 bg-emerald-50 rounded-lg p-2">
                Disetujui oleh {{ $maintenance->approver?->name ?: '—' }} pada {{ $maintenance->approved_at?->format('d/m/Y H:i') }}.
                {{ $maintenance->approval_notes }}
            </div>
        @endif
    </x-card>

    <x-card>
        <x-slot name="title">Hasil Pemeriksaan</x-slot>
        <x-dynamic-values :groups="$groups" :values="$values" />
        @if($groups->isEmpty())<p class="text-xs text-gray-400">Tidak ada data pemeriksaan tersimpan.</p>@endif

        @if(!empty($maintenance->evaluation_data['items']))
            <h4 class="text-sm font-bold text-sp-navy mt-4 mb-2">Evaluasi Threshold</h4>
            <div class="overflow-x-auto border border-gray-200 rounded-lg">
                <table class="w-full text-sm min-w-max">
                    <thead class="bg-gray-50"><tr>
                        <th class="px-3 py-2 text-left font-semibold text-gray-600">Field</th>
                        <th class="px-3 py-2 text-left font-semibold text-gray-600">Nilai</th>
                        <th class="px-3 py-2 text-left font-semibold text-gray-600">Warning</th>
                        <th class="px-3 py-2 text-left font-semibold text-gray-600">Kritis</th>
                        <th class="px-3 py-2 text-left font-semibold text-gray-600">Level</th>
                    </tr></thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($maintenance->evaluation_data['items'] as $item)
                            <tr>
                                <td class="px-3 py-2">{{ $item['label'] }}</td>
                                <td class="px-3 py-2 font-semibold">{{ $item['value'] }}{{ $item['unit'] ? ' '.$item['unit'] : '' }}</td>
                                <td class="px-3 py-2 text-xs">{{ $item['warning'] ?? '—' }}</td>
                                <td class="px-3 py-2 text-xs">{{ $item['critical'] ?? '—' }}</td>
                                <td class="px-3 py-2">
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $item['level'] === 'KRITIS' ? 'bg-red-100 text-red-700' : ($item['level'] === 'PERHATIAN' ? 'bg-amber-100 text-amber-700' : ($item['level'] === 'BAIK' ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-600')) }}">{{ $item['level'] }}</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @if(!empty($maintenance->evaluation_data['declines']))
            <div class="mt-3 border border-amber-200 bg-amber-50 rounded-lg p-3 text-xs text-amber-800">
                <strong>Penurunan signifikan:</strong>
                @foreach($maintenance->evaluation_data['declines'] as $decline)
                    <span class="inline-block mr-2">{{ $decline['label'] }} turun {{ $decline['drop'] }} ({{ $decline['previous'] }} → {{ $decline['current'] }})</span>
                @endforeach
            </div>
        @endif
    </x-card>

    <x-card padding="false">
        <x-slot name="title">Checklist Perawatan</x-slot>
        <x-table :columns="['Item', 'Status', 'Catatan']" empty="Tidak ada checklist.">
            @foreach($maintenance->checklistResults as $result)
                <tr>
                    <td class="px-4 py-2.5">{{ $result->checklist_name }}</td>
                    <td class="px-4 py-2.5">
                        @php
                            // Warna mengikuti status checklist saat ini (samakan dengan form).
                            $checklistStatusColor = match ($result->status) {
                                'Sudah dilakukan', 'Baik' => 'bg-green-100 text-green-700',
                                'Tidak diperlukan' => 'bg-gray-100 text-gray-700',
                                'Belum dilakukan', 'Rusak' => 'bg-red-100 text-red-700',
                                default => 'bg-amber-100 text-amber-700',
                            };
                        @endphp
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold whitespace-nowrap {{ $checklistStatusColor }}">{{ $result->status }}</span>
                    </td>
                    <td class="px-4 py-2.5 text-xs">{{ $result->notes ?: '—' }}</td>
                </tr>
            @endforeach
        </x-table>
    </x-card>

        <x-card>
        <x-slot name="title">Keterangan</x-slot>
        @if($maintenance->notes)
            <div class="text-sm whitespace-pre-line">{{ $maintenance->notes }}</div>
        @elseif($maintenance->user_complaint || $maintenance->findings || $maintenance->root_cause || $maintenance->actions_taken || $maintenance->recommendation || $maintenance->spare_parts_needed)
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-sm">
                @foreach([
                    'user_complaint' => 'Keluhan Pengguna',
                    'findings' => 'Temuan',
                    'root_cause' => 'Akar Masalah',
                    'actions_taken' => 'Tindakan',
                    'recommendation' => 'Rekomendasi',
                    'spare_parts_needed' => 'Spare Part',
                ] as $field => $label)
                    @if($maintenance->{$field})
                        <div class="border-b border-dashed border-gray-100 pb-2">
                            <div class="text-[11px] uppercase font-semibold text-gray-400">{{ $label }}</div>
                            <div>{{ $maintenance->{$field} }}</div>
                        </div>
                    @endif
                @endforeach
            </div>
        @else
            <p class="text-sm text-gray-400">Tidak ada keterangan.</p>
        @endif
    </x-card>

    <x-card>
        <x-slot name="title">Dokumentasi</x-slot>
        @if(auth()->user()->hasPermission('maintenance.update'))
            <form action="{{ route('maintenance.attachments.upload', $maintenance) }}" method="POST" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-3 gap-3 items-end mb-4">
                @csrf
                <div><label class="block text-xs font-semibold text-gray-600 mb-1">Kategori</label>
                    <select name="attachment_category" class="w-full text-sm px-3 py-2 border border-gray-300 rounded-md"><option>DOKUMEN</option><option>FOTO</option><option>HASIL_TEST</option></select>
                </div>
                <div><label class="block text-xs font-semibold text-gray-600 mb-1">File</label><input type="file" name="attachments[]" multiple class="w-full text-sm"></div>
                <button class="px-4 py-2 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">Unggah</button>
            </form>
        @endif
        <div class="space-y-2">
            @forelse($maintenance->attachments as $attachment)
                <div class="flex items-center justify-between text-sm border border-gray-200 rounded-lg px-3 py-2">
                    <div>
                        <i class="bi bi-file-earmark"></i>
                        <span class="font-semibold">{{ $attachment->original_name }}</span>
                        <span class="text-xs text-gray-400"> · {{ $attachment->category }} · {{ number_format($attachment->size_bytes / 1024, 1) }} KB · {{ $attachment->uploader?->name }}</span>
                    </div>
                    @if(auth()->user()->hasPermission('maintenance.update'))
                        <form action="{{ route('maintenance.attachments.destroy', [$maintenance, $attachment]) }}" method="POST" onsubmit="return confirm('Hapus lampiran ini?')">
                            @csrf @method('DELETE')
                            <button class="text-red-600 text-xs font-semibold hover:underline">Hapus</button>
                        </form>
                    @endif
                </div>
            @empty
                <p class="text-xs text-gray-400">Belum ada dokumentasi.</p>
            @endforelse
        </div>
    </x-card>
</div>
@endsection
