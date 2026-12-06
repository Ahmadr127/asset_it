<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MaintenanceChecklistDefinition extends Model
{
    use HasFactory;

    protected $fillable = [
        'device_type_id', 'category', 'code', 'name', 'sort_order', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function deviceType(): BelongsTo
    {
        return $this->belongsTo(DeviceType::class);
    }

    public function results(): HasMany
    {
        return $this->hasMany(MaintenanceChecklistResult::class, 'checklist_definition_id');
    }
}
