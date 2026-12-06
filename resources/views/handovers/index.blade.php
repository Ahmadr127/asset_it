@extends('layouts.app')

@section('title', 'Riwayat Serah Terima '.$asset->asset_code)

@section('content')
@php
    $currentPage = (int) ($meta['current_page'] ?? 1);
    $lastPage = (int) ($meta['last_page'] ?? 1);
    $total = (int) ($meta['total'] ?? $handovers->count());
@endphp

<div class="max-w-6xl mx-auto space-y-4">
    <x-card padding="false">
        <x-slot name="title">Riwayat Serah Terima — {{ $asset->asset_code }}</x-slot>
        <x-slot name="subtitle">
            {{ $asset->asset_name ?: 'Tanpa nama' }} · {{ $total }} dokumen dari <span class="font-mono">assets_rs</span>
        </x-slot>
        <x-slot name="actions">
            <a href="{{ route('assets.show', $asset) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
            @if(auth()->user()->hasPermission('asset.update') && $asset->external_id)
                <a href="{{ route('assets.handovers.create', $asset) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">
                    <i class="bi bi-arrow-left-right"></i> Buat Serah Terima
                </a>
            @endif
        </x-slot>

        @if($error)
            <div class="mx-4 mt-3 rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800">
                <i class="bi bi-exclamation-triangle"></i> Riwayat serah terima tidak dapat dibaca dari API: {{ $error }}
            </div>
        @endif

        <x-table :columns="['Tanggal', 'Nomor', 'Dari', 'Kepada', 'Lokasi', 'Catatan', '']"
                 empty="Belum ada serah terima untuk aset ini." class="border-0 rounded-none shadow-none">
            @foreach($handovers as $row)
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-2.5 text-xs whitespace-nowrap">
                        {{ ! empty($row['handover_date']) ? \Carbon\Carbon::parse($row['handover_date'])->format('d/m/Y') : '—' }}
                    </td>
                    <td class="px-4 py-2.5 text-xs font-mono">
                        {{ $row['document_number'] ?? '—' }}
                        @if(! empty($row['status']))<div class="text-gray-400 font-sans">{{ $row['status'] }}</div>@endif
                    </td>
                    <td class="px-4 py-2.5 text-xs">
                        {{ $row['from']['nama'] ?? '—' }}
                        @if(! empty($row['from']['unit']))<div class="text-gray-400">{{ $row['from']['unit'] }}</div>@endif
                    </td>
                    <td class="px-4 py-2.5 text-xs">
                        {{ $row['to']['nama'] ?? '—' }}
                        @if(! empty($row['to']['unit']))<div class="text-gray-400">{{ $row['to']['unit'] }}</div>@endif
                    </td>
                    <td class="px-4 py-2.5 text-xs">{{ $row['location'] ?? '—' }}</td>
                    <td class="px-4 py-2.5 text-xs">{{ $row['notes'] ?? '—' }}</td>
                    <td class="px-4 py-2.5 text-right">
                        @if(! empty($row['has_attachment']) && ! empty($row['id']))
                            <a href="{{ route('handovers.attachment', $row['id']) }}"
                               class="inline-flex items-center gap-1 px-2 py-1 text-xs font-semibold text-sp-primary border border-gray-300 rounded-md bg-white hover:bg-gray-50"
                               title="Unduh lampiran">
                                <i class="bi bi-paperclip"></i> Lampiran
                            </a>
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-table>

        @if($lastPage > 1)
            <div class="flex items-center justify-between px-4 py-3 border-t border-gray-100 text-xs text-gray-500">
                <span>Halaman {{ $currentPage }} dari {{ $lastPage }}</span>
                <div class="flex items-center gap-1">
                    <a href="{{ route('assets.handovers.index', ['asset' => $asset, 'page' => max(1, $currentPage - 1)]) }}"
                       class="px-2 py-1 border border-gray-300 rounded-md bg-white hover:bg-gray-50 {{ $currentPage <= 1 ? 'pointer-events-none opacity-40' : '' }}">‹</a>
                    @for($i = max(1, $currentPage - 2); $i <= min($lastPage, max(1, $currentPage - 2) + 4); $i++)
                        <a href="{{ route('assets.handovers.index', ['asset' => $asset, 'page' => $i]) }}"
                           class="px-2 py-1 border rounded-md {{ $i === $currentPage ? 'border-sp-primary bg-sp-primary text-white' : 'border-gray-300 bg-white hover:bg-gray-50' }}">{{ $i }}</a>
                    @endfor
                    <a href="{{ route('assets.handovers.index', ['asset' => $asset, 'page' => min($lastPage, $currentPage + 1)]) }}"
                       class="px-2 py-1 border border-gray-300 rounded-md bg-white hover:bg-gray-50 {{ $currentPage >= $lastPage ? 'pointer-events-none opacity-40' : '' }}">›</a>
                </div>
            </div>
        @endif
    </x-card>
</div>
@endsection
