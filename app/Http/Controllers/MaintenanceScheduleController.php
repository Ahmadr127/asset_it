<?php

namespace App\Http\Controllers;

use App\Models\MaintenanceSchedule;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;

class MaintenanceScheduleController extends Controller
{
    public const STATUSES = ['Terjadwal', 'Dalam Proses', 'Selesai', 'Ditunda', 'Dibatalkan'];

    public function index(Request $request)
    {
        $tab = $request->input('tab', 'upcoming');
        $view = $request->input('view', 'list');
        $month = (string) $request->input('month', now()->format('Y-m'));

        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            $month = now()->format('Y-m');
        }

        $start = Carbon::parse($month.'-01')->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $base = MaintenanceSchedule::with(['asset.deviceType', 'technician'])
            ->whereBetween('scheduled_date', [$start->toDateString(), $end->toDateString()])
            ->when($request->filled('technician_user_id'), fn ($q) => $q->where('technician_user_id', $request->input('technician_user_id')));

        $shared = [
            'tab' => $tab,
            'view' => $view,
            'month' => $month,
            'technicians' => User::where('is_active', true)->orderBy('name')->get(),
            'statuses' => self::STATUSES,
        ];

        if ($view === 'calendar') {
            $schedules = $base->orderBy('scheduled_date')->get();

            return view('schedules.index', $shared + [
                'schedules' => $schedules,
                'calendarStart' => $start,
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

        return view('schedules.index', $shared + ['schedules' => $schedules]);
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
}
