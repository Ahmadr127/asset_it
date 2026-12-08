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

        {{-- Filter mengikuti pm-it lama: q, tipe, status, kondisi, lokasi, unit PIC, PIC, status PIC, rentang efektif --}}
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
                <label class="block text-xs font-semibold text-gray-600 mb-1">Unit PIC</label>
                <select name="unit_id" class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md">
                    <option value="">Semua unit</option>
                    @foreach($options['units'] as $unit)
                        <option value="{{ $unit->id }}" {{ (string) request('unit_id') === (string) $unit->id ? 'selected' : '' }}>{{ $unit->nama_unit }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">PIC</label>
                <select name="pic_user_id" class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md">
                    <option value="">Semua PIC</option>
                    @foreach($options['users'] as $user)
                        <option value="{{ $user->id }}" {{ (string) request('pic_user_id') === (string) $user->id ? 'selected' : '' }}>
                            {{ $user->nama_lengkap }}{{ $user->nama_unit ? ' — '.$user->nama_unit : '' }}
                        </option>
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
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Efektif mulai dari</label>
                <input type="date" name="date_from" value="{{ request('date_from') }}" class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">s.d.</label>
                <input type="date" name="date_to" value="{{ request('date_to') }}" class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md">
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
                                <a href="{{ $detailUrl }}" class="text-sp-primary hover:underline text-xs font-semibold">Detail</a>
                            @endif
                            @if($asset->id && auth()->user()->hasPermission('maintenance.create'))
                                <a href="{{ route('maintenance.create', ['asset_id' => $asset->id]) }}" class="text-emerald-600 hover:underline text-xs font-semibold">Maintenance</a>
                            @endif
                            @php
                                $activePlan = in_array($asset->plan_status ?? '', ['Terjadwal', 'Dalam Proses', 'Ditunda'], true);
                            @endphp
                            @if($activePlan && auth()->user()->hasPermission('plan.cancel'))
                                <form action="{{ $asset->id ? route('assets.plan.cancel', $asset->id) : route('assets.external.plan.cancel', $asset->external_id) }}" method="POST" class="inline" onsubmit="return confirm('Batalkan plan bulan ini?')">
                                    @csrf
                                    <button class="text-red-600 hover:underline text-xs font-semibold">Batalkan</button>
                                </form>
                            @elseif(auth()->user()->hasPermission('plan.assign'))
                                <button type="button"
                                    class="text-blue-600 hover:underline text-xs font-semibold"
                                    onclick="assignPlan('{{ $asset->id ? route('assets.plan.assign', $asset->id) : route('assets.external.plan.assign', $asset->external_id) }}')">
                                    Assign
                                </button>
                            @endif
                            @if($asset->plan_status)
                                <span class="text-[10px] text-gray-400">{{ $asset->plan_status }}</span>
                            @endif
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-table>
    </x-card>
    @if(auth()->user()->hasPermission('plan.assign'))
        <form id="assignActionForm" method="POST" class="hidden">@csrf</form>
        <script>
            function assignPlan(action) {
                if (!confirm('Masukkan aset ke plan?')) return;
                const f = document.getElementById('assignActionForm');
                f.action = action;
                f.submit();
            }
        </script>
    @endif
</div>
@endsection
