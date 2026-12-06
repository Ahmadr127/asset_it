<?php

namespace App\Services\Maintenance;

use App\Models\AppSetting;
use App\Models\HardwareThreshold;
use App\Models\MaintenanceFieldValue;
use App\Models\MaintenanceRecord;
use Illuminate\Support\Collection;

class EvaluationService
{
    public const BAIK = 'BAIK';

    public const PERHATIAN = 'PERHATIAN';

    public const KRITIS = 'KRITIS';

    public const BELUM = 'BELUM_DIEVALUASI';

    private const RANK = [
        self::BELUM => 0,
        self::BAIK => 1,
        self::PERHATIAN => 2,
        self::KRITIS => 3,
    ];

    /**
     * Evaluasi seluruh field numerik yang dapat dievaluasi pada record.
     *
     * @return array{status: string, data: array}
     */
    public function evaluate(MaintenanceRecord $record): array
    {
        $record->loadMissing(['asset.deviceType', 'valueSets.values.definition', 'valueSets.group']);

        $asset = $record->asset;
        $thresholds = HardwareThreshold::where('is_active', true)->get();

        $items = [];
        $worst = self::BAIK;

        foreach ($record->valueSets as $set) {
            foreach ($set->values as $value) {
                $definition = $value->definition;
                if (! $definition || ! $definition->is_evaluable || $value->value_number === null) {
                    continue;
                }

                $code = $definition->threshold_code ?: $definition->evaluation_parameter;
                if (! $code) {
                    continue;
                }

                $threshold = $this->pickThreshold($thresholds, $code, $asset, $set);
                if (! $threshold) {
                    $level = self::BELUM;
                } else {
                    $level = $this->levelFor((float) $value->value_number, $threshold);
                }

                $value->update(['evaluated_level' => $level]);

                $items[] = [
                    'group' => $set->group?->code,
                    'row' => $set->row_index,
                    'field' => $definition->code,
                    'label' => $definition->label,
                    'value' => (float) $value->value_number,
                    'unit' => $definition->unit,
                    'level' => $level,
                    'threshold_id' => $threshold?->id,
                    'warning' => $threshold?->warning_value,
                    'critical' => $threshold?->critical_value,
                    'direction' => $threshold?->direction,
                ];

                if (self::RANK[$level] > self::RANK[$worst]) {
                    $worst = $level;
                }
            }
        }

        $declines = $this->detectDeclines($record, $items);

        $data = [
            'evaluated_at' => now()->toDateTimeString(),
            'items' => $items,
            'declines' => $declines,
            'worst' => $worst,
        ];

        $record->update([
            'evaluated_status' => $worst,
            'evaluation_data' => $data,
            'evaluated_at' => now(),
        ]);

        return ['status' => $worst, 'data' => $data];
    }

    private function pickThreshold(Collection $thresholds, string $code, $asset, $set): ?HardwareThreshold
    {
        $category = $asset?->deviceType?->category;
        $deviceTypeId = $asset?->device_type_id;
        $brand = strtolower((string) $asset?->brand);
        $model = strtolower((string) $asset?->model);
        $assetBrand = $brand;
        $interface = strtolower((string) data_get(
            $set->values->firstWhere('field_code', 'interface') ?? null,
            'value_text'
        ));
        // pm-it lama memisahkan ambang storage per media (SSD/HDD).
        $storageType = strtoupper((string) data_get(
            $set->values->firstWhere('field_code', 'storage_type') ?? null,
            'value_text'
        ));

        $candidates = $thresholds->filter(function (HardwareThreshold $threshold) use ($code, $deviceTypeId, $category, $storageType) {
            if ($threshold->threshold_code !== $code) {
                return false;
            }

            if ($threshold->device_type_id !== null && (int) $threshold->device_type_id !== (int) $deviceTypeId) {
                return false;
            }

            if ($threshold->category !== null && $threshold->category !== $category) {
                return false;
            }

            if ($threshold->storage_type !== null && strtoupper((string) $threshold->storage_type) !== $storageType) {
                return false;
            }

            return true;
        })->filter(function (HardwareThreshold $threshold) use ($assetBrand, $model, $interface) {
            if ($threshold->brand && strtolower($threshold->brand) !== $assetBrand) {
                return false;
            }
            if ($threshold->model_pattern && $model !== '' && ! str_contains($model, strtolower($threshold->model_pattern))) {
                return false;
            }
            if ($threshold->interface && $threshold->interface !== $interface) {
                return false;
            }

            return true;
        });

        return $candidates->sortByDesc(fn (HardwareThreshold $threshold) => $this->specificity($threshold))->first();
    }

    private function specificity(HardwareThreshold $threshold): int
    {
        return ($threshold->device_type_id ? 8 : 0)
            + ($threshold->storage_type ? 4 : 0)
            + ($threshold->model_pattern ? 4 : 0)
            + ($threshold->brand ? 2 : 0)
            + ($threshold->interface ? 1 : 0);
    }

    public function levelFor(float $value, HardwareThreshold $threshold): string
    {
        $warning = $threshold->warning_value;
        $critical = $threshold->critical_value;
        $direction = strtoupper($threshold->direction ?: 'ABOVE');

        if ($direction === 'BELOW') {
            if ($critical !== null && $value <= $critical) {
                return self::KRITIS;
            }
            if ($warning !== null && $value <= $warning) {
                return self::PERHATIAN;
            }

            return self::BAIK;
        }

        if ($critical !== null && $value >= $critical) {
            return self::KRITIS;
        }
        if ($warning !== null && $value >= $warning) {
            return self::PERHATIAN;
        }

        return self::BAIK;
    }

    /**
     * Deteksi penurunan signifikan dibanding record selesai sebelumnya.
     */
    private function detectDeclines(MaintenanceRecord $record, array $items): array
    {
        $threshold = (float) AppSetting::get('significant_drop_percent', 15);
        if ($threshold <= 0) {
            return [];
        }

        $previous = MaintenanceRecord::query()
            ->where('asset_id', $record->asset_id)
            ->where('id', '!=', $record->id)
            ->where('status', 'Selesai')
            ->whereNotNull('evaluated_at')
            ->latest('maintenance_date')
            ->first();

        if (! $previous) {
            return [];
        }

        $previousValues = MaintenanceFieldValue::query()
            ->whereHas('valueSet', fn ($q) => $q->where('maintenance_record_id', $previous->id))
            ->whereNotNull('value_number')
            ->get()
            ->groupBy('field_code');

        $declines = [];

        foreach ($items as $item) {
            $old = $previousValues->get($item['field'], collect())->max('value_number');
            if ($old === null) {
                continue;
            }

            $drop = (float) $old - $item['value'];
            if ($drop >= $threshold) {
                $declines[] = [
                    'field' => $item['field'],
                    'label' => $item['label'],
                    'previous' => (float) $old,
                    'current' => $item['value'],
                    'drop' => round($drop, 2),
                ];
            }
        }

        return $declines;
    }

    public static function worst(iterable $levels): string
    {
        $worst = self::BAIK;
        foreach ($levels as $level) {
            if ((self::RANK[$level] ?? 0) > self::RANK[$worst]) {
                $worst = $level;
            }
        }

        return $worst;
    }
}
