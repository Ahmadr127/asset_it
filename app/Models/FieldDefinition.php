<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FieldDefinition extends Model
{
    use HasFactory;

    protected $fillable = [
        'group_id', 'code', 'label', 'input_type', 'unit', 'options', 'min', 'max',
        'step', 'required', 'required_on_complete', 'help_text', 'is_evaluable',
        'evaluation_parameter', 'threshold_code', 'sort_order', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'options' => 'array',
            'required' => 'boolean',
            'required_on_complete' => 'boolean',
            'is_evaluable' => 'boolean',
            'is_active' => 'boolean',
            'min' => 'float',
            'max' => 'float',
            'step' => 'float',
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(FieldGroup::class, 'group_id');
    }

    public function values(): HasMany
    {
        return $this->hasMany(MaintenanceFieldValue::class);
    }

    public function assetValues(): HasMany
    {
        return $this->hasMany(AssetFieldValue::class);
    }

    /**
     * Nilai opsi select/radio dalam format [value => label].
     */
    public function optionList(): array
    {
        $options = $this->options ?? [];

        if (array_is_list($options)) {
            $list = [];
            foreach ($options as $option) {
                if (is_array($option)) {
                    $value = $option['value'] ?? ($option['label'] ?? null);
                    if ($value !== null) {
                        $list[(string) $value] = $option['label'] ?? (string) $value;
                    }
                } else {
                    $list[(string) $option] = (string) $option;
                }
            }
            return $list;
        }

        return array_map('strval', $options);
    }
}
