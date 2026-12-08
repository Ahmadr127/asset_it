@extends('layouts.app')

@section('title', 'Plan Maintenance')

@section('content')
@php
    $monthDate = \Carbon\Carbon::parse($month.'-01');
    $prevMonth = $monthDate->copy()->subMonth()->format('Y-m');
    $nextMonth = $monthDate->copy()->addMonth()->format('Y-m');
@endphp
<div class="space-y-4">
    <x-card padding="false">
        <x-slot name="title">Plan Maintenance</x-slot>
        <x-slot name="subtitle">Daftar plan maintenance bulan {{ $monthDate->translatedFormat('F Y') }}</x-slot>
        <x-slot name="actions">
            <div class="flex items-center gap-2">
                <a href="{{ route('plans.index', ['view' => $view, 'month' => $prevMonth]) }}"
                   class="px-2 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50"
                   title="Bulan sebelumnya">&laquo;</a>
                <span class="text-xs font-semibold text-sp-navy">{{ $monthDate->translatedFormat('M Y') }}</span>
                <a href="{{ route('plans.index', ['view' => $view, 'month' => $nextMonth]) }}"
                   class="px-2 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50"
                   title="Bulan berikutnya">&raquo;</a>
            </div>
        </x-slot>

        <div class="flex flex-wrap items-center justify-end gap-2 px-4 pt-3 border-b border-gray-100">
            <div class="flex gap-1">
                <a href="{{ route('plans.index', ['view' => 'list', 'month' => $month]) }}" class="px-3 py-1.5 text-xs font-semibold rounded-md {{ $view === 'list' ? 'bg-sp-primary text-white' : 'bg-gray-100 text-gray-600' }}">Tabel</a>
                <a href="{{ route('plans.index', ['view' => 'calendar', 'month' => $month]) }}" class="px-3 py-1.5 text-xs font-semibold rounded-md {{ $view === 'calendar' ? 'bg-sp-primary text-white' : 'bg-gray-100 text-gray-600' }}">Kalender</a>
            </div>
        </div>

        <form method="GET" class="px-4 py-3 border-b border-gray-100 flex flex-wrap gap-2 items-end">
            <input type="hidden" name="view" value="{{ $view }}">
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Bulan</label>
                <input type="month" name="month" value="{{ $month }}" class="px-3 py-1.5 text-sm border border-gray-300 rounded-md">
            </div>
            <button class="px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">Filter</button>
            <a href="{{ route('plans.index', ['view' => $view]) }}" class="px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">Reset</a>
        </form>

        @if($view === 'calendar')
            @php
                $start = $calendarStart ?? \Carbon\Carbon::parse($month.'-01');
                $daysInMonth = $start->daysInMonth;
                $firstDow = $start->dayOfWeek; // 0=Sun

                // Kelompokkan per TANGGAL REALISASI. Plan yang sudah selesai
                // ditempatkan pada hari pekerjaan dilakukan, bukan hari rencananya.
                $byDay = collect($plans)
                    ->filter(fn ($p) => $p->referenceDate() !== null)
                    ->groupBy(fn ($p) => $p->referenceDate()->format('Y-m-d'));
            @endphp
            <div class="px-4 py-3 flex items-center justify-between">
                <a href="{{ route('plans.index', ['view' => 'calendar', 'month' => $prevMonth]) }}" class="px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">&laquo; Prev</a>
                <div class="text-sm font-bold text-sp-navy">{{ $start->translatedFormat('F Y') }}</div>
                <a href="{{ route('plans.index', ['view' => 'calendar', 'month' => $nextMonth]) }}" class="px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">Next &raquo;</a>
            </div>
            <div class="px-4 pb-4">
                <div class="grid grid-cols-7 gap-1 text-center text-[11px] font-semibold text-gray-500 mb-1">
                    @foreach(['Min','Sen','Sel','Rab','Kam','Jum','Sab'] as $d)<div>{{ $d }}</div>@endforeach
                </div>
                <div class="grid grid-cols-7 gap-1">
                    @for($i = 0; $i < $firstDow; $i++)<div></div>@endfor
                    @for($day = 1; $day <= $daysInMonth; $day++)
                        @php $dateKey = $start->copy()->day($day)->format('Y-m-d'); $items = $byDay->get($dateKey, collect()); @endphp
                        <div class="min-h-[70px] border border-gray-100 rounded-md p-1 {{ $dateKey === today()->toDateString() ? 'bg-sp-primary/5 border-sp-primary/30' : 'bg-white' }}">
                            <div class="text-xs font-semibold text-gray-700">{{ $day }}</div>
                            @foreach($items as $p)
                                @php
                                    $record = $p->resolvedRecord();
                                    $tujuan = $p->asset_id
                                        ? route('assets.show', $p->asset_id)
                                        : null;
                                    $warna = $p->status === 'Selesai'
                                        ? 'bg-emerald-100 text-emerald-700'
                                        : ($p->status === 'Dibatalkan'
                                            ? 'bg-red-100 text-red-700'
                                            : 'bg-sp-primary/10 text-sp-primary');
                                @endphp
                                <a @if($tujuan) href="{{ $tujuan }}" @endif
                                   class="mt-0.5 block text-[10px] truncate rounded px-1 {{ $warna }} @if($tujuan) hover:underline hover:brightness-95 @endif"
                                   title="{{ $p->asset?->asset_code }} · {{ $p->status }}@if($record) · {{ $record->maintenance_no }} ({{ $record->maintenance_date?->format('d/m/Y') }})@endif">
                                    {{ $p->asset?->asset_code }}
                                    @if($record?->status === 'Selesai' && $record->maintenance_date)
                                        <span class="opacity-70">· {{ $record->maintenance_date->format('d/m') }}</span>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    @endfor
                </div>
            </div>
        @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm min-w-max">
                <thead><tr class="bg-gray-100">
                    <th class="px-3 py-2 text-left font-semibold text-gray-700">Tanggal</th>
                    <th class="px-3 py-2 text-left font-semibold text-gray-700">Aset</th>
                    <th class="px-3 py-2 text-left font-semibold text-gray-700">Pengguna</th>
                    <th class="px-3 py-2 text-left font-semibold text-gray-700">Status</th>
                    <th class="px-3 py-2 text-left font-semibold text-gray-700">Realisasi</th>
                    <th class="px-3 py-2 text-left font-semibold text-gray-700">Aksi</th>
                </tr></thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach($plans as $plan)
                        @php
                            $record = $plan->resolvedRecord();
                            $sudahRealisasi = $record !== null;
                        @endphp
                        <tr class="hover:bg-gray-50">
                            <td class="px-3 py-2 text-xs">
                                @if($record?->maintenance_date)
                                    <span class="text-emerald-700 font-semibold">{{ $record->maintenance_date->format('d/m/Y') }}</span>
                                    <div class="text-[10px] text-gray-400">realisasi</div>
                                @elseif($plan->planned_date)
                                    {{ $plan->planned_date->format('d/m/Y') }}
                                    <div class="text-[10px] text-gray-400">rencana</div>
                                @else
                                    <span class="text-gray-400">Belum dijadwalkan</span>
                                @endif
                            </td>
                            <td class="px-3 py-2">
                                <div class="font-semibold {{ $plan->source === 'ASSIGN' ? 'text-blue-600' : '' }}">{{ $plan->asset?->asset_name ?: $plan->asset?->asset_code }}</div>
                                <div class="text-[11px] text-gray-400">{{ $plan->asset?->asset_code }}{{ $plan->asset?->deviceType?->name ? ' · '.$plan->asset?->deviceType?->name : '' }}</div>
                            </td>
                            <td class="px-3 py-2 text-xs">{{ $plan->asset?->pic_name ?: '—' }}</td>
                            <td class="px-3 py-2 text-xs">{{ $plan->status }}</td>
                            <td class="px-3 py-2 text-xs">
                                @if($sudahRealisasi)
                                    <div class="font-semibold text-emerald-700">{{ $record->maintenance_no }}</div>
                                    <div class="text-[11px] text-gray-500">
                                        {{ $record->maintenance_date?->format('d/m/Y') ?? '—' }}
                                        @if($record->technician?->name) · {{ $record->technician->name }} @endif
                                    </div>
                                    <div class="text-[11px] text-gray-400">{{ $record->status }}</div>
                                @else
                                    <span class="text-gray-400">Belum ada record</span>
                                @endif
                            </td>
                            <td class="px-3 py-2">
                                <div class="flex items-center gap-2 whitespace-nowrap">
                                    @if(! $sudahRealisasi && auth()->user()->hasPermission('maintenance.create'))
                                        <a href="{{ route('maintenance.create', ['asset_id' => $plan->asset_id, 'plan_id' => $plan->id]) }}"
                                           class="text-emerald-600 text-xs font-semibold hover:underline">Maintenance</a>
                                    @endif
                                    @if(auth()->user()->hasPermission('plan.manage'))
                                        <details class="relative inline-block">
                                            <summary class="cursor-pointer text-sp-primary text-xs font-semibold">Ubah</summary>
                                            <div class="absolute right-0 z-30 mt-2 w-72 bg-white border border-gray-200 rounded-lg p-3 shadow-xl">
                                                <form action="{{ route('plans.update', $plan) }}" method="POST" class="space-y-2">
                                                    @csrf @method('PUT')
                                                    <input type="date" name="planned_date" value="{{ $plan->planned_date?->format('Y-m-d') }}" class="w-full text-sm px-2 py-1.5 border border-gray-300 rounded-md">
                                                    <select name="status" class="w-full text-sm px-2 py-1.5 border border-gray-300 rounded-md">
                                                        @foreach($statuses as $status)
                                                            <option value="{{ $status }}" {{ $plan->status === $status ? 'selected' : '' }}>{{ $status }}</option>
                                                        @endforeach
                                                    </select>
                                                    <input name="notes" value="{{ $plan->notes }}" class="w-full text-sm px-2 py-1.5 border border-gray-300 rounded-md" placeholder="Catatan">
                                                    <div class="text-[11px] text-gray-500">Terakhir diubah oleh: {{ $plan->updater?->name ?? '-' }}</div>
                                                    <button class="w-full px-3 py-1.5 text-xs font-semibold text-white bg-sp-primary rounded-md">Simpan</button>
                                                </form>
                                                <form action="{{ route('plans.destroy', $plan) }}" method="POST" class="mt-2" onsubmit="return confirm('Hapus plan ini?')">
                                                    @csrf @method('DELETE')
                                                    <button class="w-full px-3 py-1.5 text-xs font-semibold text-red-600 border border-red-200 rounded-md">Hapus Plan</button>
                                                </form>
                                            </div>
                                        </details>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    @if($plans->isEmpty())
                        <tr><td colspan="6" class="px-4 py-8 text-center text-gray-500">Tidak ada plan pada bulan ini.</td></tr>
                    @endif
                </tbody>
            </table>
        </div>
        <div class="flex flex-col sm:flex-row items-center justify-between gap-2 px-4 py-3 border-t border-gray-100">
            <div class="text-sm">{{ $plans->links() }}</div>
        </div>
        @endif
    </x-card>

    @if(auth()->user()->hasPermission('plan.target'))
        <x-card>
            <x-slot name="title">Target Plan Maintenance Bulan {{ $monthDate->translatedFormat('F Y') }}</x-slot>
            <form action="{{ route('plans.target.update') }}" method="POST" class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
                @csrf
                @method('PUT')
                <input type="hidden" name="period" value="{{ $month }}">
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Target</label>
                    <input type="number" name="target" min="0" max="10000" value="{{ $target?->target ?? 0 }}" class="w-full text-sm px-3 py-2 border border-gray-300 rounded-md" required>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Realisasi</label>
                    <div class="text-sm font-semibold text-sp-navy">{{ $actual }}</div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Sisa</label>
                    <div class="text-sm font-semibold text-sp-navy">{{ max(0, ($target?->target ?? 0) - $actual) }}</div>
                </div>
                <button class="px-4 py-2 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">Simpan Target</button>
            </form>
            @php
                $pct = ($target && $target->target > 0) ? min(100, round(($actual / $target->target) * 100, 1)) : 0;
            @endphp
            <div class="mt-3">
                <div class="w-full bg-gray-200 rounded-full h-2.5">
                    <div class="bg-sp-primary h-2.5 rounded-full" style="width: {{ $pct }}%"></div>
                </div>
                <div class="text-xs text-gray-500 mt-1">{{ $pct }}% tercapai</div>
            </div>
        </x-card>
    @endif
</div>
@endsection
