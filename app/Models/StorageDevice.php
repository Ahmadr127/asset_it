<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StorageDevice extends Model
{
    use HasFactory;

    protected $fillable = [
        'asset_id', 'storage_type', 'interface', 'brand', 'model',
        'serial_number', 'capacity_gb', 'is_active', 'installed_at',
        'removed_at', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'capacity_gb' => 'decimal:1',
            'is_active' => 'boolean',
            'installed_at' => 'date',
            'removed_at' => 'date',
        ];
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }
}
