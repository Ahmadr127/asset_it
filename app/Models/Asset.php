<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Asset extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * Profil PM lokal. Master identitas aset berada di API assets_rs dan
     * ditautkan lewat `external_id`; field di bawah adalah salinan/snapshot
     * yang dipakai untuk kebutuhan maintenance, laporan, dan filter.
     */
    protected $fillable = [
        'external_id', 'asset_code', 'inventory_number', 'asset_name', 'asset_type',
        'asset_number', 'po', 'hostname', 'device_type_id', 'brand', 'model',
        'serial_number', 'vendor', 'processor', 'ram_gb', 'storage_summary', 'gpu',
        'operating_system', 'ip_address', 'mac_address', 'location_id', 'purchase_date',
        'warranty_status', 'warranty_until', 'physical_condition', 'asset_status',
        'has_battery', 'maintenance_interval_days', 'nilai_awal', 'efektif_mulai',
        'taksiran_umur', 'deskripsi', 'harus_dicek_fisik', 'attributes', 'api_payload', 'photo_path',
        'notes', 'pic_user_id', 'pic_name', 'pic_nip', 'unit_name', 'location_label',
        'condition_label', 'source_updated_at', 'current_organization_unit_id',
        'current_location_id', 'current_health_status', 'last_maintenance_date',
        'next_maintenance_date', 'created_by', 'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'purchase_date' => 'date',
            'warranty_until' => 'date',
            'last_maintenance_date' => 'date',
            'next_maintenance_date' => 'date',
            'efektif_mulai' => 'date',
            'source_updated_at' => 'datetime',
            'attributes' => 'array',
            'api_payload' => 'array',
            'has_battery' => 'boolean',
            'harus_dicek_fisik' => 'boolean',
            'nilai_awal' => 'decimal:2',
            'ram_gb' => 'decimal:1',
            'maintenance_interval_days' => 'integer',
            'taksiran_umur' => 'integer',
            'pic_user_id' => 'integer',
        ];
    }

    public function deviceType(): BelongsTo
    {
        return $this->belongsTo(DeviceType::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function currentOrganizationUnit(): BelongsTo
    {
        return $this->belongsTo(OrganizationUnit::class, 'current_organization_unit_id');
    }

    public function currentLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'current_location_id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(AssetAssignment::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(AssetMovement::class);
    }

    public function storageDevices(): HasMany
    {
        return $this->hasMany(StorageDevice::class);
    }

    public function valueSets(): HasMany
    {
        return $this->hasMany(AssetValueSet::class);
    }

    public function maintenanceRecords(): HasMany
    {
        return $this->hasMany(MaintenanceRecord::class);
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(MaintenanceSchedule::class);
    }

    public function followUps(): HasMany
    {
        return $this->hasMany(FollowUpAction::class);
    }

    public function repairs(): HasMany
    {
        return $this->hasMany(RepairRecord::class);
    }

    public function effectiveIntervalDays(): int
    {
        return (int) ($this->maintenance_interval_days
            ?: $this->deviceType?->maintenance_interval_days
            ?: 90);
    }

    public function displayName(): string
    {
        return $this->asset_name
            ?: $this->hostname
            ?: $this->asset_code
            ?: 'Aset #'.$this->getKey();
    }

    public function isLinkedToApi(): bool
    {
        return ! empty($this->external_id);
    }
}
