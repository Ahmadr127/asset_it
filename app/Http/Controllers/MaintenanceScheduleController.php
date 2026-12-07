<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\MaintenanceSchedule;
use App\Models\User;
use Illuminate\Http\Request;

class MaintenanceScheduleController extends Controller
{
    public const STATUSES = ['Terjadwal', 'Dalam Proses', 'Selesai', 'Ditunda', 'Dibatalkan'];

    public function index(Request $request)
    {
        $tab = $request->input('tab', 'upcoming');
        $view = $request->input('view', 'list');
        $month = $request->input('month', now()->format('Y-m'));

        $base = MaintenanceSchedule::with(['asset.deviceType', 'technician'])
            ->when($request->filled('technician_user_id'), fn ($q) => $q->where('technician_user_id', $request->input('technician_user_id')));

        if ($view === 'calendar') {
            $start = \Carbon\Carbon::parse($month.'-01')->startOfMonth();
            $end = $start->copy()->endOfMonth();
            $schedules = $base->whereBetween('scheduled_date', [$start, $end])->orderBy('scheduled_date')->get();
            return view('schedules.index', [
                'schedules' => $schedules,
                'tab' => $tab,
                'view' => $view,
                'month' => $month,
                'calendarStart' => $start,
                'types' => \App\Models\DeviceType::where('is_active', true)->orderBy('sort_order')->get(),
                'assets' => Asset::orderBy('asset_code')->get(),
                'technicians' => User::where('is_active', true)->orderBy('name')->get(),
                'statuses' => self::STATUSES,
            ]);
        }

        $schedules = $base
            ->when($tab === 'upcoming', fn ($q) => $q->whereIn('status', ['Terjadwal', 'Dalam Proses'])->whereDate('scheduled_date', '>=', today()))
            ->when($tab === 'due', fn ($q) => $q->whereIn('status', ['Terjadwal', 'Dalam Proses'])->whereDate('scheduled_date', '<=', today()->addDays((int) \App\Models\AppSetting::get('due_soon_days', 14))))
            ->when($tab === 'late', fn ($q) => $q->whereIn('status', ['Terjadwal', 'Dalam Proses', 'Ditunda'])->whereDate('scheduled_date', '<', today()))
            ->when($tab === 'done', fn ($q) => $q->where('status', 'Selesai'))
            ->when($tab === 'all', fn ($q) => $q)
            ->orderBy('scheduled_date')
            ->paginate((int) $request->input('per_page', 10))
            ->withQueryString();

        return view('schedules.index', [
            'schedules' => $schedules,
            'tab' => $tab,
            'view' => $view,
            'month' => $month,
            'types' => \App\Models\DeviceType::where('is_active', true)->orderBy('sort_order')->get(),
            'assets' => Asset::orderBy('asset_code')->get(),
            'technicians' => User::where('is_active', true)->orderBy('name')->get(),
            'statuses' => self::STATUSES,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'asset_id' => ['required', 'exists:assets,id'],
            'scheduled_date' => ['required', 'date'],
            'technician_user_id' => ['nullable', 'exists:users,id'],
            'interval_type' => ['nullable', 'string', 'max:30'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        MaintenanceSchedule::create($data + [
            'status' => 'Terjadwal',
            'source' => 'MANUAL',
            'created_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Jadwal maintenance berhasil dibuat.');
    }

    public function update(Request $request, MaintenanceSchedule $schedule)
    {
        $data = $request->validate([
            'scheduled_date' => ['required', 'date'],
            'technician_user_id' => ['nullable', 'exists:users,id'],
            'status' => ['required', 'in:'.implode(',', self::STATUSES)],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $schedule->update($data);

        return back()->with('success', 'Jadwal berhasil diperbarui.');
    }

    public function destroy(MaintenanceSchedule $schedule)
    {
        $schedule->delete();

        return back()->with('success', 'Jadwal berhasil dihapus.');
    }

    public function bulkAssign(Request $request)
    {
        $data = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['exists:maintenance_schedules,id'],
            'technician_user_id' => ['required', 'exists:users,id'],
        ]);

        MaintenanceSchedule::whereIn('id', $data['ids'])->update([
            'technician_user_id' => $data['technician_user_id'],
        ]);

        return back()->with('success', 'Teknisi berhasil ditugaskan ke jadwal terpilih.');
    }

    public function generate(Request $request)
    {
        $openAssetIds = MaintenanceSchedule::whereIn('status', ['Terjadwal', 'Dalam Proses', 'Ditunda'])
            ->pluck('asset_id')->unique();

        $assets = Asset::with('deviceType')
            ->whereNotNull('next_maintenance_date')
            ->whereNotIn('id', $openAssetIds)
            ->get();

        $created = 0;
        foreach ($assets as $asset) {
            MaintenanceSchedule::create([
                'asset_id' => $asset->id,
                'scheduled_date' => $asset->next_maintenance_date,
                'interval_type' => $asset->deviceType?->interval_type ?? 'Triwulanan',
                'status' => 'Terjadwal',
                'source' => 'GENERATE',
                'notes' => 'Dibuat otomatis dari jadwal berikutnya aset',
                'created_by' => $request->user()->id,
            ]);
            $created++;
        }

        return back()->with('success', "{$created} jadwal baru berhasil dibuat.");
    }
}
