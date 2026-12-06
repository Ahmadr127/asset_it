<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaintenanceChecklistResult extends Model
{
    use HasFactory;

    protected $fillable = [
        'maintenance_record_id', 'checklist_definition_id', 'checklist_code',
        'checklist_name', 'status', 'notes', 'sort_order',
    ];

    public function record(): BelongsTo
    {
        return $this->belongsTo(MaintenanceRecord::class, 'maintenance_record_id');
    }

    public function definition(): BelongsTo
    {
        return $this->belongsTo(MaintenanceChecklistDefinition::class, 'checklist_definition_id');
    }
}
