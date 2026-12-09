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
 *
 * `created_at` = kapan plan dibuat. Ini **bukan** tanggal tenggat/hari-H plan;
 * tanggal realisasi dibaca dari `maintenance_date` record `Selesai`.
 */
class MaintenancePlan extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'maintenance_plans';

    public const STATUSES = ['Terjadwal', 'Dalam Proses', 'Selesai', 'Ditunda', 'Dibatalkan'];

    /** Status yang dianggap plan masih berjalan (belum selesai/dibatalkan). */
    public const ACTIVE_STATUSES = ['Terjadwal', 'Dalam Proses', 'Ditunda'];

    protected $fillable = [
        'asset_id', 'interval_type',
        'status', 'source', 'maintenance_record_id', 'notes', 'created_by', 'updated_by',
        'cancelled_at', 'cancelled_by', 'cancellation_reason',
    ];

    protected function casts(): array
    {
        return [
            'cancelled_at' => 'datetime',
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
     * (`maintenance_date`) — kalender harus menempatkan plan pada hari
     * pekerjaan benar-benar dilakukan. Record yang masih `Draft` belum
     * dianggap realisasi, jadi plan seperti itu memakai `created_at`
     * (tanggal plan dibuat).
     */
    public function referenceDate(): ?\Carbon\CarbonInterface
    {
        $record = $this->resolvedRecord();

        if ($record && $record->status === 'Selesai' && $record->maintenance_date) {
            return $record->maintenance_date;
        }

        return $this->created_at;
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Akun login yang membatalkan plan ini.
     */
    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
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
     * Satu plan bisa "masuk" ke suatu bulan lewat dua jalur, dan keduanya
     * harus ikut terhitung supaya plan tidak hilang dari tampilan:
     *
     *   1. `created_at` (tanggal plan dibuat) berada di dalam periode;
     *   2. tanggal realisasi record (`maintenance_date`) berada di periode —
     *      supaya plan yang dibuat bulan lain tetapi baru dikerjakan bulan ini
     *      tetap muncul di bulan realisasinya.
     *
     * `created_at` bukan tenggat plan; tenggat maintenance aset (bila ada)
     * adalah `assets.next_maintenance_date`.
     *
     * Dipakai bersama oleh /plans, dashboard, dan Master Aset agar hitungan
     * di semua tempat itu tidak pernah berbeda.
     */
    public function scopeInPeriod($query, CarbonInterface $start, CarbonInterface $end)
    {
        $range = [$start->toDateString(), $end->toDateString()];

        return $query->where(function ($q) use ($start, $end, $range) {
            $q->whereBetween('created_at', [$start->copy()->startOfDay(), $end->copy()->endOfDay()])
                ->orWhereHas('record', fn ($r) => $r->where('status', 'Selesai')->whereBetween('maintenance_date', $range))
                ->orWhereHas('records', fn ($r) => $r->where('status', 'Selesai')->whereBetween('maintenance_date', $range));
        });
    }
}
