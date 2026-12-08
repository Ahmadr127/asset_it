<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Asset;
use App\Models\DeviceType;
use App\Models\Location;
use App\Models\OrganizationUnit;
use App\Services\Integration\AssetsApiException;
use App\Services\Integration\DbUserService;
use App\Services\Integration\InventoryService;
use App\Services\Maintenance\DynamicFieldService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AssetController extends Controller
{
    public const CONDITIONS = ['Baik', 'Perhatian', 'Rusak Ringan', 'Rusak Berat'];

    public const WARRANTY_STATUSES = ['Aktif', 'Habis', 'Tidak Diketahui'];

    public function __construct(
        private readonly DynamicFieldService $fields,
        private readonly InventoryService $inventory,
        private readonly DbUserService $dbUsers,
    ) {}

    public function index(Request $request)
    {
        // Nama parameter mengikuti pm-it lama (`q`, `location_id`), dengan alias
        // `search`/`api_location_id` agar tautan versi sebelumnya tetap bekerja.
        $search = trim((string) ($request->input('q') ?? $request->input('search', '')));

        // Filter "aset saya": aset yang PIC-nya user yang sedang login.
        $picUserId = $request->input('pic_user_id');
        $isMine = $request->boolean('mine') || $request->routeIs('assets.mine');
        if ($isMine && auth()->check()) {
            $picUserId = auth()->user()->db_user_id;
        }

        $result = $this->inventory->list([
            'search' => $search,
            'asset_type_id' => $request->input('asset_type_id'),
            'status_id' => $request->input('status_id'),
            'condition_id' => $request->input('condition_id'),
            'api_location_id' => $request->input('location_id') ?? $request->input('api_location_id'),
            'pic_user_id' => $picUserId,
            'unit_id' => $request->input('unit_id'),
            'pic_status' => $request->input('pic_status'),
            'date_from' => $request->input('date_from'),
            'date_to' => $request->input('date_to'),
            'per_page' => (int) $request->input('per_page', 25),
            'page' => (int) $request->input('page', 1),
        ]);

        return view('assets.index', [
            'assets' => $result['assets'],
            'source' => $result['source'],
            'apiError' => $result['error'],
            'total' => $result['total'],
            'search' => $search,
            'types' => DeviceType::where('is_active', true)->orderBy('sort_order')->get(),
            'options' => $this->inventory->options(),
            'assetTypeName' => $this->inventory->assetTypeName(),
        ]);
    }

    public function create(Request $request)
    {
        $asset = new Asset([
            'device_type_id' => $request->integer('device_type_id') ?: null,
            'warranty_status' => 'Tidak Diketahui',
            'has_battery' => false,
        ]);

        return view('assets.create', $this->formData($asset, $request));
    }

    /**
     * Ekspor master aset (CSV) mengikuti filter yang aktif, paritas pm-it lama.
     */
    public function export(Request $request)
    {
        $filters = [
            'search' => trim((string) ($request->input('q') ?? $request->input('search', ''))),
            'asset_type_id' => $request->input('asset_type_id'),
            'status_id' => $request->input('status_id'),
            'condition_id' => $request->input('condition_id'),
            'api_location_id' => $request->input('location_id') ?? $request->input('api_location_id'),
            'pic_user_id' => $request->input('pic_user_id'),
            'unit_id' => $request->input('unit_id'),
            'pic_status' => $request->input('pic_status'),
            'date_from' => $request->input('date_from'),
            'date_to' => $request->input('date_to'),
        ];

        $rows = $this->inventory->exportRows($filters);

        // Catat jejak audit seperti pm-it lama (event EXPORT).
        ActivityLog::create([
            'log_name' => 'fixed_asset',
            'event' => 'export',
            'description' => 'Ekspor '.$rows->count().' aset dari assets_rs',
            'causer_type' => $request->user() ? get_class($request->user()) : null,
            'causer_id' => $request->user()?->getKey(),
            'properties' => ['filters' => array_filter($filters, fn ($v) => $v !== null && $v !== ''), 'count' => $rows->count()],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        $columns = [
            'Kode' => 'asset_code',
            'Nama Aset' => 'asset_name',
            'Tipe' => 'asset_type',
            'Lokasi' => 'location_label',
            'Status' => 'asset_status',
            'Kondisi' => 'condition_label',
            'PIC' => 'pic_name',
            'Unit PIC' => 'unit_name',
            'Nilai Awal' => 'nilai_awal',
            'Efektif Mulai' => 'efektif_mulai',
            'Taksiran Umur (thn)' => 'taksiran_umur',
            'Serial Number' => 'serial_number',
            'Merek' => 'brand',
            'Vendor' => 'vendor',
        ];

        $filename = 'master-aset-'.now()->format('Ymd').'.csv';
        $escape = fn ($value) => (string) $value;

        return response()->streamDownload(function () use ($rows, $columns, $escape) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
            fputcsv($out, array_keys($columns));

            foreach ($rows as $row) {
                $line = [];
                foreach ($columns as $key) {
                    $value = $row->{$key} ?? null;
                    $line[] = $escape($value);
                }
                fputcsv($out, $line);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=utf-8']);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['photo_path'] = $this->storePhoto($request);

        try {
            $asset = $this->inventory->create($data, $request->user());
        } catch (AssetsApiException $e) {
            return back()->withInput()->with('error', $this->apiErrorMessage($e));
        }

        return redirect()->route('assets.show', $asset)
            ->with('success', 'Aset berhasil ditambahkan ke master dan profil PM dibuat.');
    }

    /**
     * Buka aset master API yang belum punya profil PM lokal.
     */
    public function showExternal(int $external)
    {
        try {
            $asset = $this->inventory->openByExternalId($external, request()->user()?->id);
        } catch (\Throwable $e) {
            return redirect()->route('assets.index')
                ->with('error', 'Aset master #'.$external.' tidak dapat dibuka: '.$e->getMessage());
        }

        return redirect()->route('assets.show', $asset);
    }

    public function show(Asset $asset)
    {
        // Segarkan snapshot master dari API hanya jika belum segar (< 5 menit), agar load cepat.
        if (! $asset->updated_at || $asset->updated_at->lt(now()->subMinutes(5))) {
            $asset = $this->inventory->refresh($asset);
        }

        $asset->load([
            'deviceType', 'currentOrganizationUnit', 'currentLocation',
            'storageDevices', 'assignments', 'movements',
            'maintenanceRecords' => fn ($q) => $q->latest('maintenance_date')->limit(10),
            'schedules' => fn ($q) => $q->whereIn('status', ['Terjadwal', 'Dalam Proses'])->orderBy('scheduled_date'),
            'followUps' => fn ($q) => $q->latest(),
            'repairs' => fn ($q) => $q->latest('repair_date'),
        ]);

        // Sinkronkan status kesehatan aset dengan maintenance terakhir (hindari inkonsistensi).
        $latestMaintenance = $asset->maintenanceRecords->first();
        if ($latestMaintenance && $latestMaintenance->evaluated_status && $asset->current_health_status !== $latestMaintenance->evaluated_status) {
            $asset->update(['current_health_status' => $latestMaintenance->evaluated_status]);
            $asset->current_health_status = $latestMaintenance->evaluated_status;
        }

        $assetValues = $this->fields->loadAssetValues($asset);
        $assetGroups = $this->fields->groupsFor('asset', $asset);

        // Riwayat serah terima resmi dari API assets_rs (read-only, best effort).
        $handovers = collect();
        $handoverError = null;

        if ($asset->external_id) {
            $handovers = \Illuminate\Support\Facades\Cache::remember('asset.handovers.'.$asset->external_id, now()->addMinutes(5), function () use ($asset) {
                $result = $this->inventory->handovers($asset->external_id, ['page' => 1, 'per_page' => 10]);
                return ['rows' => $result['rows'], 'error' => $result['error']];
            });
            $handoverError = $handovers['error'] ?? null;
            $handovers = $handovers['rows'] ?? collect();
        }

        return view('assets.show', [
            'asset' => $asset,
            'assetValues' => $assetValues,
            'assetGroups' => $assetGroups,
            'dbUsers' => $this->safeUsers(),
            'handovers' => $handovers,
            'handoverError' => $handoverError,
            'assetTypeName' => $this->inventory->assetTypeName(),
        ]);
    }

    public function edit(Asset $asset)
    {
        $asset = $this->inventory->refresh($asset);

        return view('assets.edit', $this->formData($asset, request()));
    }

    public function update(Request $request, Asset $asset)
    {
        $data = $this->validated($request, $asset);

        if ($photo = $this->storePhoto($request)) {
            if ($asset->photo_path) {
                Storage::disk('public')->delete($asset->photo_path);
            }
            $data['photo_path'] = $photo;
        }

        try {
            $asset = $this->inventory->update($asset, $data, $request->user());
        } catch (AssetsApiException $e) {
            return back()->withInput()->with('error', $this->apiErrorMessage($e));
        }

        return redirect()->route('assets.show', $asset)->with('success', 'Aset berhasil diperbarui.');
    }

    public function destroy(Asset $asset)
    {
        if ($asset->maintenanceRecords()->exists()) {
            return back()->with('error', 'Aset tidak dapat dihapus karena memiliki riwayat maintenance.');
        }

        try {
            $this->inventory->delete($asset, request()->user());
        } catch (AssetsApiException $e) {
            return back()->with('error', $this->apiErrorMessage($e));
        }

        return redirect()->route('assets.index')->with('success', 'Aset berhasil dihapus dari master.');
    }

    /**
     * Pesan error API yang ramah untuk pengguna (termasuk error validasi API).
     */
    private function apiErrorMessage(AssetsApiException $e): string
    {
        $message = 'Gagal memproses master aset: '.$e->getMessage();

        if ($e->errors !== []) {
            $message .= ' ('.implode(' ', array_values($e->errors)).')';
        }

        return $message;
    }

    /**
     * Segarkan snapshot aset dari API saat halaman detail dibuka.
     */
    private function formData(Asset $asset, ?Request $request = null): array
    {
        $values = $this->fields->loadAssetValues($asset);

        if ($request?->old('values')) {
            $values = $request->old('values');
        }

        return [
            'asset' => $asset,
            'types' => DeviceType::where('is_active', true)->orderBy('sort_order')->get(),
            'locations' => Location::where('is_active', true)->orderBy('name')->get(),
            'units' => OrganizationUnit::where('is_active', true)->orderBy('name')->get(),
            'options' => $this->inventory->options(),
            'masterAssetType' => $this->inventory->masterAssetType(),
            'dbUsers' => $this->safeUsers(),
            'physicalConditions' => self::CONDITIONS,
            'warrantyStatuses' => self::WARRANTY_STATUSES,
            'groups' => $this->fields->groupsFor('asset', $asset),
            'values' => $values,
        ];
    }

    private function validated(Request $request, ?Asset $asset = null): array
    {
        return $request->validate([
            // Data master (dikirim ke API assets_rs)
            'nama_fixed_asset' => ['required', 'string', 'max:255'],
            'kode' => ['nullable', 'string', 'max:255'],
            'kode_manual' => ['nullable', 'string', 'max:255'],
            'asset_number' => ['nullable', 'string', 'max:255'],
            'po' => ['nullable', 'string', 'max:255'],
            'brand' => ['nullable', 'string', 'max:255'],
            'vendor' => ['nullable', 'string', 'max:255'],
            'asset_type_id' => ['nullable', 'integer'],
            'api_location_id' => ['nullable', 'integer'],
            'status_id' => ['nullable', 'integer'],
            'condition_id' => ['nullable', 'integer'],
            'nilai_awal' => ['nullable', 'numeric', 'min:0'],
            'efektif_mulai' => ['nullable', 'date'],
            'taksiran_umur' => ['nullable', 'integer', 'min:1', 'max:100'],
            'deskripsi' => ['nullable', 'string', 'max:5000'],
            'harus_dicek_fisik' => ['nullable', 'boolean'],

            // Profil PM lokal
            'device_type_id' => ['nullable', 'exists:device_types,id'],
            'hostname' => ['nullable', 'string', 'max:100'],
            'model' => ['nullable', 'string', 'max:120'],
            'serial_number' => ['nullable', 'string', 'max:100'],
            'processor' => ['nullable', 'string', 'max:150'],
            'ram_gb' => ['nullable', 'numeric', 'min:0', 'max:4096'],
            'storage_summary' => ['nullable', 'string', 'max:200'],
            'gpu' => ['nullable', 'string', 'max:150'],
            'operating_system' => ['nullable', 'string', 'max:120'],
            'ip_address' => ['nullable', 'string', 'max:45'],
            'mac_address' => ['nullable', 'string', 'max:17'],
            'current_location_id' => ['nullable', 'exists:locations,id'],
            'current_organization_unit_id' => ['nullable', 'exists:organization_units,id'],
            'purchase_date' => ['nullable', 'date'],
            'warranty_status' => ['required', 'in:'.implode(',', self::WARRANTY_STATUSES)],
            'warranty_until' => ['nullable', 'date'],
            'physical_condition' => ['nullable', 'in:'.implode(',', self::CONDITIONS)],
            'maintenance_interval_days' => ['nullable', 'integer', 'min:1', 'max:3650'],
            'notes' => ['nullable', 'string'],
            'values' => ['nullable', 'array'],
            'photo' => ['nullable', 'image', 'max:4096'],
        ]);
    }

    private function storePhoto(Request $request): ?string
    {
        if (! $request->hasFile('photo')) {
            return null;
        }

        return $request->file('photo')->store('assets', 'public');
    }

    private function safeUsers()
    {
        try {
            return $this->dbUsers->allUsers();
        } catch (\Throwable) {
            return collect();
        }
    }
}
