<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FieldGroup extends Model
{
    use HasFactory;

    protected $fillable = [
        'scope', 'device_type_id', 'category', 'code', 'name', 'icon',
        'is_repeatable', 'min_rows', 'max_rows', 'condition', 'sort_order', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_repeatable' => 'boolean',
            'is_active' => 'boolean',
            'condition' => 'array',
            'min_rows' => 'integer',
            'max_rows' => 'integer',
        ];
    }

    public function deviceType(): BelongsTo
    {
        return $this->belongsTo(DeviceType::class);
    }

    public function fields(): HasMany
    {
        return $this->hasMany(FieldDefinition::class, 'group_id')->orderBy('sort_order');
    }

    public function scopeForAsset($query)
    {
        return $query->where('scope', 'asset');
    }

    public function scopeForMaintenance($query)
    {
        return $query->where('scope', 'maintenance');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
