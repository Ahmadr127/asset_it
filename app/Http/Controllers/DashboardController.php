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
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __construct(private readonly InventoryService $inventory) {}

    public function index(Request $request)
    {
        $user = Auth::user();
        $dueDays = (int) AppSetting::get('due_soon_days', 14);

        // Bulan acuan untuk kartu "Rencana Terdekat" dan "Maintenance Terbaru".
        // Default bulan ini; nilai tidak valid dikembalikan ke bulan ini.
        // Catatan: jangan pakai nama `$month` di sini — loop grafik di bawah
        // memakai variabel itu untuk objek Carbon, sehingga nilai string ini
        // akan tertimpa dan filter bulan diam-diam kembali ke bulan berjalan.
        $selectedMonth = (string) $request->input('month', now()->format('Y-m'));
        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $selectedMonth)) {
            $selectedMonth = now()->format('Y-m');
        }
        $monthStart = Carbon::parse($selectedMonth.'-01')->startOfMonth();
        $monthEnd = $monthStart->copy()->endOfMonth();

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
        $chartActualDetails = [];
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

            // Rincian untuk tooltip grafik tren: dipisah per sumber supaya
            // balok Target/Realisasi menampilkan record maintenance, bukan plan.
            $chartActualDetails[] = MaintenanceRecord::with('asset')
                ->where('status', 'Selesai')
                ->whereMonth('maintenance_date', $month->month)
                ->whereYear('maintenance_date', $month->year)
                ->orderBy('maintenance_date')
                ->get()
                ->map(fn (MaintenanceRecord $r) => trim(
                    ($r->asset?->asset_name ?: $r->asset?->asset_code ?: '#'.$r->asset_id)
                    .' · '.$r->maintenance_no
                    .' · '.$r->maintenance_date?->format('d/m/Y')
                ))
                ->all();
        }

        // Balok hijau = REALISASI (record maintenance berstatus Selesai),
        // bukan jumlah plan. Plan yang belum dikerjakan tidak dihitung.
        $chartData = $chartActuals;

        // Plan yang sudah dibuat per bulan (6 bulan terakhir) untuk tooltip
        // balok Target. Sebelumnya hanya `source = ASSIGN`, sehingga plan hasil
        // maintenance otomatis tidak ikut terdaftar padahal tetap dihitung
        // sebagai plan pada bulan tersebut.
        $monthAssets = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = today()->copy()->subMonths($i);
            $start = $month->copy()->startOfMonth()->toDateString();
            $end = $month->copy()->endOfMonth()->toDateString();

            $assets = MaintenancePlan::with('asset')
                ->where(function ($q) use ($start, $end) {
                    $q->whereBetween('planned_date', [$start, $end])
                        ->orWhere(function ($q2) use ($start, $end) {
                            $q2->whereNull('planned_date')
                                ->whereBetween('created_at', [$start.' 00:00:00', $end.' 23:59:59']);
                        });
                })
                ->orderBy('id')
                ->get()
                ->groupBy('asset_id');

            $list = [];
            foreach ($assets as $assetId => $plans) {
                $nama = $plans->first()->asset?->asset_name ?: $plans->first()->asset?->asset_code ?? ('#'.$assetId);
                $kode = $plans->first()->asset?->asset_code;
                $status = $plans->pluck('status')->unique()->implode('/');
                $label = $kode && $kode !== $nama ? "{$nama} · {$kode}" : $nama;

                $count = $plans->count();
                $list[] = ($count > 1 ? "{$label} ({$count} plan)" : $label)." — {$status}";
            }

            $monthAssets[] = $list;
        }

        // Angka ringkas untuk kepala kedua card: target bulan terpilih dan
        // realisasinya. Realisasi memakai definisi resmi (record `Selesai`),
        // sama dengan `MaintenanceTarget::actualForPeriod()`.
        $monthTarget = MaintenanceTarget::forPeriod($selectedMonth);
        $monthTargetValue = $monthTarget?->target ?? 0;
        $monthActualValue = MaintenanceTarget::actualForPeriod($selectedMonth);
        $monthProgress = $monthTargetValue > 0
            ? round(min(100, ($monthActualValue / $monthTargetValue) * 100), 1)
            : 0.0;

        // "Rencana Terdekat" = semua plan pada bulan terpilih (termasuk yang
        // sudah Selesai), memakai scope periode yang sama dengan /plans supaya
        // angka dan isinya konsisten. Diurutkan berdasarkan tanggal acuan:
        // tanggal realisasi bila sudah ada, jika belum tanggal rencana.
        $upcoming = MaintenancePlan::with(['asset.deviceType', 'record', 'records'])
            ->inPeriod($monthStart, $monthEnd)
            ->get()
            ->sortBy(fn (MaintenancePlan $plan) => $plan->referenceDate()?->timestamp ?? PHP_INT_MAX)
            ->values();

        // "Maintenance Terbaru" = record pada bulan terpilih, terbaru dulu.
        $recentRecordsQuery = MaintenanceRecord::with(['asset.deviceType', 'technician'])
            ->whereBetween('maintenance_date', [$monthStart->toDateString(), $monthEnd->toDateString()]);

        $recentTotal = (clone $recentRecordsQuery)->count();
        $recentRecords = $recentRecordsQuery->latest('maintenance_date')->latest('id')->limit(5)->get();

        return view('dashboard', compact(
            'user', 'stats', 'health', 'byType', 'chartLabels', 'chartData', 'chartTargets', 'chartActuals', 'chartPlans', 'chartActualDetails', 'monthAssets', 'recentRecords', 'recentTotal', 'upcoming', 'selectedMonth', 'monthStart', 'monthTargetValue', 'monthActualValue', 'monthProgress'
        ));
    }
}
