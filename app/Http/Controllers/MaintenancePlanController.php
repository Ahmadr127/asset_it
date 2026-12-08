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
        $month = (string) $request->input('month', now()->format('Y-m'));

        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            $month = now()->format('Y-m');
        }

        $start = Carbon::parse($month.'-01')->startOfMonth();
        $end = $start->copy()->endOfMonth();

        // Semua plan pada periode terpilih, tanpa filter status.
        // Periode ditentukan dari salah satu sumber, berurutan:
        //   1. `planned_date` (plan hasil Assign selalu bertanggal hari ini);
        //   2. `created_at` bila `planned_date` kosong (data lama);
        //   3. tanggal realisasi record — supaya plan yang direncanakan di bulan
        //      lain tetapi baru selesai bulan ini tetap muncul di kalender bulan
        //      realisasinya, bukan menghilang dari kedua bulan.
        $base = MaintenancePlan::with(['asset.deviceType', 'updater', 'record.technician', 'records.technician'])
            ->where(function ($q) use ($start, $end) {
                $range = [$start->toDateString(), $end->toDateString()];

                $q->whereBetween('planned_date', $range)
                    ->orWhere(function ($q2) use ($start, $end) {
                        $q2->whereNull('planned_date')
                            ->whereBetween('created_at', [$start->copy()->startOfDay(), $end->copy()->endOfDay()]);
                    })
                    ->orWhereHas('record', fn ($r) => $r->where('status', 'Selesai')->whereBetween('maintenance_date', $range))
                    ->orWhereHas('records', fn ($r) => $r->where('status', 'Selesai')->whereBetween('maintenance_date', $range));
            });

        $shared = [
            'view' => $view,
            'month' => $month,
            'technicians' => User::where('is_active', true)->orderBy('name')->get(),
            'statuses' => self::STATUSES,
            'target' => MaintenanceTarget::forPeriod($month),
            'actual' => MaintenanceTarget::actualForPeriod($month),
        ];

        if ($view === 'calendar') {
            $plans = $base->orderBy('planned_date')->get();

            return view('plans.index', $shared + [
                'plans' => $plans,
                'calendarStart' => $start,
            ]);
        }

        $plans = $base
            ->orderByRaw('planned_date is null desc')
            ->orderBy('planned_date')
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

        $cancelled = MaintenancePlan::where('asset_id', $asset->id)
            ->where('status', 'Dibatalkan')
            ->latest('id')
            ->first();

        if ($cancelled) {
            $cancelled->update([
                'status' => 'Terjadwal',
                'planned_date' => $cancelled->planned_date ?: today()->toDateString(),
                'source' => 'ASSIGN',
                'notes' => 'Di-assign ulang: '.now()->toDateTimeString(),
                'created_by' => $request->user()->id,
            ]);

            return back()->with('success', 'Plan berhasil di-assign ulang.');
        }

        MaintenancePlan::create([
            'asset_id' => $asset->id,
            // Plan hasil assign langsung bertanggal hari ini (keputusan T3.4),
            // agar muncul di kalender, dashboard, dan filter periode.
            'planned_date' => today()->toDateString(),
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

        $start = now()->startOfMonth()->toDateString();
        $end = now()->endOfMonth()->toDateString();

        // Predikat harus sama dengan assign(): plan aktif bisa bertanggal
        // kosong (data lama) maupun terisi pada bulan berjalan.
        $plan = MaintenancePlan::where('asset_id', $asset->id)
            ->whereIn('status', MaintenancePlan::ACTIVE_STATUSES)
            ->where(function ($q) use ($start, $end) {
                $q->whereBetween('planned_date', [$start, $end])
                    ->orWhereNull('planned_date');
            })
            ->first();

        if (! $plan) {
            return back()->with('error', 'Tidak ada plan aktif bulan ini untuk dibatalkan.');
        }

        $plan->update([
            'status' => 'Dibatalkan',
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
            'planned_date' => ['nullable', 'date'],
            'status' => ['required', 'in:'.implode(',', self::STATUSES)],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $data['updated_by'] = $request->user()->id;

        $plan->update($data);

        return back()->with('success', 'Plan berhasil diperbarui.');
    }

    public function destroy(MaintenancePlan $plan)
    {
        $plan->delete();

        return back()->with('success', 'Plan berhasil dihapus.');
    }
}
