@extends('layouts.app')

@section('title', 'Tindak Lanjut')

@section('content')
<div class="space-y-4" x-data="{ addOpen: {{ $errors->any() ? 'true' : 'false' }} }">
    <x-card padding="false">
        <x-slot name="title">Tindak Lanjut</x-slot>
        <x-slot name="subtitle">Pekerjaan lanjutan dari hasil maintenance atau temuan manual</x-slot>
        <x-slot name="actions">
            @if(auth()->user()->hasPermission('followup.manage'))
                <button type="button"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark"
                        @click="addOpen = true">
                    <i class="bi bi-plus-lg"></i> Tambah Tindak Lanjut
                </button>
            @endif
        </x-slot>

        <form method="GET" class="px-4 py-3 border-b border-gray-100 flex flex-wrap gap-2 items-end">
            <div class="flex-1 min-w-[200px]">
                <label class="block text-xs font-semibold text-gray-600 mb-1">Pencarian</label>
                <input type="text" name="search" value="{{ $search }}" class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md" placeholder="Judul atau PIC...">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Status</label>
                <select name="status" class="px-3 py-1.5 text-sm border border-gray-300 rounded-md">
                    <option value="open" {{ $status === 'open' ? 'selected' : '' }}>Terbuka (semua)</option>
                    @foreach($statuses as $option)
                        <option value="{{ $option }}" {{ $status === $option ? 'selected' : '' }}>{{ $option }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Prioritas</label>
                <select name="priority" class="px-3 py-1.5 text-sm border border-gray-300 rounded-md">
                    <option value="">Semua</option>
                    @foreach($priorities as $priority)
                        <option value="{{ $priority }}" {{ request('priority') === $priority ? 'selected' : '' }}>{{ $priority }}</option>
                    @endforeach
                </select>
            </div>
            <button class="px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark"><i class="bi bi-search"></i></button>
            <a href="{{ route('follow-ups.index') }}" class="px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">Reset</a>
        </form>

        <x-table :columns="['Judul', 'Aset', 'Prioritas', 'Status', 'PIC', 'Aksi']" :pagination="$followUps" class="border-0 rounded-none shadow-none">
            @foreach($followUps as $followUp)
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-2.5">
                        <a href="{{ route('follow-ups.show', $followUp) }}" class="font-semibold text-sp-navy hover:underline">{{ $followUp->title }}</a>
                        @if($followUp->is_auto_generated)<span class="text-[10px] uppercase text-gray-400">otomatis</span>@endif
                        @if($followUp->record)
                            <div class="text-[11px] text-gray-400">{{ $followUp->record->maintenance_no }}</div>
                        @endif
                    </td>
                    <td class="px-4 py-2.5 text-xs">{{ $followUp->asset?->asset_code ?: '—' }}</td>
                    <td class="px-4 py-2.5">
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $followUp->priority === 'Kritis' ? 'bg-red-100 text-red-700' : ($followUp->priority === 'Tinggi' ? 'bg-orange-100 text-orange-700' : 'bg-gray-100 text-gray-600') }}">{{ $followUp->priority }}</span>
                    </td>
                    <td class="px-4 py-2.5 text-xs">{{ $followUp->status }}</td>
                    <td class="px-4 py-2.5 text-xs">{{ $followUp->pic_name ?: '—' }}</td>
                    <td class="px-4 py-2.5">
                        <details class="relative inline-block">
                            <summary class="cursor-pointer text-sp-primary text-xs font-semibold">Ubah</summary>
                            <div class="absolute right-0 z-30 mt-2 w-80 bg-white border border-gray-200 rounded-lg p-3 shadow-xl">
                                <form action="{{ route('follow-ups.update', $followUp) }}" method="POST" class="space-y-2">
                                    @csrf @method('PUT')
                                    <input name="title" value="{{ $followUp->title }}" class="w-full text-sm px-2 py-1.5 border border-gray-300 rounded-md" required>
                                    <textarea name="description" rows="2" class="w-full text-sm px-2 py-1.5 border border-gray-300 rounded-md" placeholder="Deskripsi">{{ $followUp->description }}</textarea>
                                    <div class="grid grid-cols-2 gap-2">
                                        <select name="priority" class="text-sm px-2 py-1.5 border border-gray-300 rounded-md">
                                            @foreach($priorities as $priority)<option value="{{ $priority }}" {{ $followUp->priority === $priority ? 'selected' : '' }}>{{ $priority }}</option>@endforeach
                                        </select>
                                        <select name="status" class="text-sm px-2 py-1.5 border border-gray-300 rounded-md">
                                            @foreach($statuses as $option)<option value="{{ $option }}" {{ $followUp->status === $option ? 'selected' : '' }}>{{ $option }}</option>@endforeach
                                        </select>
                                        <select name="pic_user_id" class="text-sm px-2 py-1.5 border border-gray-300 rounded-md">
                                            <option value="">— PIC —</option>
                                            @foreach($pics as $pic)
                                                <option value="{{ $pic['value'] }}" {{ (string) $followUp->pic_user_id === (string) $pic['value'] ? 'selected' : '' }}>{{ $pic['label'] }}</option>
                                            @endforeach
                                        </select>
                                        <input name="pic_name" value="{{ $followUp->pic_name }}" class="text-sm px-2 py-1.5 border border-gray-300 rounded-md" placeholder="Nama PIC">
                                    </div>
                                    <textarea name="resolution" rows="2" class="w-full text-sm px-2 py-1.5 border border-gray-300 rounded-md" placeholder="Resolusi">{{ $followUp->resolution }}</textarea>
                                    <input type="hidden" name="asset_id" value="{{ $followUp->asset_id }}">
                                    <button class="w-full px-3 py-1.5 text-xs font-semibold text-white bg-sp-primary rounded-md">Simpan</button>
                                </form>
                                <form action="{{ route('follow-ups.destroy', $followUp) }}" method="POST" class="mt-2" onsubmit="return confirm('Hapus tindak lanjut ini?')">
                                    @csrf @method('DELETE')
                                    <button class="w-full px-3 py-1.5 text-xs font-semibold text-red-600 border border-red-200 rounded-md">Hapus</button>
                                </form>
                            </div>
                        </details>
                    </td>
                </tr>
            @endforeach
        </x-table>
    </x-card>

    @if(auth()->user()->hasPermission('followup.manage'))
        <div x-show="addOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4"
             @keydown.escape.window="addOpen = false">
            <div x-show="addOpen" x-transition.opacity class="absolute inset-0 bg-gray-900/60 backdrop-blur-sm" @click="addOpen = false"></div>

            <div x-show="addOpen"
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 scale-95"
                 x-transition:enter-end="opacity-100 scale-100"
                 x-transition:leave="transition ease-in duration-150"
                 x-transition:leave-start="opacity-100 scale-100"
                 x-transition:leave-end="opacity-0 scale-95"
                 class="relative w-full max-w-2xl overflow-hidden rounded-2xl bg-white shadow-2xl"
                 role="dialog" aria-modal="true" aria-labelledby="add-follow-up-title">
                <form action="{{ route('follow-ups.store') }}" method="POST">
                    @csrf
                    <div class="flex items-start gap-3 border-b border-gray-100 p-5">
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-sp-primary/10 text-sp-primary">
                            <i class="bi bi-tools text-xl"></i>
                        </div>
                        <div class="min-w-0">
                            <h3 id="add-follow-up-title" class="text-base font-bold text-sp-navy">Tambah Tindak Lanjut</h3>
                            <p class="mt-1 text-sm text-gray-500">Catat pekerjaan lanjutan dari temuan maintenance atau temuan manual.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-3 p-5 md:grid-cols-2">
                        <div class="md:col-span-2">
                            <label class="mb-1 block text-xs font-semibold text-gray-600">Judul <span class="text-red-500">*</span></label>
                            <input name="title" value="{{ old('title') }}" required maxlength="200"
                                   class="w-full rounded-md border border-gray-300 px-3 py-1.5 text-sm"
                                   placeholder="Contoh: Ganti thermal paste CPU">
                            @error('title')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-semibold text-gray-600">Aset</label>
                            <x-searchable-select name="asset_id" :options="collect($assets)->map(fn ($a) => ['value' => $a->id, 'label' => $a->asset_code.($a->asset_name ? ' — '.$a->asset_name : '')])" :selected="old('asset_id', request('asset_id'))" placeholder="— Tanpa aset —" />
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-semibold text-gray-600">Prioritas <span class="text-red-500">*</span></label>
                            <select name="priority" class="w-full rounded-md border border-gray-300 px-3 py-1.5 text-sm" required>
                                @foreach($priorities as $priority)
                                    <option value="{{ $priority }}" {{ old('priority', 'Sedang') === $priority ? 'selected' : '' }}>{{ $priority }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-semibold text-gray-600">PIC</label>
                            <x-searchable-select name="pic_user_id"
                                :options="$pics"
                                :selected="old('pic_user_id')"
                                placeholder="— Pilih PIC —" />
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-semibold text-gray-600">Nama PIC (manual)</label>
                            <input name="pic_name" value="{{ old('pic_name') }}" maxlength="150"
                                   class="w-full rounded-md border border-gray-300 px-3 py-1.5 text-sm"
                                   placeholder="Bila PIC bukan pegawai terdaftar">
                        </div>

                        <div class="md:col-span-2">
                            <label class="mb-1 block text-xs font-semibold text-gray-600">Deskripsi</label>
                            <textarea name="description" rows="3" class="w-full rounded-md border border-gray-300 px-3 py-1.5 text-sm"
                                      placeholder="Uraian temuan / pekerjaan yang harus dilakukan...">{{ old('description') }}</textarea>
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 border-t border-gray-100 bg-gray-50 px-5 py-3">
                        <button type="button"
                                class="rounded-md border border-gray-300 bg-white px-3 py-1.5 text-xs font-semibold text-gray-600 hover:bg-gray-100"
                                @click="addOpen = false">Batal</button>
                        <button type="submit"
                                class="rounded-md bg-sp-primary px-3 py-1.5 text-xs font-semibold text-white shadow-sm hover:bg-sp-primary-dark">Simpan</button>
                    </div>
                </form>
            </div>
        </div>

    @endif
</div>
@endsection
