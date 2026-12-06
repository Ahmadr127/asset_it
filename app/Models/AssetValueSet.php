<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssetValueSet extends Model
{
    use HasFactory;

    protected $fillable = ['asset_id', 'group_id', 'row_index', 'label'];

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(FieldGroup::class, 'group_id');
    }

    public function values(): HasMany
    {
        return $this->hasMany(AssetFieldValue::class, 'value_set_id');
    }
}
