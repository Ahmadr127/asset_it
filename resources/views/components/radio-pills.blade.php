@props([
    'name',
    'options' => [],
    'selected' => null,
    'colors' => [],
])

@php
    $colorMap = [
        'green' => [
            'hover' => 'hover:border-green-400 hover:text-green-700',
            'checked' => 'peer-checked:border-green-600 peer-checked:bg-green-600 peer-checked:text-white',
            'ring' => 'peer-focus-visible:ring-green-500/40',
        ],
        'red' => [
            'hover' => 'hover:border-red-400 hover:text-red-700',
            'checked' => 'peer-checked:border-red-600 peer-checked:bg-red-600 peer-checked:text-white',
            'ring' => 'peer-focus-visible:ring-red-500/40',
        ],
        'amber' => [
            'hover' => 'hover:border-amber-400 hover:text-amber-700',
            'checked' => 'peer-checked:border-amber-500 peer-checked:bg-amber-500 peer-checked:text-white',
            'ring' => 'peer-focus-visible:ring-amber-500/40',
        ],
        'blue' => [
            'hover' => 'hover:border-blue-400 hover:text-blue-700',
            'checked' => 'peer-checked:border-blue-600 peer-checked:bg-blue-600 peer-checked:text-white',
            'ring' => 'peer-focus-visible:ring-blue-500/40',
        ],
        'gray' => [
            'hover' => 'hover:border-gray-400 hover:text-gray-700',
            'checked' => 'peer-checked:border-gray-600 peer-checked:bg-gray-600 peer-checked:text-white',
            'ring' => 'peer-focus-visible:ring-gray-500/40',
        ],
        'primary' => [
            'hover' => 'hover:border-sp-primary/50 hover:text-sp-primary',
            'checked' => 'peer-checked:border-sp-primary peer-checked:bg-sp-primary peer-checked:text-white',
            'ring' => 'peer-focus-visible:ring-sp-primary/40',
        ],
    ];
    $fallback = $colorMap['primary'];
@endphp

<div class="flex flex-nowrap items-center gap-2">
    @foreach($options as $value => $label)
        @php
            $optionValue = is_int($value) ? $label : $value;
            $optionLabel = $label;
            $isChecked = (string) $selected === (string) $optionValue;
            $colorKey = $colors[$optionValue] ?? $colors[$optionLabel] ?? 'primary';
            $c = $colorMap[$colorKey] ?? $fallback;
        @endphp
        <label class="relative inline-flex cursor-pointer">
            <input type="radio"
                   name="{{ $name }}"
                   value="{{ $optionValue }}"
                   {{ $isChecked ? 'checked' : '' }}
                   class="peer absolute inset-0 h-full w-full cursor-pointer opacity-0">
            <span class="inline-flex items-center whitespace-nowrap rounded-full border border-gray-300 bg-white px-3 py-1.5 text-sm font-medium text-gray-500 transition-all duration-200 {{ $c['hover'] }} {{ $c['checked'] }} peer-focus-visible:ring-2 {{ $c['ring'] }} peer-focus-visible:ring-offset-1 select-none">{{ $optionLabel }}</span>
        </label>
    @endforeach
</div>
