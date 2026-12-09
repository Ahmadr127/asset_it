@extends('layouts.app')

@section('title', 'Master Aset')

@section('content')
<div class="space-y-4">
    <x-card padding="false">
        <x-slot name="title">Master Aset</x-slot>
        <x-slot name="subtitle">
            Data master dari API assets_rs · {{ number_format($total, 0, ',', '.') }} aset
            · <span class="font-semibold text-sp-navy">{{ $assetTypeName }}</span>
            @if($source === 'api')
                <span class="ml-1 inline-flex items-center gap-1 text-[11px] font-semibold text-emerald-600"><i class="bi bi-cloud-check"></i> tersinkron</span>
            @else
                <span class="ml-1 inline-flex items-center gap-1 text-[11px] font-semibold text-amber-600"><i class="bi bi-hdd"></i> data lokal</span>
            @endif
        </x-slot>
        <x-slot name="actions">
            @if(auth()->user()->hasPermission('asset.export'))
                <a href="{{ route('assets.export', request()->query()) }}"
                   class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">
                    <i class="bi bi-download"></i> Ekspor CSV
                </a>
            @endif
            @if(auth()->user()->hasPermission('asset.create'))
                <a href="{{ route('assets.create') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">
                    <i class="bi bi-plus-lg"></i> Tambah Aset
                </a>
            @endif
        </x-slot>

        @if($apiError)
            <div class="mx-4 mt-3 rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800">
                <i class="bi bi-exclamation-triangle"></i> API assets_rs tidak dapat diakses: {{ $apiError }}. Menampilkan profil PM lokal.
            </div>
        @endif

        {{-- Filter: q, status aset, kondisi, lokasi, status PIC. --}}
        <form method="GET" class="px-4 py-3 border-b border-gray-100 grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-2 items-end">
            <div class="xl:col-span-2">
                <label class="block text-xs font-semibold text-gray-600 mb-1">Pencarian</label>
                <input type="text" name="q" value="{{ $search }}" placeholder="Kode, nama aset, PIC, lokasi, serial..."
                       class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-sp-primary/20 focus:border-sp-primary">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Status aset</label>
                <select name="status_id" class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md">
                    <option value="">Semua status</option>
                    @foreach($options['statuses'] as $status)
                        <option value="{{ $status['id'] }}" {{ (string) request('status_id') === (string) $status['id'] ? 'selected' : '' }}>{{ $status['name'] }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Kondisi</label>
                <select name="condition_id" class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md">
                    <option value="">Semua kondisi</option>
                    @foreach($options['conditions'] as $condition)
                        <option value="{{ $condition['id'] }}" {{ (string) request('condition_id') === (string) $condition['id'] ? 'selected' : '' }}>{{ $condition['name'] }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Lokasi</label>
                <select name="location_id" class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md">
                    <option value="">Semua lokasi</option>
                    @foreach($options['locations'] as $location)
                        <option value="{{ $location['id'] }}" {{ (string) request('location_id') === (string) $location['id'] ? 'selected' : '' }}>{{ $location['name'] }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Status PIC</label>
                <select name="pic_status" class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md">
                    <option value="">Semua</option>
                    <option value="linked" {{ request('pic_status') === 'linked' ? 'selected' : '' }}>Terhubung</option>
                    <option value="unlinked" {{ request('pic_status') === 'unlinked' ? 'selected' : '' }}>Teks lama</option>
                </select>
            </div>
            <div class="flex items-center gap-2">
                <button class="px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark"><i class="bi bi-funnel"></i> Terapkan</button>
                <a href="{{ route('assets.index') }}" class="px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">Reset</a>
            </div>
        </form>

        <x-table :columns="['No', 'Kode', 'Nama Aset', 'Tipe', 'Lokasi', 'Status', 'Kondisi', 'PIC', 'Efektif Mulai', 'Aksi']" :pagination="$assets" :per-page="$assets->perPage()" class="border-0 rounded-none shadow-none" empty="Tidak ada aset yang cocok.">
            @foreach($assets as $asset)
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-2.5 text-xs text-gray-400">
                        {{ ($assets->currentPage() - 1) * $assets->perPage() + $loop->iteration }}
                    </td>
                    <td class="px-4 py-2.5">
                        @php
                            $detailUrl = $asset->id
                                ? route('assets.show', $asset->id)
                                : ($asset->external_id ? route('assets.external', $asset->external_id) : null);
                        @endphp
                        @if($detailUrl)
                            <a href="{{ $detailUrl }}" class="font-mono text-xs font-semibold text-sp-navy hover:underline">{{ $asset->asset_code }}</a>
                        @else
                            <span class="font-mono text-xs font-semibold text-sp-navy">{{ $asset->asset_code }}</span>
                        @endif
                        @if($asset->serial_number)
                            <div class="text-[11px] text-gray-400 font-mono mt-0.5">{{ $asset->serial_number }}</div>
                        @endif
                    </td>
                    <td class="px-4 py-2.5">
                        @if($detailUrl)
                            <a href="{{ $detailUrl }}" class="text-xs font-semibold text-sp-navy hover:underline" title="{{ $asset->asset_name }}">{{ \Illuminate\Support\Str::limit($asset->asset_name ?: '-', 45) }}</a>
                        @else
                            <span class="text-xs font-semibold text-sp-navy" title="{{ $asset->asset_name }}">{{ \Illuminate\Support\Str::limit($asset->asset_name ?: '-', 45) }}</span>
                        @endif
                        @if($asset->brand || $asset->asset_number)
                            <div class="text-[11px] text-gray-400">{{ collect([$asset->brand, $asset->asset_number])->filter()->join(' · ') }}</div>
                        @endif
                    </td>
                    <td class="px-4 py-2.5 text-xs">{{ $asset->asset_type ?: '—' }}</td>
                    <td class="px-4 py-2.5 text-xs">{{ $asset->location_label ?: '—' }}</td>
                    <td class="px-4 py-2.5">
                        @php
                            $statusText = $asset->asset_status ?: 'Tanpa status';
                            $statusTone = preg_match('/aktif|baik|normal/i', $statusText) ? 'bg-emerald-100 text-emerald-700'
                                : (preg_match('/rusak|hilang|nonaktif|tidak aktif/i', $statusText) ? 'bg-red-100 text-red-700' : 'bg-gray-100 text-gray-600');
                        @endphp
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $statusTone }}">{{ $statusText }}</span>
                    </td>
                    <td class="px-4 py-2.5 text-xs">{{ $asset->condition_label ?: '—' }}</td>
                    <td class="px-4 py-2.5 text-xs">
                        @if($asset->pic_name && $asset->pic_name !== '-')
                            <div class="font-semibold text-gray-700">{{ $asset->pic_name }}</div>
                            @if($asset->unit_name)<div class="text-[11px] text-gray-400">{{ $asset->unit_name }}</div>@endif
                        @else
                            <span class="text-gray-400">Belum ada PIC</span>
                        @endif
                    </td>
                    <td class="px-4 py-2.5 text-xs whitespace-nowrap">
                        {{ ! empty($asset->efektif_mulai) ? \Carbon\Carbon::parse($asset->efektif_mulai)->format('d/m/Y') : '—' }}
                    </td>
                    <td class="px-4 py-2.5">
                        <div class="flex items-center gap-2 whitespace-nowrap">
                            @if($detailUrl)
                                <a href="{{ $detailUrl }}" class="text-white bg-sp-primary hover:bg-sp-primary/80 text-xs font-semibold py-1 px-2 rounded-md">Detail</a>
                            @endif
                            @php
                                $activePlan = in_array($asset->plan_status ?? '', ['Terjadwal', 'Dalam Proses', 'Ditunda'], true);
                            @endphp
                            {{-- Maintenance hanya untuk plan berstatus Terjadwal:
                                 plan Ditunda belum boleh dikerjakan, dan plan
                                 Dibatalkan/Selesai tidak boleh membuat record baru. --}}
                            @if($asset->id && ($asset->plan_status ?? null) === 'Terjadwal' && auth()->user()->hasPermission('maintenance.create'))
                                <a href="{{ route('maintenance.create', ['asset_id' => $asset->id]) }}" class="text-white bg-emerald-500 hover:bg-emerald-500/80 text-xs font-semibold py-1 px-2 rounded-md">Maintenance</a>
                            @endif
                            @if($activePlan && auth()->user()->hasPermission('plan.cancel'))
                                <form action="{{ $asset->id ? route('assets.plan.cancel', $asset->id) : route('assets.external.plan.cancel', $asset->external_id) }}" method="POST" class="inline" onsubmit="return confirm('Batalkan plan bulan ini?')">
                                    @csrf
                                    <button class="text-white bg-red-500 hover:bg-red-500/80 text-xs font-semibold py-1 px-2 rounded-md">Batalkan</button>
                                </form>
                            @elseif(! $activePlan && auth()->user()->hasPermission('plan.assign'))
                                <button type="button"
                                    class="rounded-md bg-blue-600 px-2.5 py-1 text-xs font-semibold text-white shadow-sm hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500/30"
                                    onclick="assignPlan('{{ $asset->id ? route('assets.plan.assign', $asset->id) : route('assets.external.plan.assign', $asset->external_id) }}')">
                                    Buat Plan
                                </button>
                            @endif
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-table>
    </x-card>
    @if(auth()->user()->hasPermission('plan.assign'))
        <form id="assignActionForm" method="POST" class="hidden">@csrf</form>

        <div x-data="{
                open: false,
                action: '',
                confirmAssign() {
                    const form = document.getElementById('assignActionForm');
                    form.action = this.action;
                    form.submit();
                }
            }"
            @open-assign-plan.window="open = true; action = $event.detail.action"
            @keydown.escape.window="open = false"
            x-cloak>
            <div x-show="open" x-transition.opacity
                 class="fixed inset-0 z-50 bg-gray-900/60 backdrop-blur-sm"
                 @click="open = false"></div>

            <div x-show="open"
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 scale-95"
                 x-transition:enter-end="opacity-100 scale-100"
                 x-transition:leave="transition ease-in duration-150"
                 x-transition:leave-start="opacity-100 scale-100"
                 x-transition:leave-end="opacity-0 scale-95"
                 class="fixed inset-0 z-50 flex items-center justify-center p-4"
                 @click.self="open = false">
                <div class="w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl"
                     role="dialog" aria-modal="true" aria-labelledby="assign-plan-title">
                    <div class="flex items-start gap-3 p-5">
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-blue-100 text-blue-600">
                            <i class="bi bi-calendar-plus text-xl"></i>
                        </div>
                        <div class="min-w-0">
                            <h3 id="assign-plan-title" class="text-base font-bold text-sp-navy">Buat Plan Maintenance</h3>
                            <p class="mt-1 text-sm text-gray-500">Masukkan aset ke plan bulan ini?</p>
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 border-t border-gray-100 bg-gray-50 px-5 py-3">
                        <button type="button"
                                class="rounded-md border border-gray-300 bg-white px-3 py-1.5 text-xs font-semibold text-gray-600 hover:bg-gray-100"
                                @click="open = false">Batal</button>
                        <button type="button"
                                class="rounded-md bg-blue-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500/30"
                                @click="confirmAssign(); open = false">Buat Plan</button>
                    </div>
                </div>
            </div>
        </div>

        <script>
            function assignPlan(action) {
                window.dispatchEvent(new CustomEvent('open-assign-plan', { detail: { action } }));
            }
        </script>
    @endif
</div>
@endsection
