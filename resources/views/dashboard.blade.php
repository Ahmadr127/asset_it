@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="space-y-5">
    <x-card>
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div>
                <h2 class="text-2xl font-bold text-sp-navy">Selamat datang, {{ $user->name }}</h2>
                <p class="text-sm text-gray-500">Ringkasan kondisi aset dan preventive maintenance IT.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                @if($user->hasPermission('maintenance.create'))
                    <a href="{{ route('maintenance.create') }}" class="inline-flex items-center gap-1.5 px-3 py-2 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">
                        <i class="bi bi-clipboard-plus"></i> Buat Maintenance
                    </a>
                @endif
                @if($user->hasPermission('asset.view'))
                    <a href="{{ route('assets.index') }}" class="inline-flex items-center gap-1.5 px-3 py-2 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">
                        <i class="bi bi-pc-display"></i> Master Aset
                    </a>
                @endif
            </div>
        </div>
    </x-card>

    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-3">
        @foreach($stats as $stat)
            @php $canOpen = isset($stat['route']) && $user->hasPermission(str_starts_with($stat['route'], 'assets') ? 'asset.view' : (str_starts_with($stat['route'], 'maintenance') ? 'maintenance.view' : (str_starts_with($stat['route'], 'plans') ? 'plan.view' : 'followup.view'))); @endphp
            @if($canOpen)
                <a href="{{ route($stat['route']) }}" class="block rounded-lg focus:outline-none focus:ring-2 focus:ring-sp-primary/30">
                    <x-stats :label="$stat['label']" :value="$stat['value']" :icon="$stat['icon']" :color="$stat['color']" />
                </a>
            @else
                <x-stats :label="$stat['label']" :value="$stat['value']" :icon="$stat['icon']" :color="$stat['color']" />
            @endif
        @endforeach
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-4">
        <div class="xl:col-span-2">
            <x-card title="Tren Maintenance Selesai" subtitle="Batang abu-abu = target bulanan (hover: daftar plan yang sudah dibuat) · Batang hijau = maintenance yang benar-benar selesai (hover: daftar record)">
                <x-chart
                    type="bar"
                    :labels="$chartLabels"
                    :datasets="[[
                        'label' => 'Target',
                        'data' => $chartTargets,
                        'backgroundColor' => 'rgba(156, 163, 175, 0.5)',
                        'borderColor' => '#9ca3af',
                        'borderWidth' => 1,
                        'borderRadius' => 4,
                    ], [
                        'label' => 'Realisasi',
                        'data' => $chartData,
                        'backgroundColor' => 'rgba(0, 119, 116, 0.65)',
                        'borderColor' => '#007774',
                        'borderWidth' => 1,
                        'borderRadius' => 4,
                    ]]"
                    :height="260"
                />
            </x-card>
        </div>

        <x-card title="Kesehatan Aset" subtitle="Status evaluasi terakhir">
            <div class="space-y-2">
                @foreach([
                    'BAIK' => ['Baik', 'bg-emerald-500'],
                    'PERHATIAN' => ['Perhatian', 'bg-amber-500'],
                    'KRITIS' => ['Kritis', 'bg-red-500'],
                    'BELUM_DIEVALUASI' => ['Belum Dievaluasi', 'bg-gray-400'],
                ] as $status => [$label, $color])
                    @php
                        $count = (int) ($health[$status] ?? 0);
                        $healthTotal = max(1, (int) $health->sum());
                        $percent = round($count / $healthTotal * 100);
                    @endphp
                    <div>
                        <div class="flex items-center justify-between text-xs mb-1">
                            <span class="font-semibold text-gray-600">{{ $label }}</span>
                            <span class="text-gray-500">{{ $count }} aset</span>
                        </div>
                        <div class="h-2 rounded-full bg-gray-100 overflow-hidden">
                            <div class="h-full {{ $color }}" style="width: {{ $percent }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="mt-4 pt-3 border-t border-gray-100">
                <div class="text-[11px] uppercase font-semibold text-gray-400 mb-1">Aset per Jenis</div>
                <div class="space-y-1">
                    @forelse($byType as $type)
                        <div class="flex items-center justify-between text-xs">
                            <span><i class="bi {{ $type->icon ?: 'bi-hdd-stack' }}"></i> {{ $type->name }}</span>
                            <span class="font-semibold">{{ $type->assets_count }}</span>
                        </div>
                    @empty
                        <p class="text-xs text-gray-400">Belum ada jenis perangkat.</p>
                    @endforelse
                </div>
            </div>
        </x-card>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-2 gap-4">
        <x-card padding="false">
            <x-slot name="title">Rencana Terdekat</x-slot>
            <x-slot name="actions">
                @if($user->hasPermission('plan.view'))
                    <a href="{{ route('plans.index') }}" class="text-xs font-semibold text-sp-primary hover:underline">Lihat semua</a>
                @endif
            </x-slot>
            <x-table :columns="['Tanggal', 'Aset', 'Pengguna', 'Status']" empty="Tidak ada plan mendatang.">
                @foreach($upcoming as $plan)
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-2.5 text-xs">
                            <span class="{{ $plan->planned_date->isPast() ? 'text-red-600 font-semibold' : '' }}">{{ $plan->planned_date->format('d/m/Y') }}</span>
                        </td>
                        <td class="px-4 py-2.5">
                            @if($user->hasPermission('asset.view'))
                                <a href="{{ route('assets.show', $plan->asset) }}" class="font-semibold text-sp-navy hover:underline">{{ $plan->asset?->asset_code }}</a>
                            @else
                                {{ $plan->asset?->asset_code }}
                            @endif
                            <div class="text-[11px] text-gray-400">{{ $plan->asset?->deviceType?->name }}</div>
                        </td>
                        <td class="px-4 py-2.5 text-xs">{{ $plan->asset?->pic_name ?: '—' }}</td>
                        <td class="px-4 py-2.5 text-xs">{{ $plan->status }}</td>
                    </tr>
                @endforeach
            </x-table>
        </x-card>

        <x-card padding="false">
            <x-slot name="title">Maintenance Terbaru</x-slot>
            <x-slot name="actions">
                @if($user->hasPermission('maintenance.view'))
                    <a href="{{ route('maintenance.index') }}" class="text-xs font-semibold text-sp-primary hover:underline">Lihat semua</a>
                @endif
            </x-slot>
            <x-table :columns="['Nomor', 'Tanggal', 'Aset', 'Hasil', 'Status']" empty="Belum ada maintenance.">
                @foreach($recentRecords as $record)
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-2.5 text-xs font-semibold">
                            @if($user->hasPermission('maintenance.view'))
                                <a href="{{ route('maintenance.show', $record) }}" class="text-sp-navy hover:underline">{{ $record->maintenance_no }}</a>
                            @else
                                {{ $record->maintenance_no }}
                            @endif
                        </td>
                        <td class="px-4 py-2.5 text-xs">{{ $record->maintenance_date?->format('d/m/Y') }}</td>
                        <td class="px-4 py-2.5 text-xs">{{ $record->asset_code_snapshot }}</td>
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
                    </tr>
                @endforeach
            </x-table>
        </x-card>
    </div>
    <div class="grid grid-cols-1 xl:grid-cols-2 gap-4">
        <x-card title="Komposisi Status Evaluasi" subtitle="Record maintenance selesai">
            <x-chart
                type="doughnut"
                :labels="collect($evalComposition)->keys()->map(fn($k) => str_replace('_', ' ', $k))->values()->all()"
                :datasets="[[ 'data' => collect($evalComposition)->values()->all(), 'backgroundColor' => ['#10b981', '#f59e0b', '#ef4444', '#9ca3af'] ]]"
                :height="240"
            />
        </x-card>
        <x-card title="Maintenance per Jenis Perangkat" subtitle="Jumlah selesai">
            <x-chart
                type="bar"
                :labels="$byDeviceType->pluck('name')->all()"
                :datasets="[[ 'label' => 'Selesai', 'data' => $byDeviceType->pluck('total')->all(), 'backgroundColor' => 'rgba(0, 119, 116, 0.65)', 'borderColor' => '#007774', 'borderWidth' => 1, 'borderRadius' => 4 ]]"
                :height="240"
                :options="['indexAxis' => 'y']"
            />
        </x-card>
    </div>
    <script>
        window.monthAssets = @json($monthAssets);
        window.monthActuals = @json($chartActualDetails);
    </script>
</div>
@endsection
