<?php

namespace App\Services\Maintenance;

use App\Models\Asset;
use App\Models\FieldDefinition;
use App\Models\FieldGroup;
use App\Models\MaintenanceRecord;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DynamicFieldService
{
    /**
     * Ambil grup field aktif untuk jenis perangkat tertentu.
     * Grup bisa terikat langsung ke device_type_id, atau ke kategori perangkat.
     *
     * @return Collection<int, FieldGroup>
     */
    public function groupsFor(string $scope, ?Asset $asset): Collection
    {
        $type = $asset?->deviceType;

        return FieldGroup::query()
            ->with(['fields' => fn ($query) => $query->where('is_active', true)->orderBy('sort_order')])
            ->where('scope', $scope)
            ->where('is_active', true)
            ->where(function ($query) use ($type) {
                $query->whereNull('device_type_id');
                if ($type) {
                    $query->orWhere('device_type_id', $type->id);
                }
            })
            ->where(function ($query) use ($type) {
                $query->whereNull('category');
                if ($type) {
                    $query->orWhere('category', $type->category);
                }
            })
            ->orderBy('sort_order')
            ->get()
            ->filter(fn (FieldGroup $group) => $this->conditionPasses($group->condition, $asset))
            ->values();
    }

    public function conditionPasses(?array $condition, ?Asset $asset): bool
    {
        if (! $condition) {
            return true;
        }

        $field = $condition['asset_field'] ?? null;
        $expected = $condition['equals'] ?? true;

        if (! $field) {
            return true;
        }

        return data_get($asset, $field) == $expected;
    }

    /**
     * Simpan nilai field dinamis untuk aset.
     */
    public function saveAssetValues(Asset $asset, array $input): void
    {
        $groups = $this->groupsFor('asset', $asset);

        DB::transaction(function () use ($asset, $groups, $input) {
            foreach ($groups as $group) {
                $rows = $this->normalizeRows($input[$group->code] ?? [], $group);
                $keptSetIds = [];

                foreach ($rows as $rowIndex => $values) {
                    $prepared = $this->prepareValues($group, $values);
                    if (! $this->hasAnyValue($prepared) && ! $group->is_repeatable) {
                        // tetap buat set kosong agar label bisa dipakai, tapi hanya kalau ada label
                        if (empty($values['__label'])) {
                            continue;
                        }
                    }

                    $set = $asset->valueSets()->firstOrCreate(
                        ['group_id' => $group->id, 'row_index' => $rowIndex],
                        ['label' => $values['__label'] ?? null]
                    );
                    $set->update(['label' => $values['__label'] ?? $set->label]);
                    $keptSetIds[] = $set->id;

                    foreach ($prepared as $fieldCode => $typed) {
                        if ($typed === null) {
                            $set->values()->where('field_code', $fieldCode)->delete();
                            continue;
                        }

                        $definition = $group->fields->firstWhere('code', $fieldCode);
                        if (! $definition) {
                            continue;
                        }

                        $set->values()->updateOrCreate(
                            ['field_code' => $fieldCode],
                            $typed + ['field_definition_id' => $definition->id]
                        );
                    }
                }

                $asset->valueSets()
                    ->where('group_id', $group->id)
                    ->when($keptSetIds, fn ($q) => $q->whereNotIn('id', $keptSetIds))
                    ->delete();
            }
        });
    }

    /**
     * Simpan nilai field dinamis untuk record maintenance.
     */
    public function saveMaintenanceValues(MaintenanceRecord $record, array $input): void
    {
        $groups = $this->groupsFor('maintenance', $record->asset);

        DB::transaction(function () use ($record, $groups, $input) {
            foreach ($groups as $group) {
                $rows = $this->normalizeRows($input[$group->code] ?? [], $group);
                $keptSetIds = [];

                foreach ($rows as $rowIndex => $values) {
                    $prepared = $this->prepareValues($group, $values);
                    if (! $this->hasAnyValue($prepared)) {
                        continue;
                    }

                    $set = $record->valueSets()->firstOrCreate(
                        ['group_id' => $group->id, 'row_index' => $rowIndex],
                        ['label' => $values['__label'] ?? null]
                    );
                    $set->update(['label' => $values['__label'] ?? $set->label]);

                    // Referensi ke storage device aset bila disediakan.
                    if (($values['__storage_id'] ?? null) !== null) {
                        $set->update(['ref_type' => 'storage_device', 'ref_id' => $values['__storage_id']]);
                    }

                    $keptSetIds[] = $set->id;

                    foreach ($prepared as $fieldCode => $typed) {
                        if ($typed === null) {
                            $set->values()->where('field_code', $fieldCode)->delete();
                            continue;
                        }

                        $definition = $group->fields->firstWhere('code', $fieldCode);
                        if (! $definition) {
                            continue;
                        }

                        $set->values()->updateOrCreate(
                            ['field_code' => $fieldCode],
                            $typed + ['field_definition_id' => $definition->id]
                        );
                    }
                }

                $record->valueSets()
                    ->where('group_id', $group->id)
                    ->when($keptSetIds, fn ($q) => $q->whereNotIn('id', $keptSetIds))
                    ->delete();
            }
        });
    }

    /**
     * Nilai tersimpan untuk aset: [group_code => [row_index => [field_code => value]]].
     */
    public function loadAssetValues(Asset $asset): array
    {
        $asset->loadMissing(['valueSets.values']);

        return $this->mapSets($asset->valueSets);
    }

    public function loadMaintenanceValues(MaintenanceRecord $record): array
    {
        $record->loadMissing(['valueSets.values', 'valueSets.group']);

        return $this->mapSets($record->valueSets);
    }

    private function mapSets(Collection $sets): array
    {
        $result = [];

        foreach ($sets as $set) {
            $groupCode = $set->group?->code;
            if (! $groupCode) {
                continue;
            }

            $result[$groupCode][$set->row_index] = $set->values
                ->mapWithKeys(fn ($value) => [$value->field_code => $this->rawValue($value)])
                ->all();
        }

        return $result;
    }

    public function rawValue($value): mixed
    {
        if ($value->value_number !== null) {
            return (float) $value->value_number;
        }
        if ($value->value_boolean !== null) {
            return (bool) $value->value_boolean;
        }
        if ($value->value_date !== null) {
            return $value->value_date->format('Y-m-d');
        }
        if ($value->value_json !== null) {
            return $value->value_json;
        }

        return $value->value_text;
    }

    /**
     * Normalisasi input menjadi baris: [row_index => values].
     */
    private function normalizeRows(mixed $input, FieldGroup $group): array
    {
        if (! is_array($input)) {
            return [];
        }

        // Non-repeatable yang dikirim langsung sebagai [field_code => value].
        if (! $group->is_repeatable && ! $this->isNested($input)) {
            return [0 => $input];
        }

        $rows = [];
        foreach ($input as $index => $values) {
            if (is_array($values)) {
                $rows[(int) $index] = $values;
            }
        }

        return $rows;
    }

    private function isNested(array $input): bool
    {
        foreach ($input as $value) {
            if (is_array($value)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Ubah nilai mentah menjadi kolom typed.
     *
     * @return array<string, array|null>
     */
    private function prepareValues(FieldGroup $group, array $values): array
    {
        $prepared = [];

        foreach ($group->fields as $definition) {
            if (! array_key_exists($definition->code, $values)) {
                continue;
            }

            $prepared[$definition->code] = $this->typedValue($definition, $values[$definition->code]);
        }

        return $prepared;
    }

    private function typedValue(FieldDefinition $definition, mixed $value): ?array
    {
        if ($value === null || $value === '') {
            return null;
        }

        return match ($definition->input_type) {
            'number', 'percent', 'temperature', 'currency' => [
                'value_number' => is_numeric($value) ? (float) $value : null,
                'value_text' => null,
                'value_boolean' => null,
                'value_date' => null,
                'value_json' => null,
            ],
            'boolean' => [
                'value_number' => null,
                'value_text' => null,
                'value_boolean' => (bool) $value,
                'value_date' => null,
                'value_json' => null,
            ],
            'date' => [
                'value_number' => null,
                'value_text' => null,
                'value_boolean' => null,
                'value_date' => $value,
                'value_json' => null,
            ],
            'json' => [
                'value_number' => null,
                'value_text' => null,
                'value_boolean' => null,
                'value_date' => null,
                'value_json' => $value,
            ],
            default => [
                'value_number' => null,
                'value_text' => is_array($value) ? json_encode($value) : (string) $value,
                'value_boolean' => null,
                'value_date' => null,
                'value_json' => null,
            ],
        };
    }

    private function hasAnyValue(array $prepared): bool
    {
        foreach ($prepared as $typed) {
            if ($typed !== null && collect($typed)->filter(fn ($v) => $v !== null && $v !== '')->isNotEmpty()) {
                return true;
            }
        }

        return false;
    }
}
