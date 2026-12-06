<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaintenanceFieldValue extends Model
{
    use HasFactory;

    protected $fillable = [
        'value_set_id', 'field_definition_id', 'field_code', 'value_number',
        'value_text', 'value_boolean', 'value_date', 'value_json', 'evaluated_level',
    ];

    protected function casts(): array
    {
        return [
            'value_number' => 'decimal:4',
            'value_boolean' => 'boolean',
            'value_date' => 'date',
            'value_json' => 'array',
        ];
    }

    public function valueSet(): BelongsTo
    {
        return $this->belongsTo(MaintenanceValueSet::class, 'value_set_id');
    }

    public function definition(): BelongsTo
    {
        return $this->belongsTo(FieldDefinition::class, 'field_definition_id');
    }
}
