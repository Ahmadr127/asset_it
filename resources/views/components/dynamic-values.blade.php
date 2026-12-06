@props([
    'groups' => [],
    'values' => [],
])

@foreach($groups as $group)
    @php
        $rows = $values[$group->code] ?? [];
        if (! $group->is_repeatable && empty($rows)) { $rows = [0 => []]; }
        ksort($rows);
    @endphp
    @if(count($rows) > 0 && collect($rows)->filter(fn($row) => collect($row)->filter(fn($v) => $v !== null && $v !== '')->isNotEmpty())->isNotEmpty())
        <div class="mb-4">
            <h4 class="text-sm font-bold text-sp-navy mb-2 flex items-center gap-2">
                <i class="bi {{ $group->icon ?: 'bi-list-check' }}"></i> {{ $group->name }}
            </h4>
            @foreach($rows as $rowIndex => $row)
                @php
                    $visible = collect($row)->filter(fn($v) => $v !== null && $v !== '');
                @endphp
                @if($visible->isNotEmpty())
                    @if($group->is_repeatable)
                        <div class="text-xs font-semibold text-gray-500 mb-1 mt-2">Baris {{ $rowIndex + 1 }}</div>
                    @endif
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-x-4 gap-y-2 text-sm">
                        @foreach($group->fields as $field)
                            @php $value = $row[$field->code] ?? null; @endphp
                            @if($value !== null && $value !== '')
                                <div class="flex justify-between gap-3 border-b border-dashed border-gray-100 py-1">
                                    <span class="text-gray-500">{{ $field->label }}</span>
                                    <span class="font-semibold text-sp-navy text-right">
                                        @if($field->input_type === 'boolean')
                                            {{ $value ? 'Ya' : 'Tidak' }}
                                        @elseif(in_array($field->input_type, ['select', 'radio']))
                                            {{ $field->optionList()[$value] ?? $value }}
                                        @else
                                            {{ $value }}{{ $field->unit ? ' '.$field->unit : '' }}
                                        @endif
                                    </span>
                                </div>
                            @endif
                        @endforeach
                    </div>
                @endif
            @endforeach
        </div>
    @endif
@endforeach
