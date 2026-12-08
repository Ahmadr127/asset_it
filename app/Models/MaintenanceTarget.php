<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaintenanceTarget extends Model
{
    use HasFactory;

    protected $fillable = ['period', 'target', 'created_by', 'updated_by'];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public static function forPeriod(string $period): ?self
    {
        return static::where('period', $period)->first();
    }

    public static function actualForPeriod(string $period): int
    {
        [$y, $m] = explode('-', $period);
        $start = $y.'-'.$m.'-01';
        $end = date('Y-m-t', strtotime($start));

        return (int) \App\Models\MaintenanceRecord::where('status', 'Selesai')
            ->whereBetween('maintenance_date', [$start, $end])
            ->count();
    }

    public function progress(): float
    {
        $actual = self::actualForPeriod($this->period);
        if ((int) $this->target <= 0) {
            return 0.0;
        }

        return round(min(100, ($actual / $this->target) * 100), 1);
    }
}