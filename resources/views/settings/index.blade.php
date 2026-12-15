@extends('layouts.app')

@section('title', 'Pengaturan Sistem')

@section('content')
<div class="max-w-full mx-auto">
    <x-card>
        <x-slot name="title">Pengaturan Sistem</x-slot>
        <x-slot name="subtitle">Parameter global untuk jadwal, evaluasi, approval, dan tindak lanjut</x-slot>

        <form action="{{ route('settings.update') }}" method="POST">
            @csrf
            @method('PUT')

            <div class="space-y-4">
                @foreach($defaults as $key => [$label, $description])
                    @php
                        $value = old('settings.'.$key, $settings->get($key)?->setting_value);
                    @endphp

                    <div class="border border-gray-100 rounded-lg p-3">
                        @if($key === 'approval_mode')
                            <label class="block text-sm font-semibold text-sp-navy mb-1">{{ $label }}</label>
                            <x-searchable-select name="settings[{{ $key }}]" :options="collect(['SEMUA' => 'SEMUA — semua maintenance selesai butuh approval', 'KRITIS' => 'KRITIS — hanya kondisi kritis', 'TIDAK' => 'TIDAK — tanpa approval'])->map(fn($l,$o) => ['value' => $o, 'label' => $l])" :selected="$value ?? 'TIDAK'" placeholder="— Pilih —" />
                        @elseif($key === 'auto_follow_up')
                            <label class="block text-sm font-semibold text-sp-navy mb-1">{{ $label }}</label>
                            <x-searchable-select name="settings[{{ $key }}]" :options="[['value' => '1', 'label' => 'Aktif'], ['value' => '0', 'label' => 'Nonaktif']]" :selected="(string) $value" placeholder="— Pilih —" />
                        @else
                            <x-input
                                :name="'settings['.$key.']'"
                                :label="$label"
                                :value="$value"
                                :type="in_array($key, ['due_soon_days', 'significant_drop_percent', 'interval_warning_days', 'interval_critical_days']) ? 'number' : 'text'"
                            />
                        @endif

                        <p class="text-xs text-gray-400 -mt-2">{{ $description }}</p>
                    </div>
                @endforeach
            </div>

            <div class="flex justify-end gap-2 mt-4 pt-3 border-t border-gray-100">
                <button class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">
                    <i class="bi bi-check-lg"></i> Simpan Pengaturan
                </button>
            </div>
        </form>
    </x-card>
</div>
@endsection
