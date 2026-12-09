<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class FollowUpAction extends Model
{
    use HasFactory, SoftDeletes;

    public const STATUSES = ['Terbuka', 'Dalam Proses', 'Menunggu Sparepart', 'Selesai', 'Dibatalkan'];

    public const PRIORITIES = ['Rendah', 'Sedang', 'Tinggi', 'Kritis'];

    protected $fillable = [
        'asset_id', 'maintenance_record_id', 'title', 'description', 'priority',
        'status', 'pic_user_id', 'pic_name', 'completed_at',
        'resolution', 'is_auto_generated', 'reviewed_by', 'reviewed_at', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'completed_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'is_auto_generated' => 'boolean',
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

    /**
     * PIC tindak lanjut adalah pegawai `db_user`, bukan akun login aplikasi.
     * Relasi Eloquent ke `users` sengaja tidak dipakai: nama PIC dibaca dari
     * snapshot `pic_name` yang diisi saat menyimpan.
     */
    public function repairs(): HasMany
    {
        return $this->hasMany(RepairRecord::class, 'follow_up_id');
    }

    public function isOpen(): bool
    {
        return ! in_array($this->status, ['Selesai', 'Dibatalkan'], true);
    }
}
