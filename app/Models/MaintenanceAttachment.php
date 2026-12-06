<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class MaintenanceAttachment extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'maintenance_record_id', 'category', 'original_name', 'stored_path',
        'mime_type', 'size_bytes', 'sha256', 'uploaded_by',
    ];

    public function record(): BelongsTo
    {
        return $this->belongsTo(MaintenanceRecord::class, 'maintenance_record_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
