<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DeviceType extends Model
{
    use HasFactory;

    protected $fillable = [
        'code', 'name', 'category', 'icon', 'has_battery',
        'maintenance_interval_days', 'interval_type', 'is_active', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'has_battery' => 'boolean',
            'is_active' => 'boolean',
            'maintenance_interval_days' => 'integer',
        ];
    }

    public function assets(): HasMany
    {
        return $this->hasMany(Asset::class);
    }

    public function fieldGroups(): HasMany
    {
        return $this->hasMany(FieldGroup::class);
    }

    public function checklistDefinitions(): HasMany
    {
        return $this->hasMany(MaintenanceChecklistDefinition::class);
    }

    public function thresholds(): HasMany
    {
        return $this->hasMany(HardwareThreshold::class);
    }
}
