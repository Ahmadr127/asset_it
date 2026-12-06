<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class RepairRecord extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'asset_id', 'maintenance_record_id', 'follow_up_id', 'repair_date',
        'repair_type', 'component', 'old_part', 'new_part', 'new_part_serial',
        'cost', 'vendor', 'technician_user_id', 'description', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'repair_date' => 'date',
            'cost' => 'decimal:2',
        ];
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function record(): BelongsTo
    {
        return $this->belongsTo(MaintenanceRecord::class, 'maintenance_record_id');
    }

    public function followUp(): BelongsTo
    {
        return $this->belongsTo(FollowUpAction::class, 'follow_up_id');
    }
}
