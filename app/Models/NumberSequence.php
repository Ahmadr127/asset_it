<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class NumberSequence extends Model
{
    use HasFactory;

    protected $fillable = ['seq_key', 'last_number'];

    /**
     * Ambil nomor berikutnya untuk sebuah urutan.
     * Harus dipanggil di dalam transaksi yang sama agar tidak ada bentrok nomor.
     */
    public static function next(string $key): int
    {
        $sequence = static::where('seq_key', $key)->lockForUpdate()->first();

        if (! $sequence) {
            static::insert(['seq_key' => $key, 'last_number' => 0, 'created_at' => now(), 'updated_at' => now()]);
            $sequence = static::where('seq_key', $key)->lockForUpdate()->first();
        }

        $next = (int) $sequence->last_number + 1;
        $sequence->update(['last_number' => $next]);

        return $next;
    }

    public static function maintenanceNumber(?string $date = null): string
    {
        $date = $date ? \Illuminate\Support\Carbon::parse($date) : now();
        $number = static::next('maintenance:'.$date->format('Ym'));

        return sprintf('PM-%s-%04d', $date->format('Ym'), $number);
    }
}
