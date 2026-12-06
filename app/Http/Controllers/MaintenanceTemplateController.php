<?php

namespace App\Http\Controllers;

use App\Models\DeviceType;
use App\Models\FieldDefinition;
use App\Models\FieldGroup;
use App\Models\HardwareThreshold;
use App\Models\MaintenanceChecklistDefinition;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MaintenanceTemplateController extends Controller
{
    public const INPUT_TYPES = [
        'number' => 'Angka',
        'percent' => 'Persentase',
        'temperature' => 'Suhu',
        'currency' => 'Rupiah',
        'text' => 'Teks',
        'textarea' => 'Teks Panjang',
        'select' => 'Pilihan',
        'radio' => 'Radio',
        'boolean' => 'Ya / Tidak',
        'date' => 'Tanggal',
        'time' => 'Waktu',
    ];

    public function index(Request $request)
    {
        $types = DeviceType::orderBy('sort_order')->get();
        $selectedType = $request->filled('device_type_id')
            ? DeviceType::find($request->integer('device_type_id'))
            : $types->first();

        $groups = FieldGroup::with(['fields', 'deviceType'])
            ->when($selectedType, fn ($q) => $q->where(function ($query) use ($selectedType) {
                $query->whereNull('device_type_id')->where('category', $selectedType->category)
                    ->orWhere('device_type_id', $selectedType->id);
            }))
            ->when(! $selectedType, fn ($q) => $q->whereNull('device_type_id'))
            ->orderBy('scope')->orderBy('sort_order')
            ->get();

        $checklists = MaintenanceChecklistDefinition::with('deviceType')
            ->when($selectedType, fn ($q) => $q->where(function ($query) use ($selectedType) {
                $query->whereNull('device_type_id')->where('category', $selectedType->category)
                    ->orWhere('device_type_id', $selectedType->id);
            }))
            ->orderBy('sort_order')->get();

        $thresholds = HardwareThreshold::with('deviceType')
            ->when($selectedType, fn ($q) => $q->where(function ($query) use ($selectedType) {
                $query->whereNull('device_type_id')->where('category', $selectedType->category)
                    ->orWhere('device_type_id', $selectedType->id);
            }))
            ->orderBy('threshold_code')->get();

        return view('maintenance-templates.index', [
            'types' => $types,
            'selectedType' => $selectedType,
            'groups' => $groups,
            'checklists' => $checklists,
            'thresholds' => $thresholds,
            'inputTypes' => self::INPUT_TYPES,
        ]);
    }

    public function storeGroup(Request $request)
    {
        $data = $request->validate([
            'scope' => ['required', 'in:asset,maintenance'],
            'device_type_id' => ['nullable', 'exists:device_types,id'],
            'category' => ['nullable', 'string', 'max:40'],
            'code' => ['required', 'string', 'max:60', 'alpha_dash'],
            'name' => ['required', 'string', 'max:120'],
            'icon' => ['nullable', 'string', 'max:60'],
            'is_repeatable' => ['nullable', 'boolean'],
            'min_rows' => ['nullable', 'integer', 'min:0', 'max:50'],
            'max_rows' => ['nullable', 'integer', 'min:1', 'max:50'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'condition_asset_field' => ['nullable', 'string', 'max:60'],
            'condition_equals' => ['nullable', 'string', 'max:60'],
        ]);

        $condition = null;
        if ($request->filled('condition_asset_field')) {
            $condition = [
                'asset_field' => $request->input('condition_asset_field'),
                'equals' => $this->coerce($request->input('condition_equals')),
            ];
        }

        FieldGroup::create([
            'scope' => $data['scope'],
            'device_type_id' => $data['device_type_id'] ?? null,
            'category' => $data['category'] ?? null,
            'code' => $data['code'],
            'name' => $data['name'],
            'icon' => $data['icon'] ?? null,
            'is_repeatable' => $request->boolean('is_repeatable'),
            'min_rows' => $request->integer('min_rows'),
            'max_rows' => max(1, $request->integer('max_rows', 1)),
            'condition' => $condition,
            'sort_order' => $request->integer('sort_order'),
            'is_active' => true,
        ]);

        return back()->with('success', 'Grup field berhasil ditambahkan.');
    }

    public function updateGroup(Request $request, FieldGroup $group)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'is_repeatable' => ['nullable', 'boolean'],
            'min_rows' => ['nullable', 'integer', 'min:0', 'max:50'],
            'max_rows' => ['nullable', 'integer', 'min:1', 'max:50'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $group->update([
            'name' => $data['name'],
            'is_repeatable' => $request->boolean('is_repeatable'),
            'min_rows' => $request->integer('min_rows'),
            'max_rows' => max(1, $request->integer('max_rows', 1)),
            'sort_order' => $request->integer('sort_order'),
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', 'Grup field berhasil diperbarui.');
    }

    public function destroyGroup(FieldGroup $group)
    {
        $group->delete();

        return back()->with('success', 'Grup field dan semua field di dalamnya berhasil dihapus.');
    }

    public function storeField(Request $request, FieldGroup $group)
    {
        $group->fields()->create($this->fieldData($request));

        return back()->with('success', 'Field berhasil ditambahkan.');
    }

    public function updateField(Request $request, FieldDefinition $field)
    {
        $field->update($this->fieldData($request, $field));

        return back()->with('success', 'Field berhasil diperbarui.');
    }

    public function destroyField(FieldDefinition $field)
    {
        $field->delete();

        return back()->with('success', 'Field berhasil dihapus.');
    }

    public function storeChecklist(Request $request)
    {
        MaintenanceChecklistDefinition::create($this->checklistData($request));

        return back()->with('success', 'Checklist berhasil ditambahkan.');
    }

    public function updateChecklist(Request $request, MaintenanceChecklistDefinition $checklist)
    {
        $checklist->update($this->checklistData($request));

        return back()->with('success', 'Checklist berhasil diperbarui.');
    }

    public function destroyChecklist(MaintenanceChecklistDefinition $checklist)
    {
        $checklist->delete();

        return back()->with('success', 'Checklist berhasil dihapus.');
    }

    public function storeThreshold(Request $request)
    {
        HardwareThreshold::create($this->thresholdData($request));

        return back()->with('success', 'Threshold berhasil ditambahkan.');
    }

    public function updateThreshold(Request $request, HardwareThreshold $threshold)
    {
        $threshold->update($this->thresholdData($request));

        return back()->with('success', 'Threshold berhasil diperbarui.');
    }

    public function destroyThreshold(HardwareThreshold $threshold)
    {
        $threshold->delete();

        return back()->with('success', 'Threshold berhasil dihapus.');
    }

    private function fieldData(Request $request, ?FieldDefinition $field = null): array
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:60', 'alpha_dash',
                Rule::unique('field_definitions', 'code')->where('group_id', $request->route('group')?->id ?? $field?->group_id)->ignore($field?->id)],
            'label' => ['required', 'string', 'max:150'],
            'input_type' => ['required', 'in:'.implode(',', array_keys(self::INPUT_TYPES))],
            'unit' => ['nullable', 'string', 'max:20'],
            'options_text' => ['nullable', 'string'],
            'min' => ['nullable', 'numeric'],
            'max' => ['nullable', 'numeric'],
            'step' => ['nullable', 'numeric'],
            'required' => ['nullable', 'boolean'],
            'required_on_complete' => ['nullable', 'boolean'],
            'help_text' => ['nullable', 'string'],
            'is_evaluable' => ['nullable', 'boolean'],
            'threshold_code' => ['nullable', 'string', 'max:60'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        return [
            'code' => $data['code'],
            'label' => $data['label'],
            'input_type' => $data['input_type'],
            'unit' => $data['unit'] ?? null,
            'options' => $this->parseOptions($request->input('options_text')),
            'min' => $request->input('min'),
            'max' => $request->input('max'),
            'step' => $request->input('step'),
            'required' => $request->boolean('required'),
            'required_on_complete' => $request->boolean('required_on_complete'),
            'help_text' => $data['help_text'] ?? null,
            'is_evaluable' => $request->boolean('is_evaluable'),
            'evaluation_parameter' => $data['threshold_code'] ?? null,
            'threshold_code' => $data['threshold_code'] ?? null,
            'sort_order' => $request->integer('sort_order'),
            'is_active' => true,
        ];
    }

    private function checklistData(Request $request): array
    {
        $data = $request->validate([
            'device_type_id' => ['nullable', 'exists:device_types,id'],
            'category' => ['nullable', 'string', 'max:40'],
            'code' => ['required', 'string', 'max:60', 'alpha_dash'],
            'name' => ['required', 'string', 'max:150'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        return $data + ['is_active' => true];
    }

    private function thresholdData(Request $request): array
    {
        $data = $request->validate([
            'threshold_code' => ['required', 'string', 'max:60'],
            'device_type_id' => ['nullable', 'exists:device_types,id'],
            'category' => ['nullable', 'string', 'max:40'],
            'brand' => ['nullable', 'string', 'max:80'],
            'model_pattern' => ['nullable', 'string', 'max:120'],
            'warning_value' => ['nullable', 'numeric'],
            'critical_value' => ['nullable', 'numeric'],
            'direction' => ['required', 'in:ABOVE,BELOW'],
            'reference' => ['nullable', 'string', 'max:150'],
        ]);

        return $data + ['is_active' => true];
    }

    private function parseOptions(?string $text): ?array
    {
        if (! $text) {
            return null;
        }

        $options = [];
        foreach (preg_split('/\r\n|\r|\n/', $text) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $parts = array_map('trim', explode('|', $line, 2));
            $options[$parts[0]] = $parts[1] ?? $parts[0];
        }

        return $options ?: null;
    }

    private function coerce(mixed $value): mixed
    {
        return match (true) {
            $value === 'true', $value === '1', $value === 1 => true,
            $value === 'false', $value === '0', $value === 0 => false,
            default => $value,
        };
    }
}
