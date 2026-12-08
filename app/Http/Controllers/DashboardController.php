<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\Asset;
use App\Models\DeviceType;
use App\Models\FollowUpAction;
use App\Models\MaintenanceRecord;
use App\Models\MaintenancePlan;
use App\Models\MaintenanceTarget;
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
        $dueSoon = MaintenancePlan::whereIn('status', ['Terjadwal', 'Dalam Proses'])
            ->whereDate('planned_date', '>=', today())
            ->whereDate('planned_date', '<=', today()->addDays($dueDays))
            ->count();
        $late = MaintenancePlan::whereIn('status', ['Terjadwal', 'Dalam Proses', 'Ditunda'])
            ->whereDate('planned_date', '<', today())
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
            ['label' => 'Jatuh Tempo', 'value' => $dueSoon, 'icon' => 'bi-calendar-event', 'color' => 'bg-amber-500', 'route' => 'plans.index'],
            ['label' => 'Terlambat', 'value' => $late, 'icon' => 'bi-exclamation-triangle', 'color' => 'bg-red-500', 'route' => 'plans.index'],
            ['label' => 'Tindak Lanjut Terbuka', 'value' => $openFollowUps, 'icon' => 'bi-tools', 'color' => 'bg-orange-500', 'route' => 'follow-ups.index'],
            ['label' => 'Menunggu Approval', 'value' => $pendingApproval, 'icon' => 'bi-shield-check', 'color' => 'bg-indigo-500', 'route' => 'maintenance.index'],
        ];

        $health = Asset::select('current_health_status', DB::raw('count(*) as total'))
            ->groupBy('current_health_status')
            ->pluck('total', 'current_health_status');

        $byType = DeviceType::withCount('assets')->orderBy('sort_order')->get();

        $chartLabels = [];
        $chartTargets = [];
        $chartActuals = [];
        $chartPlans = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = today()->copy()->subMonths($i);
            $period = $month->format('Y-m');
            $chartLabels[] = $month->translatedFormat('M Y');
            $target = MaintenanceTarget::forPeriod($period);
            $chartTargets[] = $target?->target ?? 0;
            $chartActuals[] = MaintenanceRecord::where('status', 'Selesai')
                ->whereMonth('maintenance_date', $month->month)
                ->whereYear('maintenance_date', $month->year)
                ->count();
            $chartPlans[] = MaintenancePlan::where('status', 'Selesai')
                ->whereMonth('planned_date', $month->month)
                ->whereYear('planned_date', $month->year)
                ->count();
        }

        // Komposisi status evaluasi record selesai (semua waktu).
        $evalComposition = MaintenanceRecord::where('status', 'Selesai')
            ->select('evaluated_status', DB::raw('count(*) as total'))
            ->groupBy('evaluated_status')
            ->pluck('total', 'evaluated_status');

        // Maintenance selesai per jenis perangkat.
        $byDeviceType = MaintenanceRecord::where('status', 'Selesai')
            ->join('assets', 'assets.id', '=', 'maintenance_records.asset_id')
            ->leftJoin('device_types', 'device_types.id', '=', 'assets.device_type_id')
            ->select(DB::raw("COALESCE(device_types.name, 'Tanpa Jenis') as name"), DB::raw('count(*) as total'))
            ->groupBy('name')
            ->orderByDesc('total')
            ->get();

        $chartData = $chartActuals;

        // Aset yang di-assign per bulan (6 bulan terakhir) untuk tooltip grafik.
        $monthAssets = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = today()->copy()->subMonths($i);
            $start = $month->copy()->startOfMonth()->toDateString();
            $end = $month->copy()->endOfMonth()->toDateString();

            $assets = MaintenancePlan::with('asset')
                ->whereBetween('planned_date', [$start, $end])
                ->where('source', 'ASSIGN')
                ->get()
                ->groupBy('asset_id');

            $list = [];
            foreach ($assets as $assetId => $plans) {
                $code = $plans->first()->asset?->asset_name ?: $plans->first()->asset?->asset_code ?? ('#'.$assetId);
                $count = $plans->count();
                $list[] = $count > 1 ? "{$code} ({$count})" : $code;
            }

            $monthAssets[] = $list;
        }

        $recentRecords = MaintenanceRecord::with(['asset.deviceType', 'technician'])
            ->latest('maintenance_date')->latest('id')->limit(5)->get();

        $upcoming = MaintenancePlan::with(['asset.deviceType'])
            ->whereIn('status', ['Terjadwal', 'Dalam Proses'])
            ->whereDate('planned_date', '>=', today())
            ->orderBy('planned_date')->limit(6)->get();

        return view('dashboard', compact(
            'user', 'stats', 'health', 'byType', 'chartLabels', 'chartData', 'chartTargets', 'chartActuals', 'chartPlans', 'evalComposition', 'byDeviceType', 'monthAssets', 'recentRecords', 'upcoming'
        ));
    }
}
