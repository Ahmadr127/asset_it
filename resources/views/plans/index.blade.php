@extends('layouts.app')

@section('title', 'Plan Maintenance')

@section('content')
@php
    $monthDate = \Carbon\Carbon::parse($month.'-01');
    $prevMonth = $monthDate->copy()->subMonth()->format('Y-m');
    $nextMonth = $monthDate->copy()->addMonth()->format('Y-m');
@endphp

@if(auth()->user()->hasPermission('plan.target'))
        <x-card class="my-4">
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

<div class="space-y-4">
    <x-card padding="false">
        <x-slot name="title">Plan Maintenance</x-slot>
        <x-slot name="subtitle">Daftar plan maintenance bulan {{ $monthDate->translatedFormat('F Y') }}</x-slot>
        <x-slot name="actions">
            <div class="flex items-center gap-2">
                <a href="{{ route('plans.index', ['view' => 'list', 'month' => $month, 'search' => $search]) }}" class="px-3 py-1.5 text-xs font-semibold rounded-md {{ $view === 'list' ? 'bg-sp-primary text-white' : 'bg-gray-100 text-gray-600' }}">Tabel</a>
                <a href="{{ route('plans.index', ['view' => 'calendar', 'month' => $month, 'search' => $search]) }}" class="px-3 py-1.5 text-xs font-semibold rounded-md {{ $view === 'calendar' ? 'bg-sp-primary text-white' : 'bg-gray-100 text-gray-600' }}">Kalender</a>
            </div>
        </x-slot>

        <form method="GET" class="px-4 py-3 border-b border-gray-100 flex flex-wrap gap-2 items-end">
            <input type="hidden" name="view" value="{{ $view }}">
            <div class="flex-1 min-w-[200px]">
                <label class="block text-xs font-semibold text-gray-600 mb-1">Pencarian</label>
                <input type="text" name="search" value="{{ $search }}" placeholder="Kode/nama aset, PIC, nomor record, status..."
                       class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md">
            </div>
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

                $byDay = collect($plans)
                    ->filter(function ($p) {
                        $record = $p->resolvedRecord();

                        return $record
                            && $record->status === 'Selesai'
                            && $record->maintenance_date !== null;
                    })
                    ->groupBy(fn ($p) => $p->resolvedRecord()->maintenance_date->format('Y-m-d'));
            @endphp
            <div class="px-4 py-3 flex items-center justify-between">
                <a href="{{ route('plans.index', ['view' => 'calendar', 'month' => $prevMonth, 'search' => $search]) }}" class="px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">&laquo; Prev</a>
                <div class="text-sm font-bold text-sp-navy">{{ $start->translatedFormat('F Y') }}</div>
                <a href="{{ route('plans.index', ['view' => 'calendar', 'month' => $nextMonth, 'search' => $search]) }}" class="px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">Next &raquo;</a>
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
                                    $tujuan = $p->asset_id ? route('assets.show', $p->asset_id) : null;
                                    $nama = $p->asset?->asset_name ?: ($p->asset?->asset_code ?? '—');
                                    $kode = $p->asset?->asset_code;
                                @endphp
                                <a @if($tujuan) href="{{ $tujuan }}" @endif
                                   class="mt-0.5 block text-[10px] truncate rounded px-1 bg-emerald-100 text-emerald-700">
                                    {{ $nama }}
                                    @if($kode)
                                        <span class="opacity-70">· {{ $kode }}</span>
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
                    <th class="px-3 py-2 text-left font-semibold text-gray-700">No</th>
                    <th class="px-3 py-2 text-left font-semibold text-gray-700">Dibuat</th>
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
                            <td class="px-3 py-2 text-xs text-gray-400">{{ ($plans->currentPage() - 1) * $plans->perPage() + $loop->iteration }}</td>
                            <td class="px-3 py-2 text-xs">{{ $plan->created_at?->format('d/m/Y') ?? '—' }}</td>
                            <td class="px-3 py-2">
                                <div class="font-semibold {{ $plan->source === 'ASSIGN' ? 'text-blue-600' : '' }}">{{ $plan->asset?->asset_name ?: $plan->asset?->asset_code }}</div>
                                <div class="text-[11px] text-gray-400">{{ $plan->asset?->asset_code }}{{ $plan->asset?->deviceType?->name ? ' · '.$plan->asset?->deviceType?->name : '' }}</div>
                            </td>
                            <td class="px-3 py-2 text-xs">{{ $plan->asset?->pic_name ?: '—' }}</td>
                            <td class="px-3 py-2 text-xs">
                                <div>{{ $plan->status }}</div>
                                @if($plan->cancelled_at)
                                    <div class="text-[11px] text-gray-500">
                                        Dibatalkan {{ $plan->cancelled_at->format('d/m/Y H:i') }}
                                    </div>
                                    <div class="text-[11px] text-gray-400">oleh {{ $plan->canceller?->name ?? '—' }}</div>
                                    @if($plan->cancellation_reason)
                                        <div class="text-[11px] text-gray-400 italic">{{ $plan->cancellation_reason }}</div>
                                    @endif
                                @endif
                            </td>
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
                                    {{-- Maintenance hanya untuk plan berstatus Terjadwal.
                                         Plan Dibatalkan/Ditunda/Selesai tidak boleh
                                         menghasilkan record baru dari sini. --}}
                                    @if($plan->status === 'Terjadwal' && ! $sudahRealisasi && auth()->user()->hasPermission('maintenance.create'))
                                        <a href="{{ route('maintenance.create', ['asset_id' => $plan->asset_id, 'plan_id' => $plan->id]) }}"
                                           class="text-emerald-600 text-xs font-semibold hover:underline">Maintenance</a>
                                    @endif
                                    @if($plan->isActive() && auth()->user()->hasPermission('plan.cancel'))
                                        <button type="button"
                                            class="text-red-600 text-xs font-semibold hover:underline"
                                            onclick="cancelPlan({{ $plan->id }}, @js($plan->asset?->asset_code ?: $plan->asset?->asset_name ?: 'aset ini'))">
                                            Batalkan
                                        </button>
                                    @endif
                                    @if(auth()->user()->hasPermission('plan.manage'))
                                        <details class="relative inline-block">
                                            <summary class="cursor-pointer text-sp-primary text-xs font-semibold">Ubah</summary>
                                            <div class="absolute right-0 z-30 mt-2 w-72 bg-white border border-gray-200 rounded-lg p-3 shadow-xl">
                                                <form action="{{ route('plans.update', $plan) }}" method="POST" class="space-y-2">
                                                    @csrf @method('PUT')
                                                    <select name="status" class="w-full text-sm px-2 py-1.5 border border-gray-300 rounded-md">
                                                        @foreach($statuses as $status)
                                                            <option value="{{ $status }}" {{ $plan->status === $status ? 'selected' : '' }}>{{ $status }}</option>
                                                        @endforeach
                                                    </select>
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
                        <tr><td colspan="7" class="px-4 py-8 text-center text-gray-500">{{ $search !== '' ? 'Tidak ada plan yang cocok dengan pencarian.' : 'Tidak ada plan pada bulan ini.' }}</td></tr>
                    @endif
                </tbody>
            </table>
        </div>
        <div class="flex flex-col sm:flex-row items-center justify-between gap-2 px-4 py-3 border-t border-gray-100">
            <div class="text-sm">{{ $plans->links() }}</div>
        </div>
        @endif
    </x-card>

    @if(auth()->user()->hasPermission('plan.cancel'))
        {{-- Modal pembatalan plan. "Dibatalkan oleh" tidak diinput: nilainya
             diambil dari akun yang sedang login saat form dikirim. --}}
        <div x-data="{
                open: false,
                action: '',
                asset: ''
            }"
            @open-cancel-plan.window="open = true; action = $event.detail.action; asset = $event.detail.asset"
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
                     role="dialog" aria-modal="true" aria-labelledby="cancel-plan-title">
                    <form id="cancelPlanForm" method="POST" :action="action">
                        @csrf
                        <div class="flex items-start gap-3 p-5">
                            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-red-100 text-red-600">
                                <i class="bi bi-x-circle text-xl"></i>
                            </div>
                            <div class="min-w-0">
                                <h3 id="cancel-plan-title" class="text-base font-bold text-sp-navy">Batalkan Plan Maintenance</h3>
                                <p class="mt-1 text-sm text-gray-500">
                                    Batalkan plan untuk <span class="font-semibold text-gray-700" x-text="asset"></span>?
                                </p>
                            </div>
                        </div>

                        <div class="space-y-3 border-t border-gray-100 px-5 py-4">
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-gray-600">Dibatalkan oleh</label>
                                <div class="flex items-center gap-2 rounded-md border border-gray-200 bg-gray-50 px-3 py-1.5 text-sm text-gray-700">
                                    <i class="bi bi-person-check text-gray-400"></i>
                                    {{ auth()->user()->name }}
                                </div>
                                <p class="mt-1 text-[11px] text-gray-400">Terisi otomatis dari akun yang sedang login.</p>
                            </div>

                            <div>
                                <label for="cancellation_reason" class="mb-1 block text-xs font-semibold text-gray-600">Catatan</label>
                                <textarea id="cancellation_reason" name="cancellation_reason" rows="3" maxlength="1000"
                                          class="w-full rounded-md border border-gray-300 px-3 py-1.5 text-sm"
                                          placeholder="Alasan pembatalan (opsional)"></textarea>
                            </div>
                        </div>

                        <div class="flex justify-end gap-2 border-t border-gray-100 bg-gray-50 px-5 py-3">
                            <button type="button"
                                    class="rounded-md border border-gray-300 bg-white px-3 py-1.5 text-xs font-semibold text-gray-600 hover:bg-gray-100"
                                    @click="open = false">Batal</button>
                            <button type="submit"
                                    class="rounded-md bg-red-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500/30">
                                Batalkan Plan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <script>
            function cancelPlan(id, asset) {
                window.dispatchEvent(new CustomEvent('open-cancel-plan', {
                    detail: { action: '{{ url('plans') }}/' + id + '/cancel', asset: asset },
                }));
            }
        </script>
    @endif

</div>
@endsection
