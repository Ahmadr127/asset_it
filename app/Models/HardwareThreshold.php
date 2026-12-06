<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HardwareThreshold extends Model
{
    use HasFactory;

    protected $fillable = [
        'threshold_code', 'device_type_id', 'category', 'interface', 'storage_type', 'brand',
        'model_pattern', 'warning_value', 'critical_value', 'direction',
        'reference', 'notes', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'warning_value' => 'float',
            'critical_value' => 'float',
            'is_active' => 'boolean',
        ];
    }

    public function deviceType(): BelongsTo
    {
        return $this->belongsTo(DeviceType::class);
    }
}
