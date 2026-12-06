@extends('layouts.app')

@section('title', 'Pengaturan Sistem')

@section('content')
<div class="max-w-3xl mx-auto">
    <x-card>
        <x-slot name="title">Pengaturan Sistem</x-slot>
        <x-slot name="subtitle">Parameter global untuk jadwal, evaluasi, approval, dan tindak lanjut</x-slot>

        <form action="{{ route('settings.update') }}" method="POST">
            @csrf
            @method('PUT')

            <div class="space-y-4">
                @foreach($defaults as $key => [$label, $description])
                    @php
                        $value = old('settings.'.$key, $settings[$key]?->setting_value);
                    @endphp

                    <div class="border border-gray-100 rounded-lg p-3">
                        @if($key === 'approval_mode')
                            <label class="block text-sm font-semibold text-sp-navy mb-1">{{ $label }}</label>
                            <select name="settings[{{ $key }}]" class="w-full text-sm px-3 py-2 border border-gray-300 rounded-md">
                                @foreach(['SEMUA' => 'SEMUA — semua maintenance selesai butuh approval', 'KRITIS' => 'KRITIS — hanya kondisi kritis', 'TIDAK' => 'TIDAK — tanpa approval'] as $option => $optionLabel)
                                    <option value="{{ $option }}" {{ $value === $option ? 'selected' : '' }}>{{ $optionLabel }}</option>
                                @endforeach
                            </select>
                        @elseif($key === 'auto_follow_up')
                            <label class="block text-sm font-semibold text-sp-navy mb-1">{{ $label }}</label>
                            <select name="settings[{{ $key }}]" class="w-full text-sm px-3 py-2 border border-gray-300 rounded-md">
                                <option value="1" {{ (string) $value === '1' ? 'selected' : '' }}>Aktif</option>
                                <option value="0" {{ (string) $value === '0' ? 'selected' : '' }}>Nonaktif</option>
                            </select>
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
