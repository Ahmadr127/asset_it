<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\MaintenancePlan;
use App\Models\MaintenanceTarget;
use App\Models\User;
use App\Services\Integration\InventoryService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class MaintenancePlanController extends Controller
{
    public const STATUSES = MaintenancePlan::STATUSES;

    public function index(Request $request)
    {
        $view = $request->input('view', 'list');
        $search = $request->string('search')->toString();
        $month = (string) $request->input('month', now()->format('Y-m'));

        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            $month = now()->format('Y-m');
        }

        $start = Carbon::parse($month.'-01')->startOfMonth();
        $end = $start->copy()->endOfMonth();

        // Semua plan pada periode terpilih, tanpa filter status.
        // Aturan periode ada di scope `inPeriod()` pada model supaya dashboard
        // memakai hitungan yang persis sama.
        $base = MaintenancePlan::with(['asset.deviceType', 'updater', 'canceller', 'record.technician', 'records.technician'])
            ->inPeriod($start, $end)
            ->when($search, fn ($q) => $q->where(function ($query) use ($search) {
                // Pencarian mencakup data yang tampil di tabel: nama/kode/nomor
                // aset, PIC, nomor record realisasi, dan status plan.
                // `whereLike` dipakai agar tidak peka huruf besar/kecil —
                // PostgreSQL `LIKE` biasa bersifat case-sensitive.
                $like = "%{$search}%";

                $query->whereLike('status', $like)
                    ->orWhereHas('asset', fn ($a) => $a->whereLike('asset_code', $like)
                        ->orWhereLike('asset_name', $like)
                        ->orWhereLike('asset_number', $like)
                        ->orWhereLike('pic_name', $like))
                    ->orWhereHas('record', fn ($r) => $r->whereLike('maintenance_no', $like))
                    ->orWhereHas('records', fn ($r) => $r->whereLike('maintenance_no', $like));
            }));

        $shared = [
            'view' => $view,
            'search' => $search,
            'month' => $month,
            'technicians' => User::where('is_active', true)->orderBy('name')->get(),
            'statuses' => self::STATUSES,
            'target' => MaintenanceTarget::forPeriod($month),
            'actual' => MaintenanceTarget::actualForPeriod($month),
        ];

        if ($view === 'calendar') {
            $plans = $base->orderBy('created_at')->get();

            return view('plans.index', $shared + [
                'plans' => $plans,
                'calendarStart' => $start,
            ]);
        }

        $plans = $base
            ->orderBy('created_at')
            ->orderBy('id')
            ->paginate((int) $request->input('per_page', 10))
            ->withQueryString();

        return view('plans.index', $shared + ['plans' => $plans]);
    }

    public function updateTarget(Request $request)
    {
        $data = $request->validate([
            'period' => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'target' => ['required', 'integer', 'min:0', 'max:10000'],
        ]);

        // Catatan: `created_by` ikut ditimpa saat update. Ini perilaku lama yang
        // dipertahankan apa adanya selama rename (lihat docs/analisa-alur-maintenance.md).
        MaintenanceTarget::updateOrCreate(
            ['period' => $data['period']],
            [
                'target' => $data['target'],
                'created_by' => $request->user()->id,
                'updated_by' => $request->user()->id,
            ]
        );

        return back()->with('success', 'Target plan maintenance bulan '.$data['period'].' berhasil disimpan.');
    }

    public function assign(Request $request, ?Asset $asset = null)
    {
        $inventory = app(InventoryService::class);

        if (! $asset && $request->filled('external_id')) {
            $externalId = (int) $request->input('external_id');
            $asset = Asset::where('external_id', $externalId)->first();
            if (! $asset) {
                $asset = $inventory->openByExternalId($externalId, $request->user()->id);
            }
        }

        if (! $asset) {
            return back()->with('error', 'Aset tidak ditemukan.');
        }

        $existingActive = MaintenancePlan::where('asset_id', $asset->id)
            ->whereIn('status', ['Terjadwal', 'Dalam Proses', 'Ditunda'])
            ->first();

        if ($existingActive) {
            return back()->with('info', 'Aset sudah memiliki plan aktif.');
        }

        // Hanya plan Dibatalkan yang dibuat pada bulan berjalan yang diaktifkan
        // kembali. Plan lama dari bulan sebelumnya dibiarkan sebagai histori;
        // assign baru membuat plan hari ini agar langsung masuk periode aktif.
        $cancelled = MaintenancePlan::where('asset_id', $asset->id)
            ->where('status', 'Dibatalkan')
            ->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->latest('id')
            ->first();

        if ($cancelled) {
            $cancelled->update([
                'status' => 'Terjadwal',
                'source' => 'ASSIGN',
                'notes' => 'Di-assign ulang: '.now()->toDateTimeString(),
                'created_by' => $request->user()->id,
                // Plan aktif kembali, jadi jejak pembatalan sebelumnya
                // dibersihkan agar tidak tampil sebagai plan yang dibatalkan.
                'cancelled_at' => null,
                'cancelled_by' => null,
                'cancellation_reason' => null,
            ]);

            return back()->with('success', 'Plan berhasil di-assign ulang.');
        }

        MaintenancePlan::create([
            'asset_id' => $asset->id,
            // Tanggal plan = `created_at` (saat dibuat), jadi plan hasil assign
            // otomatis masuk ke bulan berjalan tanpa kolom tanggal terpisah.
            'status' => 'Terjadwal',
            'source' => 'ASSIGN',
            'notes' => $request->input('notes', 'Di-assign dari Master Aset'),
            'created_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Plan berhasil di-assign.');
    }

    public function cancel(Request $request, ?Asset $asset = null)
    {
        if (! $asset && $request->filled('external_id')) {
            $asset = Asset::where('external_id', $request->input('external_id'))->first();
        }

        if (! $asset) {
            return back()->with('error', 'Aset tidak ditemukan.');
        }

        // Predikat harus sama dengan assign(): satu plan aktif per aset, tanpa
        // batas bulan. `created_at` hanya waktu dibuat, bukan tenggat plan.
        $plan = MaintenancePlan::where('asset_id', $asset->id)
            ->whereIn('status', MaintenancePlan::ACTIVE_STATUSES)
            ->first();

        if (! $plan) {
            return back()->with('error', 'Tidak ada plan aktif untuk aset ini.');
        }

        // Alasan pembatalan opsional dari form Master Aset (bila ada).
        $reason = $request->validate([
            'cancellation_reason' => ['nullable', 'string', 'max:1000'],
        ])['cancellation_reason'] ?? null;

        $plan->update([
            'status' => 'Dibatalkan',
            'cancelled_at' => now(),
            'cancelled_by' => $request->user()->id,
            'cancellation_reason' => $reason,
            'notes' => trim(($plan->notes ? $plan->notes.' ' : '').'Dibatalkan: '.now()->toDateTimeString()),
        ]);

        return back()->with('success', 'Plan berhasil dibatalkan.');
    }

    public function cancelPlan(Request $request, MaintenancePlan $plan)
    {
        $data = $request->validate([
            'cancellation_reason' => ['nullable', 'string', 'max:1000'],
        ]);

        // Hanya plan yang masih berjalan yang boleh dibatalkan. Plan Selesai
        // atau yang sudah Dibatalkan tidak diubah lagi agar riwayatnya utuh.
        if (! $plan->isActive()) {
            return back()->with('error', 'Plan ini tidak bisa dibatalkan karena statusnya '.$plan->status.'.');
        }

        // `cancelled_by` diisi otomatis dari pengguna yang sedang login —
        // tidak ada input manual, sehingga jejak pembatalan tidak bisa
        // diklaim oleh orang lain.
        $plan->update([
            'status' => 'Dibatalkan',
            'cancelled_at' => now(),
            'cancelled_by' => $request->user()->id,
            'cancellation_reason' => $data['cancellation_reason'] ?? null,
            // Catatan lama tetap dipertahankan; alasan pembatalan disimpan di
            // kolom sendiri supaya bisa ditampilkan terpisah.
            'notes' => trim(($plan->notes ? $plan->notes.' ' : '').'Dibatalkan: '.now()->toDateTimeString()),
        ]);

        return back()->with('success', 'Plan berhasil dibatalkan.');
    }

    public function assignExternal(Request $request, int $external)
    {
        $request->merge(['external_id' => $external]);

        return $this->assign($request);
    }

    public function cancelExternal(Request $request, int $external)
    {
        $request->merge(['external_id' => $external]);

        return $this->cancel($request);
    }

    public function update(Request $request, MaintenancePlan $plan)
    {
        $data = $request->validate([
            'status' => ['required', 'in:'.implode(',', self::STATUSES)],
        ]);

        $data['updated_by'] = $request->user()->id;

        // Mengubah status menjadi Dibatalkan lewat popup "Ubah" juga harus
        // meninggalkan jejak pembatalan, sama seperti tombol Batalkan.
        if ($data['status'] === 'Dibatalkan' && ! $plan->cancelled_at) {
            $data['cancelled_at'] = now();
            $data['cancelled_by'] = $request->user()->id;
        }

        $plan->update($data);

        return back()->with('success', 'Plan berhasil diperbarui.');
    }

    public function destroy(MaintenancePlan $plan)
    {
        $plan->delete();

        return back()->with('success', 'Plan berhasil dihapus.');
    }
}
