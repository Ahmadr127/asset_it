@props([
    'groups' => [],
    'values' => [],
])

@foreach($groups as $group)
    @php
        $groupValues = $values[$group->code] ?? [];
    @endphp

    <div class="border border-gray-200 rounded-lg mb-4 overflow-hidden">
        <div class="flex items-center justify-between px-4 py-2.5 bg-gray-50 border-b border-gray-100">
            <div class="flex items-center gap-2 font-semibold text-sp-navy text-sm">
                <i class="bi {{ $group->icon ?: 'bi-list-check' }}"></i>
                {{ $group->name }}
                @if($group->is_repeatable)
                    <span class="text-[10px] uppercase tracking-wide bg-sp-primary/10 text-sp-primary px-2 py-0.5 rounded-full">Dapat diulang</span>
                @endif
            </div>
        </div>

        @if($group->is_repeatable)
            @php
                $initialRows = collect($groupValues)
                    ->sortKeys()
                    ->map(fn ($row, $index) => array_merge(['__key' => 'row-'.$index], $row))
                    ->values();
                $defaults = $group->fields->mapWithKeys(fn ($field) => [$field->code => ''])->all();
                $defaults['__key'] = 'new';
            @endphp

            <div class="p-4" x-data="{
                rows: @js($initialRows),
                min: {{ (int) $group->min_rows }},
                max: {{ (int) $group->max_rows }},
                defaults: @js($defaults),
                addRow() {
                    if (this.rows.length < this.max) {
                        const row = Object.assign({}, this.defaults);
                        row.__key = 'new-' + Date.now() + '-' + Math.random();
                        this.rows.push(row);
                    }
                },
                removeRow(index) {
                    if (this.rows.length > this.min) this.rows.splice(index, 1);
                }
            }">
                <template x-for="(row, index) in rows" :key="row.__key">
                    <div class="rounded-md border border-gray-200 p-3 mb-3 bg-white">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-semibold text-gray-500" x-text="'Baris ' + (index + 1)"></span>
                            <button type="button" class="text-red-500 text-xs font-semibold hover:underline" x-show="rows.length > min" @click="removeRow(index)">
                                <i class="bi bi-trash"></i> Hapus
                            </button>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3">
                            @foreach($group->fields as $field)
                                @php $nameExpr = "'values[{$group->code}][' + index + '][{$field->code}]'"; @endphp
                                <div>
                                    <label class="block text-xs font-semibold text-gray-600 mb-1">{{ $field->label }} @if($field->unit)<span class="text-gray-400">({{ $field->unit }})</span>@endif</label>

                                    @if($field->input_type === 'boolean')
                                        <input type="hidden" :name="{{ $nameExpr }}" value="0">
                                        <label class="flex items-center gap-2 text-sm">
                                            <input type="checkbox" :name="{{ $nameExpr }}" value="1" x-model="row['{{ $field->code }}']" class="rounded text-sp-primary">
                                            Ya
                                        </label>
                                    @elseif($field->input_type === 'radio')
                                        @php
                                            $radioColors = $field->code === 'smart_status'
                                                ? ['Baik' => 'green', 'Peringatan' => 'amber', 'Kritis' => 'red']
                                                : [];
                                            $radioColorMap = [
                                                'green' => ['hover' => 'hover:border-green-400 hover:text-green-700', 'checked' => 'peer-checked:border-green-600 peer-checked:bg-green-600 peer-checked:text-white', 'ring' => 'peer-focus-visible:ring-green-500/40'],
                                                'red' => ['hover' => 'hover:border-red-400 hover:text-red-700', 'checked' => 'peer-checked:border-red-600 peer-checked:bg-red-600 peer-checked:text-white', 'ring' => 'peer-focus-visible:ring-red-500/40'],
                                                'amber' => ['hover' => 'hover:border-amber-400 hover:text-amber-700', 'checked' => 'peer-checked:border-amber-500 peer-checked:bg-amber-500 peer-checked:text-white', 'ring' => 'peer-focus-visible:ring-amber-500/40'],
                                                'blue' => ['hover' => 'hover:border-blue-400 hover:text-blue-700', 'checked' => 'peer-checked:border-blue-600 peer-checked:bg-blue-600 peer-checked:text-white', 'ring' => 'peer-focus-visible:ring-blue-500/40'],
                                                'gray' => ['hover' => 'hover:border-gray-400 hover:text-gray-700', 'checked' => 'peer-checked:border-gray-600 peer-checked:bg-gray-600 peer-checked:text-white', 'ring' => 'peer-focus-visible:ring-gray-500/40'],
                                                'primary' => ['hover' => 'hover:border-sp-primary/50 hover:text-sp-primary', 'checked' => 'peer-checked:border-sp-primary peer-checked:bg-sp-primary peer-checked:text-white', 'ring' => 'peer-focus-visible:ring-sp-primary/40'],
                                            ];
                                        @endphp
                                        <div class="flex flex-nowrap items-center gap-2 pt-1">
                                            @foreach($field->optionList() as $optionValue => $optionLabel)
                                                @php $rc = $radioColorMap[$radioColors[$optionValue] ?? $radioColors[$optionLabel] ?? 'primary'] ?? $radioColorMap['primary']; @endphp
                                                <label class="relative inline-flex cursor-pointer">
                                                    <input type="radio"
                                                           :name="{{ $nameExpr }}"
                                                           value="{{ $optionValue }}"
                                                           x-model="row['{{ $field->code }}']"
                                                           class="peer absolute inset-0 h-full w-full cursor-pointer opacity-0">
                                                    <span class="inline-flex items-center whitespace-nowrap rounded-full border border-gray-300 bg-white px-3 py-1.5 text-sm font-medium text-gray-500 transition-all duration-200 {{ $rc['hover'] }} {{ $rc['checked'] }} peer-focus-visible:ring-2 {{ $rc['ring'] }} peer-focus-visible:ring-offset-1 select-none">{{ $optionLabel }}</span>
                                                </label>
                                            @endforeach
                                        </div>
                                    @elseif($field->input_type === 'select')
                                        <select :name="{{ $nameExpr }}" x-model="row['{{ $field->code }}']" class="w-full text-sm px-2 py-1.5 border border-gray-300 rounded-md">
                                            <option value="">- Pilih -</option>
                                            @foreach($field->optionList() as $optionValue => $optionLabel)
                                                <option value="{{ $optionValue }}">{{ $optionLabel }}</option>
                                            @endforeach
                                        </select>
                                    @elseif($field->input_type === 'textarea')
                                        <textarea :name="{{ $nameExpr }}" x-model="row['{{ $field->code }}']" rows="2" class="w-full text-sm px-2 py-1.5 border border-gray-300 rounded-md"></textarea>
                                    @else
                                        <input type="{{ in_array($field->input_type, ['date']) ? 'date' : (in_array($field->input_type, ['time']) ? 'time' : (in_array($field->input_type, ['number', 'percent', 'temperature', 'currency']) ? 'number' : 'text')) }}"
                                               @if(in_array($field->input_type, ['number', 'percent', 'temperature', 'currency'])) step="{{ $field->step ?: 'any' }}" @endif
                                               :name="{{ $nameExpr }}" x-model="row['{{ $field->code }}']"
                                               class="w-full text-sm px-2 py-1.5 border border-gray-300 rounded-md">
                                    @endif
                                    @if($field->help_text)<p class="text-[11px] text-gray-400 mt-0.5">{{ $field->help_text }}</p>@endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                </template>

                <button type="button" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-sp-primary border border-sp-primary/40 rounded-md hover:bg-sp-primary/5" @click="addRow()" x-show="rows.length < max">
                    <i class="bi bi-plus-lg"></i> Tambah Baris
                </button>
            </div>
        @else
            @php $row = $groupValues[0] ?? $groupValues ?? []; @endphp
            <div class="p-4 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3">
                @foreach($group->fields as $field)
                    @php $value = $row[$field->code] ?? null; @endphp
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">
                            {{ $field->label }}
                            @if($field->unit)<span class="text-gray-400">({{ $field->unit }})</span>@endif
                        </label>

                        @if($field->input_type === 'boolean')
                            <input type="hidden" name="values[{{ $group->code }}][0][{{ $field->code }}]" value="0">
                            <label class="flex items-center gap-2 text-sm">
                                <input type="checkbox" name="values[{{ $group->code }}][0][{{ $field->code }}]" value="1" {{ $value ? 'checked' : '' }} class="rounded text-sp-primary">
                                Ya
                            </label>
                        @elseif($field->input_type === 'radio')
                            <x-radio-pills
                                :name="'values['.$group->code.'][0]['.$field->code.']'"
                                :options="$field->optionList()"
                                :selected="$value"
                                :colors="$field->code === 'smart_status' ? ['Baik' => 'green', 'Peringatan' => 'amber', 'Kritis' => 'red'] : []"
                            />
                        @elseif($field->input_type === 'select')
                            <select name="values[{{ $group->code }}][0][{{ $field->code }}]" class="w-full text-sm px-2 py-1.5 border border-gray-300 rounded-md">
                                <option value="">- Pilih -</option>
                                @foreach($field->optionList() as $optionValue => $optionLabel)
                                    <option value="{{ $optionValue }}" {{ (string) $value === (string) $optionValue ? 'selected' : '' }}>{{ $optionLabel }}</option>
                                @endforeach
                            </select>
                        @elseif($field->input_type === 'textarea')
                            <textarea name="values[{{ $group->code }}][0][{{ $field->code }}]" rows="2" class="w-full text-sm px-2 py-1.5 border border-gray-300 rounded-md">{{ $value }}</textarea>
                        @else
                            <input type="{{ $field->input_type === 'date' ? 'date' : ($field->input_type === 'time' ? 'time' : (in_array($field->input_type, ['number', 'percent', 'temperature', 'currency']) ? 'number' : 'text')) }}"
                                   @if(in_array($field->input_type, ['number', 'percent', 'temperature', 'currency'])) step="{{ $field->step ?: 'any' }}" @endif
                                   name="values[{{ $group->code }}][0][{{ $field->code }}]" value="{{ $value }}"
                                   class="w-full text-sm px-2 py-1.5 border border-gray-300 rounded-md">
                        @endif
                        @if($field->help_text)<p class="text-[11px] text-gray-400 mt-0.5">{{ $field->help_text }}</p>@endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>
@endforeach

@if($groups->isEmpty())
    <div class="text-sm text-gray-500 border border-dashed border-gray-300 rounded-lg p-4">
        Belum ada template field untuk jenis perangkat ini. Tambahkan melalui menu <strong>Template Maintenance</strong>.
    </div>
@endif
