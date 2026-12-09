<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Plan (rencana) preventive maintenance untuk satu aset.
 *
 * Sebelumnya bernama `MaintenanceSchedule` / tabel `maintenance_schedules`.
 * Tautan ke record maintenance disimpan pada `maintenance_record_id`
 * (satu plan ditutup oleh satu record saat maintenance diselesaikan).
 */
class MaintenancePlan extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'maintenance_plans';

    public const STATUSES = ['Terjadwal', 'Dalam Proses', 'Selesai', 'Ditunda', 'Dibatalkan'];

    /** Status yang dianggap plan masih berjalan (belum selesai/dibatalkan). */
    public const ACTIVE_STATUSES = ['Terjadwal', 'Dalam Proses', 'Ditunda'];

    protected $fillable = [
        'asset_id', 'planned_date', 'interval_type',
        'status', 'source', 'maintenance_record_id', 'notes', 'created_by', 'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'planned_date' => 'date',
        ];
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    /**
     * Record maintenance yang menutup plan ini.
     */
    public function record(): BelongsTo
    {
        return $this->belongsTo(MaintenanceRecord::class, 'maintenance_record_id');
    }

    /**
     * Record yang merujuk balik ke plan ini lewat `plan_id`.
     * Dipakai sebagai cadangan bila `maintenance_record_id` belum terisi
     * (mis. record lama sebelum penautan otomatis).
     */
    public function records(): HasMany
    {
        return $this->hasMany(MaintenanceRecord::class, 'plan_id');
    }

    /**
     * Record realisasi plan ini dari sumber mana pun yang tersedia.
     */
    public function resolvedRecord(): ?MaintenanceRecord
    {
        return $this->record
            ?? $this->records->sortByDesc('maintenance_date')->first();
    }

    /**
     * Tanggal acuan tampilan plan.
     *
     * Plan yang **sudah terealisasi** diwakili oleh tanggal maintenance-nya
     * (`maintenance_date`), bukan tanggal rencana — kalender harus menempatkan
     * plan pada hari pekerjaan benar-benar dilakukan. Record yang masih `Draft`
     * belum dianggap realisasi, jadi plan seperti itu tetap memakai
     * `planned_date`.
     */
    public function referenceDate(): ?\Carbon\CarbonInterface
    {
        $record = $this->resolvedRecord();

        if ($record && $record->status === 'Selesai' && $record->maintenance_date) {
            return $record->maintenance_date;
        }

        return $this->planned_date;
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isActive(): bool
    {
        return in_array($this->status, self::ACTIVE_STATUSES, true);
    }

    public function scopeActive($query)
    {
        return $query->whereIn('status', self::ACTIVE_STATUSES);
    }

    /**
     * Batasi plan ke satu periode (bulan).
     *
     * Satu plan bisa "masuk" ke suatu bulan lewat tiga jalur berbeda, dan
     * semuanya harus ikut terhitung supaya plan tidak hilang dari tampilan:
     *
     *   1. `planned_date` berada di dalam periode — sumber utama;
     *   2. `planned_date` kosong (data lama) → pakai `created_at`;
     *   3. tanggal realisasi record (`maintenance_date`) berada di periode —
     *      supaya plan yang direncanakan bulan lain tetapi baru dikerjakan
     *      bulan ini tetap muncul di bulan realisasinya.
     *
     * Dipakai bersama oleh /plans dan kartu ringkasan di dashboard agar kedua
     * tempat itu tidak pernah berbeda hitungan.
     */
    public function scopeInPeriod($query, CarbonInterface $start, CarbonInterface $end)
    {
        $range = [$start->toDateString(), $end->toDateString()];

        return $query->where(function ($q) use ($start, $end, $range) {
            $q->whereBetween('planned_date', $range)
                ->orWhere(fn ($sub) => $sub->whereNull('planned_date')
                    ->whereBetween('created_at', [$start->copy()->startOfDay(), $end->copy()->endOfDay()]))
                ->orWhereHas('record', fn ($r) => $r->where('status', 'Selesai')->whereBetween('maintenance_date', $range))
                ->orWhereHas('records', fn ($r) => $r->where('status', 'Selesai')->whereBetween('maintenance_date', $range));
        });
    }
}
