<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MaintenanceValueSet extends Model
{
    use HasFactory;

    protected $fillable = [
        'maintenance_record_id', 'group_id', 'row_index', 'label', 'ref_type', 'ref_id',
    ];

    public function record(): BelongsTo
    {
        return $this->belongsTo(MaintenanceRecord::class, 'maintenance_record_id');
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(FieldGroup::class, 'group_id');
    }

    public function values(): HasMany
    {
        return $this->hasMany(MaintenanceFieldValue::class, 'value_set_id');
    }
}
