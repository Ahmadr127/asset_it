@extends('layouts.app')

@section('title', 'Detail Aset')

@section('content')
<div class="space-y-4" x-data="{ tab: 'ringkasan' }">
    <x-card>
        <x-slot name="title">{{ $asset->asset_code }} — {{ $asset->deviceType?->name }}</x-slot>
        <x-slot name="subtitle">{{ trim(($asset->brand ?? '').' '.($asset->model ?? '')) ?: 'Tanpa merek/model' }}</x-slot>
        <x-slot name="actions">
            <a href="{{ route('assets.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
            @if(auth()->user()->hasPermission('maintenance.create'))
                <a href="{{ route('maintenance.create', ['asset_id' => $asset->id]) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-emerald-600 hover:bg-emerald-700">
                    <i class="bi bi-clipboard-plus"></i> Buat Maintenance
                </a>
            @endif
            @if(auth()->user()->hasPermission('asset.update'))
                <a href="{{ route('assets.edit', $asset) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">
                    <i class="bi bi-pencil"></i> Edit
                </a>
            @endif
        </x-slot>

        <div class="flex flex-col md:flex-row gap-5">
            <div class="md:w-48 flex-shrink-0">
                @if($asset->photo_path)
                    <img src="{{ asset('storage/'.$asset->photo_path) }}" class="w-full rounded-lg border border-gray-200" alt="Foto aset">
                @else
                    <div class="w-full h-32 rounded-lg border border-dashed border-gray-300 flex items-center justify-center text-gray-300">
                        <i class="bi {{ $asset->deviceType?->icon ?: 'bi-hdd-stack' }} text-4xl"></i>
                    </div>
                @endif
                <div class="mt-3 text-center">
                    @php
                        $healthColor = match($asset->current_health_status) {
                            'BAIK' => 'bg-emerald-100 text-emerald-700',
                            'PERHATIAN' => 'bg-amber-100 text-amber-700',
                            'KRITIS' => 'bg-red-100 text-red-700',
                            default => 'bg-gray-100 text-gray-600',
                        };
                    @endphp
                    <span class="px-3 py-1 rounded-full text-xs font-bold {{ $healthColor }}">{{ str_replace('_', ' ', $asset->current_health_status) }}</span>
                    <div class="text-xs text-gray-500 mt-2">{{ $asset->asset_status }}</div>
                </div>
            </div>

            <div class="flex-1 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 text-sm">
                <div><div class="text-[11px] uppercase font-semibold text-gray-400">Hostname</div><div class="font-semibold">{{ $asset->hostname ?: '—' }}</div></div>
                <div><div class="text-[11px] uppercase font-semibold text-gray-400">Serial Number</div><div class="font-mono">{{ $asset->serial_number ?: '—' }}</div></div>
                <div><div class="text-[11px] uppercase font-semibold text-gray-400">Nomor Inventaris</div><div>{{ $asset->inventory_number ?: '—' }}</div></div>
                <div><div class="text-[11px] uppercase font-semibold text-gray-400">Pengguna</div><div>{{ $asset->currentEmployee?->full_name ?: '—' }}</div></div>
                <div><div class="text-[11px] uppercase font-semibold text-gray-400">Unit Kerja</div><div>{{ $asset->currentOrganizationUnit?->name ?: '—' }}</div></div>
                <div><div class="text-[11px] uppercase font-semibold text-gray-400">Lokasi</div><div>{{ $asset->currentLocation?->label() ?: ($asset->location?->label() ?: '—') }}</div></div>
                <div><div class="text-[11px] uppercase font-semibold text-gray-400">Sistem Operasi</div><div>{{ $asset->operating_system ?: '—' }}</div></div>
                <div><div class="text-[11px] uppercase font-semibold text-gray-400">Prosesor / RAM</div><div>{{ $asset->processor ?: '—' }}{{ $asset->ram_gb ? ' / '.$asset->ram_gb.' GB' : '' }}</div></div>
                <div><div class="text-[11px] uppercase font-semibold text-gray-400">Storage</div><div>{{ $asset->storage_summary ?: '—' }}</div></div>
                <div><div class="text-[11px] uppercase font-semibold text-gray-400">IP / MAC</div><div>{{ $asset->ip_address ?: '—' }} / {{ $asset->mac_address ?: '—' }}</div></div>
                <div><div class="text-[11px] uppercase font-semibold text-gray-400">Garansi</div><div>{{ $asset->warranty_status }}{{ $asset->warranty_until ? ' s.d. '.$asset->warranty_until->format('d/m/Y') : '' }}</div></div>
                <div><div class="text-[11px] uppercase font-semibold text-gray-400">Maintenance Berikutnya</div><div class="font-semibold {{ $asset->next_maintenance_date && $asset->next_maintenance_date->isPast() ? 'text-red-600' : '' }}">{{ $asset->next_maintenance_date?->format('d/m/Y') ?: '—' }}</div></div>
            </div>
        </div>

        <div class="border-t border-gray-100 mt-4">
            <h4 class="text-sm font-bold text-sp-navy mt-3 mb-2">Spesifikasi Tambahan</h4>
            <x-dynamic-values :groups="$assetGroups" :values="$assetValues" />
            @if($assetGroups->isEmpty())<p class="text-xs text-gray-400">Belum ada spesifikasi tambahan.</p>@endif
        </div>
    </x-card>

    <div class="flex flex-wrap gap-1 border-b border-gray-200">
        @foreach(['ringkasan' => 'Penugasan', 'storage' => 'Storage', 'maintenance' => 'Maintenance', 'jadwal' => 'Jadwal', 'tindak' => 'Tindak Lanjut', 'perbaikan' => 'Perbaikan'] as $key => $label)
            <button @click="tab = '{{ $key }}'" :class="tab === '{{ $key }}' ? 'border-sp-primary text-sp-primary' : 'border-transparent text-gray-500 hover:text-sp-navy'" class="px-4 py-2 text-sm font-semibold border-b-2 -mb-px">
                {{ $label }}
            </button>
        @endforeach
    </div>

    <div x-show="tab === 'ringkasan'" class="space-y-4">
        <x-card padding="false">
            <x-slot name="title">Riwayat Penugasan</x-slot>
            <x-table :columns="['Peran', 'Pengguna', 'Unit', 'Lokasi', 'Mulai', 'Selesai', 'Status', 'Aksi']" empty="Belum ada penugasan.">
                @foreach($asset->assignments->sortByDesc('start_date') as $assignment)
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-2.5 text-xs">{{ $assignment->assignment_role }}</td>
                        <td class="px-4 py-2.5">{{ $assignment->employee_name_snapshot ?: $assignment->employee?->full_name }}</td>
                        <td class="px-4 py-2.5">{{ $assignment->organization_unit_snapshot ?: '—' }}</td>
                        <td class="px-4 py-2.5">{{ $assignment->location_snapshot ?: '—' }}</td>
                        <td class="px-4 py-2.5 text-xs">{{ $assignment->start_date?->format('d/m/Y') }}</td>
                        <td class="px-4 py-2.5 text-xs">{{ $assignment->end_date?->format('d/m/Y') ?: '—' }}</td>
                        <td class="px-4 py-2.5">
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $assignment->is_current ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-600' }}">{{ $assignment->status }}</span>
                        </td>
                        <td class="px-4 py-2.5">
                            @if($assignment->is_current && auth()->user()->hasPermission('asset.update'))
                                <form action="{{ route('assets.assignments.release', [$asset, $assignment]) }}" method="POST" onsubmit="return confirm('Lepas penugasan ini?')">
                                    @csrf
                                    <input type="hidden" name="end_date" value="{{ now()->toDateString() }}">
                                    <button class="text-red-600 hover:underline text-xs font-semibold">Lepas</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </x-table>
        </x-card>

        @if(auth()->user()->hasPermission('asset.update'))
            <x-card>
                <x-slot name="title">Tambah Penugasan</x-slot>
                <form action="{{ route('assets.assignments.store', $asset) }}" method="POST" class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
                    @csrf
                    <div class="md:col-span-1">
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Pengguna</label>
                        <select name="employee_id" class="w-full text-sm px-3 py-2 border border-gray-300 rounded-md" required>
                            <option value="">— Pilih —</option>
                            @foreach(\App\Models\Employee::where('status', 'Aktif')->orderBy('full_name')->get() as $employee)
                                <option value="{{ $employee->id }}">{{ $employee->full_name }} — {{ $employee->nik }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Peran</label>
                        <select name="assignment_role" class="w-full text-sm px-3 py-2 border border-gray-300 rounded-md">
                            <option value="PENGGUNA_UTAMA">Pengguna Utama</option>
                            <option value="PIC_UNIT">PIC Unit</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Tanggal Mulai</label>
                        <input type="date" name="start_date" value="{{ now()->toDateString() }}" class="w-full text-sm px-3 py-2 border border-gray-300 rounded-md" required>
                    </div>
                    <button class="px-4 py-2 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">Simpan</button>
                </form>
            </x-card>
        @endif

        <x-card padding="false">
            <x-slot name="title">Riwayat Perpindahan</x-slot>
            <x-table :columns="['Waktu', 'Tipe', 'Dari', 'Ke', 'Alasan']" empty="Belum ada perpindahan.">
                @foreach($asset->movements->sortByDesc('moved_at') as $movement)
                    <tr>
                        <td class="px-4 py-2 text-xs">{{ $movement->moved_at?->format('d/m/Y H:i') }}</td>
                        <td class="px-4 py-2 text-xs">{{ $movement->movement_type }}</td>
                        <td class="px-4 py-2 text-xs">{{ $movement->from_value ?: '—' }}</td>
                        <td class="px-4 py-2 text-xs">{{ $movement->to_value ?: '—' }}</td>
                        <td class="px-4 py-2 text-xs">{{ $movement->reason ?: '—' }}</td>
                    </tr>
                @endforeach
            </x-table>
        </x-card>
    </div>

    <div x-show="tab === 'storage'" class="space-y-4">
        <x-card padding="false">
            <x-slot name="title">Media Penyimpanan</x-slot>
            <x-table :columns="['Tipe', 'Antarmuka', 'Merek / Model', 'Serial', 'Kapasitas', 'Terpasang', 'Status', 'Aksi']" empty="Belum ada data storage.">
                @foreach($asset->storageDevices as $storage)
                    <tr>
                        <td class="px-4 py-2.5">{{ $storage->storage_type }}</td>
                        <td class="px-4 py-2.5">{{ $storage->interface ?: '—' }}</td>
                        <td class="px-4 py-2.5">{{ trim(($storage->brand ?? '').' '.($storage->model ?? '')) ?: '—' }}</td>
                        <td class="px-4 py-2.5 font-mono text-xs">{{ $storage->serial_number ?: '—' }}</td>
                        <td class="px-4 py-2.5">{{ $storage->capacity_gb ? $storage->capacity_gb.' GB' : '—' }}</td>
                        <td class="px-4 py-2.5 text-xs">{{ $storage->installed_at?->format('d/m/Y') ?: '—' }}</td>
                        <td class="px-4 py-2.5"><span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $storage->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-600' }}">{{ $storage->is_active ? 'Aktif' : 'Dilepas' }}</span></td>
                        <td class="px-4 py-2.5">
                            @if($storage->is_active && auth()->user()->hasPermission('asset.update'))
                                <form action="{{ route('assets.storage.destroy', [$asset, $storage]) }}" method="POST" onsubmit="return confirm('Tandai storage ini sudah dilepas?')">@csrf @method('DELETE')
                                    <button class="text-red-600 text-xs font-semibold hover:underline">Lepas</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </x-table>
        </x-card>

        @if(auth()->user()->hasPermission('asset.update'))
            <x-card>
                <x-slot name="title">Tambah Storage</x-slot>
                <form action="{{ route('assets.storage.store', $asset) }}" method="POST" class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
                    @csrf
                    <div><label class="block text-xs font-semibold text-gray-600 mb-1">Tipe</label><select name="storage_type" class="w-full text-sm px-3 py-2 border border-gray-300 rounded-md"><option>SSD</option><option>HDD</option><option>NVMe</option></select></div>
                    <div><label class="block text-xs font-semibold text-gray-600 mb-1">Antarmuka</label><input name="interface" class="w-full text-sm px-3 py-2 border border-gray-300 rounded-md" placeholder="SATA / NVMe"></div>
                    <div><label class="block text-xs font-semibold text-gray-600 mb-1">Merek</label><input name="brand" class="w-full text-sm px-3 py-2 border border-gray-300 rounded-md"></div>
                    <div><label class="block text-xs font-semibold text-gray-600 mb-1">Model</label><input name="model" class="w-full text-sm px-3 py-2 border border-gray-300 rounded-md"></div>
                    <div><label class="block text-xs font-semibold text-gray-600 mb-1">Serial</label><input name="serial_number" class="w-full text-sm px-3 py-2 border border-gray-300 rounded-md"></div>
                    <div><label class="block text-xs font-semibold text-gray-600 mb-1">Kapasitas (GB)</label><input type="number" name="capacity_gb" class="w-full text-sm px-3 py-2 border border-gray-300 rounded-md"></div>
                    <div><label class="block text-xs font-semibold text-gray-600 mb-1">Tanggal Pasang</label><input type="date" name="installed_at" class="w-full text-sm px-3 py-2 border border-gray-300 rounded-md"></div>
                    <button class="px-4 py-2 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">Tambah</button>
                </form>
            </x-card>
        @endif
    </div>

    <div x-show="tab === 'maintenance'">
        <x-card padding="false">
            <x-slot name="title">Riwayat Maintenance</x-slot>
            <x-table :columns="['Nomor', 'Tanggal', 'Teknisi', 'Kondisi Akhir', 'Status', 'Aksi']" empty="Belum ada maintenance.">
                @foreach($asset->maintenanceRecords as $record)
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-2.5 font-semibold">{{ $record->maintenance_no }}</td>
                        <td class="px-4 py-2.5 text-xs">{{ $record->maintenance_date->format('d/m/Y') }}</td>
                        <td class="px-4 py-2.5">{{ $record->technician?->name ?: '—' }}</td>
                        <td class="px-4 py-2.5">{{ $record->evaluated_status }}</td>
                        <td class="px-4 py-2.5">{{ $record->status }}</td>
                        <td class="px-4 py-2.5"><a href="{{ route('maintenance.show', $record) }}" class="text-sp-primary text-xs font-semibold hover:underline">Detail</a></td>
                    </tr>
                @endforeach
            </x-table>
        </x-card>
    </div>

    <div x-show="tab === 'jadwal'">
        <x-card padding="false">
            <x-slot name="title">Jadwal Maintenance</x-slot>
            <x-table :columns="['Tanggal', 'Teknisi', 'Status', 'Sumber', 'Catatan']" empty="Tidak ada jadwal aktif.">
                @foreach($asset->schedules as $schedule)
                    <tr>
                        <td class="px-4 py-2.5 text-xs">{{ $schedule->scheduled_date->format('d/m/Y') }}</td>
                        <td class="px-4 py-2.5">{{ $schedule->technician?->name ?: '—' }}</td>
                        <td class="px-4 py-2.5">{{ $schedule->status }}</td>
                        <td class="px-4 py-2.5 text-xs">{{ $schedule->source }}</td>
                        <td class="px-4 py-2.5 text-xs">{{ $schedule->notes ?: '—' }}</td>
                    </tr>
                @endforeach
            </x-table>
        </x-card>
    </div>

    <div x-show="tab === 'tindak'">
        <x-card padding="false">
            <x-slot name="title">Tindak Lanjut</x-slot>
            <x-table :columns="['Judul', 'Prioritas', 'Status', 'Target', 'PIC']" empty="Tidak ada tindak lanjut.">
                @foreach($asset->followUps as $followUp)
                    <tr>
                        <td class="px-4 py-2.5">{{ $followUp->title }}</td>
                        <td class="px-4 py-2.5">{{ $followUp->priority }}</td>
                        <td class="px-4 py-2.5">{{ $followUp->status }}</td>
                        <td class="px-4 py-2.5 text-xs">{{ $followUp->target_date?->format('d/m/Y') ?: '—' }}</td>
                        <td class="px-4 py-2.5">{{ $followUp->pic_name ?: $followUp->pic?->name ?: '—' }}</td>
                    </tr>
                @endforeach
            </x-table>
        </x-card>
    </div>

    <div x-show="tab === 'perbaikan'">
        <x-card padding="false">
            <x-slot name="title">Riwayat Perbaikan</x-slot>
            <x-table :columns="['Tanggal', 'Tipe', 'Komponen', 'Biaya', 'Vendor', 'Keterangan']" empty="Belum ada perbaikan.">
                @foreach($asset->repairs as $repair)
                    <tr>
                        <td class="px-4 py-2.5 text-xs">{{ $repair->repair_date->format('d/m/Y') }}</td>
                        <td class="px-4 py-2.5">{{ $repair->repair_type }}</td>
                        <td class="px-4 py-2.5">{{ $repair->component ?: '—' }}</td>
                        <td class="px-4 py-2.5">{{ $repair->cost ? 'Rp '.number_format($repair->cost, 0, ',', '.') : '—' }}</td>
                        <td class="px-4 py-2.5">{{ $repair->vendor ?: '—' }}</td>
                        <td class="px-4 py-2.5 text-xs">{{ $repair->description ?: '—' }}</td>
                    </tr>
                @endforeach
            </x-table>
        </x-card>
    </div>
</div>
@endsection
