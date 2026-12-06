@extends('layouts.app')

@section('title', 'Buat Maintenance')

@section('content')
<div class="w-full space-y-4">
    @if(session('error'))
        <div class="rounded-md border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700">
            <i class="bi bi-exclamation-triangle"></i> {{ session('error') }}
        </div>
    @endif

    @if(! $asset)
        <x-card>
            <x-slot name="title">Pilih Aset</x-slot>
            <x-slot name="subtitle">Cari aset pada master <code>assets_rs</code> atau pilih profil PM yang sudah ada</x-slot>

            <form method="GET" action="{{ route('maintenance.create') }}" class="grid grid-cols-1 md:grid-cols-4 gap-2 items-end mb-4">
                <div class="md:col-span-3">
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Pencarian aset (API)</label>
                    <input type="text" name="q" value="{{ $query }}" placeholder="Kode aset, nama, serial, PIC..."
                           class="w-full text-sm px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-sp-primary/20 focus:border-sp-primary">
                </div>
                <button class="px-4 py-2 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">
                    <i class="bi bi-search"></i> Cari
                </button>
            </form>

            @if($candidates->isNotEmpty())
                <div class="border border-gray-200 rounded-md divide-y divide-gray-100 max-h-96 overflow-auto">
                    @foreach($candidates as $candidate)
                        <div class="flex items-center justify-between gap-3 px-3 py-2 hover:bg-gray-50">
                            <div class="min-w-0">
                                <div class="text-sm font-semibold text-sp-navy truncate">
                                    {{ $candidate['asset_code'] }} — {{ $candidate['name'] ?: 'Tanpa nama' }}
                                </div>
                                <div class="text-[11px] text-gray-500">
                                    {{ $candidate['pic_name'] ?: 'Tanpa PIC' }}{{ $candidate['unit_name'] ? ' · '.$candidate['unit_name'] : '' }}
                                </div>
                            </div>
                            @if($candidate['id'])
                                <a href="{{ route('maintenance.create', ['asset_id' => $candidate['id']]) }}"
                                   class="flex-shrink-0 px-3 py-1 text-xs font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">Pilih</a>
                            @else
                                <a href="{{ route('maintenance.create', ['external_id' => $candidate['external_id']]) }}"
                                   class="flex-shrink-0 px-3 py-1 text-xs font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">Pilih</a>
                            @endif
                        </div>
                    @endforeach
                </div>
            @elseif($query !== '')
                <p class="text-xs text-gray-500">Tidak ada aset yang cocok dengan pencarian "{{ $query }}".</p>
            @else
                <p class="text-xs text-gray-500">Ketik kata kunci untuk mencari aset pada API. Menampilkan 20 hasil pertama bila kosong.</p>
            @endif

            @if($assets->isNotEmpty())
                <div class="mt-5">
                    <h4 class="text-xs font-bold uppercase text-gray-400 mb-2">Profil PM lokal</h4>
                    <div class="flex flex-wrap gap-2">
                        @foreach($assets->take(20) as $profile)
                            <a href="{{ route('maintenance.create', ['asset_id' => $profile->id]) }}"
                               class="px-2.5 py-1 text-xs font-semibold text-gray-700 border border-gray-300 rounded-md bg-white hover:bg-gray-50">
                                {{ $profile->asset_code }}
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </x-card>
    @elseif($needsDeviceType)
        {{-- Langkah wajib: jenis perangkat belum diisi pada profil lokal. --}}
        <x-card>
            <x-slot name="title">Tentukan Jenis Perangkat</x-slot>
            <x-slot name="subtitle">
                {{ $asset->asset_code }} — {{ $asset->asset_name ?: $asset->hostname }}
            </x-slot>
            <x-slot name="actions">
                <a href="{{ route('maintenance.create') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">
                    <i class="bi bi-arrow-left"></i> Ganti aset
                </a>
            </x-slot>

            <div class="rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800 mb-4">
                <i class="bi bi-info-circle"></i>
                Master <span class="font-mono">assets_rs</span> tidak menyimpan jenis perangkat PM, jadi jenisnya
                <strong>tidak diisi otomatis</strong>. Pilih jenis perangkat agar form pemeriksaan, checklist, dan
                threshold yang tepat ditampilkan. Pilihan ini disimpan pada profil PM aset.
            </div>

            <div class="grid grid-cols-2 md:grid-cols-4 gap-3 text-sm bg-gray-50 border border-gray-200 rounded-lg p-3 mb-4">
                <div><div class="text-[11px] uppercase font-semibold text-gray-400">Kode Aset</div><div class="font-bold text-sp-navy">{{ $asset->asset_code }}</div></div>
                <div><div class="text-[11px] uppercase font-semibold text-gray-400">Nama Aset</div><div>{{ $asset->asset_name ?: '—' }}</div></div>
                <div><div class="text-[11px] uppercase font-semibold text-gray-400">Pengguna</div><div>{{ $asset->pic_name ?: '—' }}</div></div>
                <div><div class="text-[11px] uppercase font-semibold text-gray-400">Lokasi</div><div>{{ $asset->location_label ?: '—' }}</div></div>
            </div>

            <form method="GET" action="{{ route('maintenance.create') }}" class="flex flex-col md:flex-row gap-2 items-end">
                <input type="hidden" name="asset_id" value="{{ $asset->id }}">
                <div class="flex-1 w-full">
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Jenis Perangkat <span class="text-red-500">*</span></label>
                    <select name="device_type_id" required class="w-full text-sm px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-sp-primary/20 focus:border-sp-primary">
                        <option value="">— Pilih jenis perangkat —</option>
                        @foreach($deviceTypes as $type)
                            <option value="{{ $type->id }}">{{ $type->name }}</option>
                        @endforeach
                    </select>
                </div>
                <button class="px-4 py-2 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">
                    <i class="bi bi-arrow-right"></i> Lanjut ke Form
                </button>
            </form>

            <p class="text-[11px] text-gray-500 mt-3">
                Jenis perangkat juga dapat diubah kapan saja lewat
                <a href="{{ route('assets.edit', $asset) }}" class="text-sp-primary font-semibold hover:underline">form aset</a>.
            </p>
        </x-card>
    @else
        @include('maintenance._form')
    @endif
</div>
@endsection
