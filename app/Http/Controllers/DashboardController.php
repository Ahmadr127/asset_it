<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\Asset;
use App\Models\DeviceType;
use App\Models\FollowUpAction;
use App\Models\MaintenanceRecord;
use App\Models\MaintenanceSchedule;
use App\Services\Integration\InventoryService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __construct(private readonly InventoryService $inventory) {}

    public function index()
    {
        $user = Auth::user();
        $dueDays = (int) AppSetting::get('due_soon_days', 14);

        // Total aset master (API) di-cache singkat agar dashboard tidak memanggil API terus-menerus.
        $totalAssets = Cache::remember('dashboard.total_assets', now()->addMinutes(5), function () {
            return $this->inventory->countForDashboard();
        });
        $dueSoon = MaintenanceSchedule::whereIn('status', ['Terjadwal', 'Dalam Proses'])
            ->whereDate('scheduled_date', '>=', today())
            ->whereDate('scheduled_date', '<=', today()->addDays($dueDays))
            ->count();
        $late = MaintenanceSchedule::whereIn('status', ['Terjadwal', 'Dalam Proses', 'Ditunda'])
            ->whereDate('scheduled_date', '<', today())
            ->count();
        $openFollowUps = FollowUpAction::whereNotIn('status', ['Selesai', 'Dibatalkan'])->count();
        $maintenanceThisMonth = MaintenanceRecord::where('status', 'Selesai')
            ->whereMonth('maintenance_date', today()->month)
            ->whereYear('maintenance_date', today()->year)
            ->count();
        $pendingApproval = MaintenanceRecord::where('approval_status', 'Menunggu Persetujuan')->count();

        $stats = [
            ['label' => 'Total Aset', 'value' => $totalAssets, 'icon' => 'bi-pc-display', 'color' => 'bg-sp-primary', 'route' => 'assets.index'],
            ['label' => 'Maintenance Bulan Ini', 'value' => $maintenanceThisMonth, 'icon' => 'bi-clipboard-check', 'color' => 'bg-emerald-500', 'route' => 'maintenance.index'],
            ['label' => 'Jatuh Tempo', 'value' => $dueSoon, 'icon' => 'bi-calendar-event', 'color' => 'bg-amber-500', 'route' => 'schedules.index'],
            ['label' => 'Terlambat', 'value' => $late, 'icon' => 'bi-exclamation-triangle', 'color' => 'bg-red-500', 'route' => 'schedules.index'],
            ['label' => 'Tindak Lanjut Terbuka', 'value' => $openFollowUps, 'icon' => 'bi-tools', 'color' => 'bg-orange-500', 'route' => 'follow-ups.index'],
            ['label' => 'Menunggu Approval', 'value' => $pendingApproval, 'icon' => 'bi-shield-check', 'color' => 'bg-indigo-500', 'route' => 'maintenance.index'],
        ];

        $health = Asset::select('current_health_status', DB::raw('count(*) as total'))
            ->groupBy('current_health_status')
            ->pluck('total', 'current_health_status');

        $byType = DeviceType::withCount('assets')->orderBy('sort_order')->get();

        $chartLabels = [];
        $chartData = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = today()->copy()->subMonths($i);
            $chartLabels[] = $month->translatedFormat('M Y');
            $chartData[] = MaintenanceRecord::where('status', 'Selesai')
                ->whereMonth('maintenance_date', $month->month)
                ->whereYear('maintenance_date', $month->year)
                ->count();
        }

        $recentRecords = MaintenanceRecord::with(['asset.deviceType', 'technician'])
            ->latest('maintenance_date')->latest('id')->limit(5)->get();

        $upcoming = MaintenanceSchedule::with(['asset.deviceType', 'technician'])
            ->whereIn('status', ['Terjadwal', 'Dalam Proses'])
            ->whereDate('scheduled_date', '>=', today())
            ->orderBy('scheduled_date')->limit(6)->get();

        return view('dashboard', compact(
            'user', 'stats', 'health', 'byType', 'chartLabels', 'chartData', 'recentRecords', 'upcoming'
        ));
    }
}
