<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MaintenanceRecord extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'maintenance_no', 'asset_id', 'schedule_id', 'maintenance_date', 'check_time',
        'technician_user_id', 'status', 'asset_code_snapshot', 'hostname_snapshot',
        'device_type_snapshot', 'brand_model_snapshot', 'pic_name_snapshot',
        'pic_nip_snapshot', 'organization_unit_snapshot', 'location_snapshot',
        'room_snapshot', 'physical_condition', 'final_condition', 'user_complaint',
        'findings', 'root_cause', 'actions_taken', 'recommendation', 'spare_parts_needed', 'notes',
        'follow_up_status', 'follow_up_pic', 'follow_up_target_date', 'next_maintenance_date',
        'evaluated_status', 'evaluation_data', 'evaluated_at', 'approval_status',
        'approved_by', 'approved_at', 'approval_notes', 'completed_at', 'created_by', 'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'maintenance_date' => 'date',
            'follow_up_target_date' => 'date',
            'next_maintenance_date' => 'date',
            'evaluation_data' => 'array',
            'evaluated_at' => 'datetime',
            'approved_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(MaintenanceSchedule::class, 'schedule_id');
    }

    public function technician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'technician_user_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function valueSets(): HasMany
    {
        return $this->hasMany(MaintenanceValueSet::class);
    }

    public function fieldValues(): HasMany
    {
        return $this->hasManyThrough(
            MaintenanceFieldValue::class,
            MaintenanceValueSet::class,
            'maintenance_record_id',
            'value_set_id'
        );
    }

    public function checklistResults(): HasMany
    {
        return $this->hasMany(MaintenanceChecklistResult::class)->orderBy('sort_order');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(MaintenanceAttachment::class);
    }

    public function followUps(): HasMany
    {
        return $this->hasMany(FollowUpAction::class);
    }

    public function isDraft(): bool
    {
        return $this->status === 'Draft';
    }

    public function isCompleted(): bool
    {
        return $this->status === 'Selesai';
    }
}
