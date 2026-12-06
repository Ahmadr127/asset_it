@extends('layouts.app')

@section('title', 'Serah Terima '.$asset->asset_code)

@section('content')
<div class="max-w-5xl mx-auto space-y-4">
    <x-card>
        <x-slot name="title">Serah Terima Aset</x-slot>
        <x-slot name="subtitle">
            PIC aset berpindah ke pengguna yang dipilih. Riwayat resmi disimpan di
            <span class="font-mono">assets_rs</span>.
        </x-slot>
        <x-slot name="actions">
            <a href="{{ route('assets.show', $asset) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
        </x-slot>

        @if(session('error'))
            <div class="mb-3 rounded-md border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700">
                <i class="bi bi-exclamation-triangle"></i> {{ session('error') }}
            </div>
        @endif

        <div class="grid grid-cols-1 xl:grid-cols-3 gap-5">
            <div class="xl:col-span-2">
                <form action="{{ route('assets.handovers.store', $asset) }}" method="POST" enctype="multipart/form-data">
                    @csrf

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="md:col-span-2">
                            <x-searchable-select name="to_user_id" label="PIC Baru" required
                                :options="$options['users']->map(fn ($u) => [
                                    'value' => $u->id,
                                    'label' => $u->nama_lengkap
                                        .($u->nama_unit ? ' — '.$u->nama_unit : '')
                                        .($u->nip ? ' ('.$u->nip.')' : ''),
                                ])"
                                :selected="old('to_user_id')"
                                placeholder="— Pilih pengguna —" />
                            <p class="text-[11px] text-gray-500 -mt-1 mb-3">
                                Daftar pengguna berasal dari <code>db_user</code> dan sudah disinkronkan ke assets_rs.
                            </p>
                        </div>

                        <x-input name="handover_date" label="Tanggal Serah Terima" type="date"
                            :value="now()->toDateString()" :required="true" />

                        <div class="mb-3">
                            <label class="block text-sm font-semibold text-sp-navy mb-1">Lokasi</label>
                            <select name="location_id" class="w-full text-sm px-3 py-2 border border-gray-300 rounded-md">
                                <option value="">— Tetap / tidak diubah —</option>
                                @foreach($options['locations'] as $location)
                                    <option value="{{ $location['id'] }}" {{ (string) old('location_id') === (string) $location['id'] ? 'selected' : '' }}>{{ $location['name'] }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="block text-sm font-semibold text-sp-navy mb-1">Kondisi</label>
                            <select name="condition_id" class="w-full text-sm px-3 py-2 border border-gray-300 rounded-md">
                                <option value="">— Tetap / tidak diubah —</option>
                                @foreach($options['conditions'] as $condition)
                                    <option value="{{ $condition['id'] }}" {{ (string) old('condition_id') === (string) $condition['id'] ? 'selected' : '' }}>{{ $condition['name'] }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="block text-sm font-semibold text-sp-navy mb-1">Status Aset</label>
                            <select name="status_id" class="w-full text-sm px-3 py-2 border border-gray-300 rounded-md">
                                <option value="">— Tetap / tidak diubah —</option>
                                @foreach($options['statuses'] as $status)
                                    <option value="{{ $status['id'] }}" {{ (string) old('status_id') === (string) $status['id'] ? 'selected' : '' }}>{{ $status['name'] }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="md:col-span-2">
                            <label class="block text-sm font-semibold text-sp-navy mb-1">Catatan</label>
                            <textarea name="notes" rows="3" maxlength="2000"
                                class="w-full text-sm px-3 py-2 border border-gray-300 rounded-md"
                                placeholder="Keterangan tambahan, alasan perpindahan, atau kondisi aset...">{{ old('notes') }}</textarea>
                            @error('notes')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                        </div>

                        <div class="md:col-span-2 mb-3">
                            <label class="block text-sm font-semibold text-sp-navy mb-1">Lampiran</label>
                            <input type="file" name="attachment" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"
                                class="w-full text-sm">
                            <p class="text-[11px] text-gray-500 mt-1">Opsional. PDF/JPG/PNG, maksimal 5 MB.</p>
                            @error('attachment')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 mt-2 pt-3 border-t border-gray-100">
                        <a href="{{ route('assets.show', $asset) }}" class="px-4 py-2 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">Batal</a>
                        <button class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">
                            <i class="bi bi-check-lg"></i> Simpan Serah Terima
                        </button>
                    </div>
                </form>
            </div>

            <div>
                <x-card>
                    <x-slot name="title">Aset</x-slot>
                    <div class="space-y-3 text-sm">
                        <div>
                            <div class="inline-block px-2 py-0.5 rounded bg-gray-100 font-mono text-xs">{{ $asset->asset_code }}</div>
                            <div class="mt-1 font-semibold">{{ $asset->asset_name ?: '—' }}</div>
                            <div class="text-xs text-gray-500">
                                {{ collect([$asset->asset_type, $asset->location_label])->filter()->implode(' · ') ?: '—' }}
                            </div>
                        </div>
                        <dl class="space-y-2">
                            <div><dt class="text-[11px] uppercase font-semibold text-gray-400">PIC Saat Ini</dt><dd>{{ $asset->pic_name ?: '—' }}</dd></div>
                            <div><dt class="text-[11px] uppercase font-semibold text-gray-400">Unit PIC</dt><dd>{{ $asset->unit_name ?: '—' }}</dd></div>
                            <div><dt class="text-[11px] uppercase font-semibold text-gray-400">Status</dt><dd>{{ $asset->asset_status ?: '—' }}</dd></div>
                            <div><dt class="text-[11px] uppercase font-semibold text-gray-400">Kondisi</dt><dd>{{ $asset->condition_label ?: '—' }}</dd></div>
                        </dl>
                    </div>
                </x-card>
            </div>
        </div>
    </x-card>
</div>
@endsection
