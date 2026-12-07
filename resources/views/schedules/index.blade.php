@extends('layouts.app')

@section('title', 'Jadwal Maintenance')

@section('content')
<div class="space-y-4">
    <x-card padding="false">
        <x-slot name="title">Jadwal Maintenance</x-slot>
        <x-slot name="subtitle">Jadwal preventif per perangkat</x-slot>
        <x-slot name="actions">
            @if(auth()->user()->hasPermission('schedule.manage'))
                <form action="{{ route('schedules.generate') }}" method="POST" onsubmit="return confirm('Buat jadwal dari tanggal maintenance berikutnya?')">
                    @csrf
                    <button class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50"><i class="bi bi-magic"></i> Generate</button>
                </form>
            @endif
        </x-slot>

        <div class="flex flex-wrap items-center justify-between gap-2 px-4 pt-3 border-b border-gray-100">
            <div class="flex flex-wrap gap-1">
                @foreach(['upcoming' => 'Mendatang', 'due' => 'Jatuh Tempo', 'late' => 'Terlambat', 'done' => 'Selesai', 'all' => 'Semua'] as $key => $label)
                    <a href="{{ route('schedules.index', ['tab' => $key, 'view' => $view ?? 'list', 'month' => $month ?? now()->format('Y-m')]) }}" class="px-3 py-2 text-sm font-semibold border-b-2 -mb-px {{ $tab === $key ? 'border-sp-primary text-sp-primary' : 'border-transparent text-gray-500 hover:text-sp-navy' }}">{{ $label }}</a>
                @endforeach
            </div>
            <div class="flex gap-1">
                <a href="{{ route('schedules.index', ['tab' => $tab, 'view' => 'list', 'month' => $month ?? now()->format('Y-m')]) }}" class="px-3 py-1.5 text-xs font-semibold rounded-md {{ ($view ?? 'list') === 'list' ? 'bg-sp-primary text-white' : 'bg-gray-100 text-gray-600' }}">Tabel</a>
                <a href="{{ route('schedules.index', ['tab' => $tab, 'view' => 'calendar', 'month' => $month ?? now()->format('Y-m')]) }}" class="px-3 py-1.5 text-xs font-semibold rounded-md {{ ($view ?? 'list') === 'calendar' ? 'bg-sp-primary text-white' : 'bg-gray-100 text-gray-600' }}">Kalender</a>
            </div>
        </div>

        <form method="GET" class="px-4 py-3 border-b border-gray-100 flex flex-wrap gap-2 items-end">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Teknisi</label>
                <select name="technician_user_id" class="px-3 py-1.5 text-sm border border-gray-300 rounded-md">
                    <option value="">Semua</option>
                    @foreach($technicians as $technician)
                        <option value="{{ $technician->id }}" {{ request('technician_user_id') == $technician->id ? 'selected' : '' }}>{{ $technician->name }}</option>
                    @endforeach
                </select>
            </div>
            <button class="px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">Filter</button>
            <a href="{{ route('schedules.index', ['tab' => $tab]) }}" class="px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">Reset</a>
        </form>

        @if(($view ?? 'list') === 'calendar')
            @php
                $start = $calendarStart ?? \Carbon\Carbon::parse(($month ?? now()->format('Y-m')).'-01');
                $daysInMonth = $start->daysInMonth;
                $firstDow = $start->dayOfWeek; // 0=Sun
                $byDay = collect($schedules)->groupBy(fn($s) => $s->scheduled_date->format('Y-m-d'));
                $prevMonth = $start->copy()->subMonth()->format('Y-m');
                $nextMonth = $start->copy()->addMonth()->format('Y-m');
            @endphp
            <div class="px-4 py-3 flex items-center justify-between">
                <a href="{{ route('schedules.index', ['tab' => $tab, 'view' => 'calendar', 'month' => $prevMonth]) }}" class="px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">&laquo; Prev</a>
                <div class="text-sm font-bold text-sp-navy">{{ $start->translatedFormat('F Y') }}</div>
                <a href="{{ route('schedules.index', ['tab' => $tab, 'view' => 'calendar', 'month' => $nextMonth]) }}" class="px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">Next &raquo;</a>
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
                            @foreach($items as $s)
                                <div class="mt-0.5 text-[10px] truncate rounded px-1 {{ $s->status === 'Selesai' ? 'bg-emerald-100 text-emerald-700' : ($s->status === 'Terlambat' ? 'bg-red-100 text-red-700' : 'bg-sp-primary/10 text-sp-primary') }}" title="{{ $s->asset?->asset_code }}">
                                    {{ $s->asset?->asset_code }}
                                </div>
                            @endforeach
                        </div>
                    @endfor
                </div>
            </div>
        @else
        <form action="{{ route('schedules.bulk-assign') }}" method="POST">
            @csrf
            <div class="overflow-x-auto">
                <table class="w-full text-sm min-w-max">
                    <thead><tr class="bg-gray-100">
                        <th class="px-3 py-2 w-8"></th>
                        <th class="px-3 py-2 text-left font-semibold text-gray-700">Tanggal</th>
                        <th class="px-3 py-2 text-left font-semibold text-gray-700">Aset</th>
                        <th class="px-3 py-2 text-left font-semibold text-gray-700">Pengguna</th>
                        <th class="px-3 py-2 text-left font-semibold text-gray-700">Teknisi</th>
                        <th class="px-3 py-2 text-left font-semibold text-gray-700">Status</th>
                        <th class="px-3 py-2 text-left font-semibold text-gray-700">Sumber</th>
                        <th class="px-3 py-2 text-left font-semibold text-gray-700">Aksi</th>
                    </tr></thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($schedules as $schedule)
                            <tr class="hover:bg-gray-50">
                                <td class="px-3 py-2"><input type="checkbox" name="ids[]" value="{{ $schedule->id }}" class="rounded text-sp-primary"></td>
                                <td class="px-3 py-2 text-xs">{{ $schedule->scheduled_date->format('d/m/Y') }}</td>
                                <td class="px-3 py-2">
                                    <div class="font-semibold">{{ $schedule->asset?->asset_code }}</div>
                                    <div class="text-[11px] text-gray-400">{{ $schedule->asset?->deviceType?->name }}</div>
                                </td>
                                <td class="px-3 py-2 text-xs">{{ $schedule->asset?->pic_name ?: '—' }}</td>
                                <td class="px-3 py-2 text-xs">{{ $schedule->technician?->name ?: '—' }}</td>
                                <td class="px-3 py-2 text-xs">{{ $schedule->status }}</td>
                                <td class="px-3 py-2 text-xs">{{ $schedule->source }}</td>
                                <td class="px-3 py-2">
                                    <details class="relative inline-block">
                                        <summary class="cursor-pointer text-sp-primary text-xs font-semibold">Ubah</summary>
                                        <div class="absolute right-0 z-30 mt-2 w-72 bg-white border border-gray-200 rounded-lg p-3 shadow-xl">
                                            <form action="{{ route('schedules.update', $schedule) }}" method="POST" class="space-y-2">
                                                @csrf @method('PUT')
                                                <input type="date" name="scheduled_date" value="{{ $schedule->scheduled_date->format('Y-m-d') }}" class="w-full text-sm px-2 py-1.5 border border-gray-300 rounded-md">
                                                <select name="technician_user_id" class="w-full text-sm px-2 py-1.5 border border-gray-300 rounded-md">
                                                    <option value="">— Teknisi —</option>
                                                    @foreach($technicians as $technician)
                                                        <option value="{{ $technician->id }}" {{ $schedule->technician_user_id == $technician->id ? 'selected' : '' }}>{{ $technician->name }}</option>
                                                    @endforeach
                                                </select>
                                                <select name="status" class="w-full text-sm px-2 py-1.5 border border-gray-300 rounded-md">
                                                    @foreach($statuses as $status)
                                                        <option value="{{ $status }}" {{ $schedule->status === $status ? 'selected' : '' }}>{{ $status }}</option>
                                                    @endforeach
                                                </select>
                                                <input name="notes" value="{{ $schedule->notes }}" class="w-full text-sm px-2 py-1.5 border border-gray-300 rounded-md" placeholder="Catatan">
                                                <button class="w-full px-3 py-1.5 text-xs font-semibold text-white bg-sp-primary rounded-md">Simpan</button>
                                            </form>
                                            <form action="{{ route('schedules.destroy', $schedule) }}" method="POST" class="mt-2" onsubmit="return confirm('Hapus jadwal ini?')">
                                                @csrf @method('DELETE')
                                                <button class="w-full px-3 py-1.5 text-xs font-semibold text-red-600 border border-red-200 rounded-md">Hapus Jadwal</button>
                                            </form>
                                        </div>
                                    </details>
                                </td>
                            </tr>
                        @endforeach
                        @if($schedules->isEmpty())
                            <tr><td colspan="8" class="px-4 py-8 text-center text-gray-500">Tidak ada jadwal pada tab ini.</td></tr>
                        @endif
                    </tbody>
                </table>
            </div>
            <div class="flex flex-col sm:flex-row items-center justify-between gap-2 px-4 py-3 border-t border-gray-100">
                <div class="flex items-center gap-2">
                    @if(auth()->user()->hasPermission('schedule.manage'))
                        <select name="technician_user_id" class="text-xs px-2 py-1.5 border border-gray-300 rounded-md">
                            <option value="">Pilih teknisi untuk yang dicentang</option>
                            @foreach($technicians as $technician)
                                <option value="{{ $technician->id }}">{{ $technician->name }}</option>
                            @endforeach
                        </select>
                        <button class="px-3 py-1.5 text-xs font-semibold text-white bg-sp-primary rounded-md">Assign Massal</button>
                    @endif
                </div>
                <div class="text-sm">{{ $schedules->links() }}</div>
            </div>
        </form>
        @endif
    </x-card>

    @if(auth()->user()->hasPermission('schedule.manage'))
        <x-card>
            <x-slot name="title">Tambah Jadwal Manual</x-slot>
            <form action="{{ route('schedules.store') }}" method="POST" class="grid grid-cols-1 md:grid-cols-5 gap-3 items-end">
                @csrf
                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Aset</label>
                    <select name="asset_id" class="w-full text-sm px-3 py-2 border border-gray-300 rounded-md" required>
                        <option value="">— Pilih —</option>
                        @foreach($assets as $asset)
                            <option value="{{ $asset->id }}">{{ $asset->asset_code }} — {{ $asset->deviceType?->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div><label class="block text-xs font-semibold text-gray-600 mb-1">Tanggal</label><input type="date" name="scheduled_date" value="{{ now()->addMonth()->toDateString() }}" class="w-full text-sm px-3 py-2 border border-gray-300 rounded-md" required></div>
                <div><label class="block text-xs font-semibold text-gray-600 mb-1">Teknisi</label>
                    <select name="technician_user_id" class="w-full text-sm px-3 py-2 border border-gray-300 rounded-md">
                        <option value="">—</option>
                        @foreach($technicians as $technician)<option value="{{ $technician->id }}">{{ $technician->name }}</option>@endforeach
                    </select>
                </div>
                <button class="px-4 py-2 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">Simpan</button>
            </form>
        </x-card>
    @endif
</div>
@endsection
