<?php

namespace App\Services\Integration;

use App\Models\Asset;
use App\Models\DeviceType;
use App\Models\MaintenanceSchedule;
use App\Models\User;
use App\Services\Maintenance\DynamicFieldService;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Menyatukan master aset dari API assets_rs dengan profil PM lokal.
 *
 * Master (identitas, PIC, lokasi, status) berasal dari API. Tabel `assets`
 * hanya menyimpan profil PM (hostname, spesifikasi, kesehatan, jadwal) yang
 * bertaut lewat `external_id`.
 */
class InventoryService
{
    public function __construct(
        private readonly AssetsApiClient $api,
        private readonly DbUserService $dbUser,
        private readonly DynamicFieldService $fields,
    ) {}

    public function isApiConfigured(): bool
    {
        return $this->api->isConfigured();
    }

    /**
     * Ambil opsi master dari API + unit/user db_user.
     *
     * @return array<string, Collection|array>
     */
    public function options(): array
    {
        $data = [];

        try {
            $response = $this->api->options();
            $data = $response['data'] ?? [];
        } catch (Throwable) {
            $data = [];
        }

        $units = collect();
        $users = collect();

        try {
            $units = $this->dbUser->units();
        } catch (Throwable) {
            // db_user tidak tersedia; dropdown kosong.
        }

        try {
            $users = $this->dbUser->allUsers();
        } catch (Throwable) {
            // db_user tidak tersedia; dropdown kosong.
        }

        return [
            'locations' => collect($data['locations'] ?? []),
            'statuses' => collect($data['statuses'] ?? []),
            'conditions' => collect($data['conditions'] ?? []),
            'vendors' => collect($data['vendors'] ?? []),
            'brands' => collect($data['brands'] ?? []),
            'assetTypes' => collect($data['types'] ?? []),
            'units' => $units,
            'users' => $users,
        ];
    }

    /**
     * Daftar aset untuk halaman /assets.
     *
     * @return array{assets: LengthAwarePaginator, source: string, error: ?string, total: int}
     */
    public function list(array $filters = []): array
    {
        if (! $this->api->isConfigured()) {
            return [
                'assets' => $this->localList($filters),
                'source' => 'local',
                'error' => null,
                'total' => $this->localList($filters)->total(),
            ];
        }

        try {
            $page = max(1, (int) ($filters['page'] ?? 1));
            $perPage = min(max((int) ($filters['per_page'] ?? 10), 5), 100);

            $params = [
                'q' => $filters['search'] ?? null,
                'asset_type_id' => $filters['asset_type_id'] ?? null,
                'status_id' => $filters['status_id'] ?? null,
                'condition_id' => $filters['condition_id'] ?? null,
                'location_id' => $filters['api_location_id'] ?? null,
                'pic_user_id' => $filters['pic_user_id'] ?? null,
                'unit_id' => $filters['unit_id'] ?? null,
                'page' => $page,
                'per_page' => $perPage,
            ];

            $response = $this->api->listAssets($params);
            $rows = collect($response['data'] ?? []);
            $meta = $response['meta'] ?? [];

            $profiles = $this->ensureProfiles($rows->all());

            $items = $rows->map(function (array $row) use ($profiles) {
                $profile = $profiles->get((int) $row['id']);

                return $this->viewRow($row, $profile);
            });

            // Filter lokal hanya berlaku pada baris halaman ini.
            $items = $this->applyLocalFilters($items, $filters)->values();

            $paginator = new LengthAwarePaginator(
                $items,
                (int) ($meta['total'] ?? $items->count()),
                (int) ($meta['per_page'] ?? $perPage),
                (int) ($meta['current_page'] ?? $page),
                ['path' => route('assets.index'), 'query' => request()->query()]
            );

            return [
                'assets' => $paginator,
                'source' => 'api',
                'error' => null,
                'total' => (int) ($meta['total'] ?? 0),
            ];
        } catch (Throwable $e) {
            $local = $this->localList($filters);

            return [
                'assets' => $local,
                'source' => 'local',
                'error' => $e->getMessage(),
                'total' => $local->total(),
            ];
        }
    }

    public function countForDashboard(): int
    {
        if (! $this->api->isConfigured()) {
            return Asset::count();
        }

        try {
            $response = $this->api->listAssets(['page' => 1, 'per_page' => 5]);

            return (int) ($response['meta']['total'] ?? Asset::count());
        } catch (Throwable) {
            return Asset::count();
        }
    }

    /**
     * Cari aset master lewat API dan pastikan profil lokalnya ada.
     */
    public function searchMaster(string $term, int $limit = 20): Collection
    {
        if (! $this->api->isConfigured()) {
            return Asset::query()
                ->when($term !== '', fn ($q) => $q->where('asset_code', 'like', "%{$term}%")->orWhere('hostname', 'like', "%{$term}%"))
                ->orderBy('asset_code')
                ->limit($limit)
                ->get()
                ->map(fn (Asset $asset) => [
                    'id' => $asset->id,
                    'external_id' => $asset->external_id,
                    'asset_code' => $asset->asset_code,
                    'name' => $asset->asset_name ?: $asset->hostname,
                    'pic_name' => $asset->pic_name,
                    'unit_name' => $asset->unit_name,
                ]);
        }

        $response = $this->api->listAssets([
            'q' => $term !== '' ? $term : null,
            'page' => 1,
            'per_page' => min(max($limit, 5), 100),
        ]);

        $rows = collect($response['data'] ?? []);
        $profiles = $this->ensureProfiles($rows->all());

        return $rows->map(function (array $row) use ($profiles) {
            $profile = $profiles->get((int) $row['id']);

            return [
                'id' => $profile?->id,
                'external_id' => $row['id'],
                'asset_code' => $profile?->asset_code ?? $this->displayCode($row),
                'name' => $row['nama_asset'] ?? $profile?->asset_name,
                'pic_name' => $row['pic_user']['nama_lengkap'] ?? $profile?->pic_name,
                'unit_name' => $row['pic_user']['unit'] ?? $profile?->unit_name,
            ];
        });
    }

    public function create(array $data, User $user): Asset
    {
        if (! $this->api->isConfigured()) {
            throw new AssetsApiException('Integrasi API assets_rs belum dikonfigurasi.', 503);
        }

        $response = $this->api->createAsset($this->payload($data));
        $apiAsset = $response['data'] ?? $response;

        $asset = $this->ensureProfile($apiAsset, $user->id);

        $this->applyLocalProfile($asset, $data, $user->id);
        $this->fields->saveAssetValues($asset, $data['values'] ?? []);

        return $asset->fresh();
    }

    public function update(Asset $asset, array $data, User $user): Asset
    {
        if ($asset->external_id && $this->api->isConfigured()) {
            $response = $this->api->updateAsset($asset->external_id, $this->payload($data, $asset));
            $apiAsset = $response['data'] ?? $response;
            $this->ensureProfile($apiAsset, $user->id);
        }

        $this->applyLocalProfile($asset, $data, $user->id);
        $this->fields->saveAssetValues($asset, $data['values'] ?? []);

        return $asset->fresh();
    }

    public function delete(Asset $asset, User $user): void
    {
        if ($asset->external_id && $this->api->isConfigured()) {
            $this->api->deleteAsset($asset->external_id);
        }

        DB::transaction(function () use ($asset, $user) {
            MaintenanceSchedule::where('asset_id', $asset->id)
                ->whereIn('status', ['Terjadwal', 'Dalam Proses', 'Ditunda'])
                ->update([
                    'status' => 'Dibatalkan',
                    'notes' => trim(((string) $asset->notes).' [aset dihapus dari master]'),
                ]);

            $asset->update(['updated_by' => $user->id]);
            $asset->delete();
        });
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return Collection<int, Asset>
     */
    public function ensureProfiles(array $rows): Collection
    {
        $result = collect();

        foreach ($rows as $row) {
            if (! isset($row['id'])) {
                continue;
            }

            $result->put((int) $row['id'], $this->ensureProfile($row, null));
        }

        return $result;
    }

    public function ensureProfile(array $apiAsset, ?int $userId = null): Asset
    {
        $externalId = (int) ($apiAsset['id'] ?? 0);

        if ($externalId <= 0) {
            throw new AssetsApiException('Respons API aset tidak memiliki id.', 502, $apiAsset);
        }

        return DB::transaction(function () use ($apiAsset, $externalId, $userId) {
            $asset = Asset::withTrashed()->where('external_id', $externalId)->first();
            $deviceType = $this->resolveDeviceType($apiAsset, $asset?->device_type_id);

            $code = $this->uniqueCode($this->displayCode($apiAsset), $externalId);

            $attributes = [
                'external_id' => $externalId,
                'asset_code' => $code,
                'asset_name' => $this->truncate($apiAsset['nama_asset'] ?? null, 255),
                'asset_type' => $this->truncate($apiAsset['tipe'] ?? null, 255),
                'asset_number' => $this->truncate($apiAsset['asset_number'] ?? null, 255),
                'po' => $this->truncate($apiAsset['po'] ?? null, 255),
                'serial_number' => $this->truncate($apiAsset['serial_number'] ?? null, 100),
                'brand' => $this->truncate($apiAsset['brand'] ?? null, 80),
                'vendor' => $this->truncate($apiAsset['vendor'] ?? null, 255),
                'nilai_awal' => isset($apiAsset['nilai_awal']) ? (float) $apiAsset['nilai_awal'] : null,
                'efektif_mulai' => $this->dateOrNull($apiAsset['efektif_mulai'] ?? null),
                'taksiran_umur' => isset($apiAsset['taksiran_umur']) ? (int) $apiAsset['taksiran_umur'] : null,
                'deskripsi' => $apiAsset['deskripsi'] ?? null,
                'harus_dicek_fisik' => (bool) ($apiAsset['harus_dicek_fisik'] ?? false),
                'asset_status' => $this->mapStatus($apiAsset['status'] ?? null),
                'physical_condition' => $this->mapCondition($apiAsset['kondisi'] ?? null),
                'pic_user_id' => $apiAsset['pic_user_id'] ?? null,
                'pic_name' => $this->truncate($apiAsset['pic_user']['nama_lengkap'] ?? $apiAsset['pic'] ?? null, 255),
                'pic_nip' => $this->truncate($apiAsset['pic_user']['nip'] ?? null, 50),
                'unit_name' => $this->truncate($apiAsset['pic_user']['unit'] ?? null, 255),
                'location_label' => $this->truncate($apiAsset['lokasi'] ?? null, 255),
                'condition_label' => $this->truncate($apiAsset['kondisi'] ?? null, 100),
                'source_updated_at' => $this->dateTimeOrNull($apiAsset['updated_at'] ?? null),
                'updated_by' => $userId,
            ];

            if ($asset) {
                $attributes['deleted_at'] = null;
                $attributes['hostname'] = $asset->hostname ?: $this->truncate($apiAsset['nama_asset'] ?? $code, 100);
                $asset->update($attributes);
            } else {
                $attributes['hostname'] = $this->truncate($apiAsset['nama_asset'] ?? $code, 100);
                $attributes['device_type_id'] = $deviceType->id;
                $attributes['warranty_status'] = 'Tidak Diketahui';
                $attributes['created_by'] = $userId;
                $asset = Asset::create($attributes);
            }

            return $asset;
        });
    }

    /**
     * @return LengthAwarePaginator
     */
    public function localList(array $filters = [])
    {
        $search = trim((string) ($filters['search'] ?? ''));

        $query = Asset::with(['deviceType', 'currentLocation'])
            ->when($search !== '', fn ($q) => $q->where(function ($query) use ($search) {
                $query->where('asset_code', 'like', "%{$search}%")
                    ->orWhere('hostname', 'like', "%{$search}%")
                    ->orWhere('serial_number', 'like', "%{$search}%")
                    ->orWhere('brand', 'like', "%{$search}%")
                    ->orWhere('model', 'like', "%{$search}%")
                    ->orWhere('pic_name', 'like', "%{$search}%");
            }))
            ->when($filters['device_type_id'] ?? null, fn ($q, $v) => $q->where('device_type_id', $v))
            ->when($filters['asset_status'] ?? null, fn ($q, $v) => $q->where('asset_status', $v))
            ->when($filters['health'] ?? null, fn ($q, $v) => $q->where('current_health_status', $v))
            ->when($filters['due'] ?? null, fn ($q) => $q->whereNotNull('next_maintenance_date')
                ->whereDate('next_maintenance_date', '<=', now()->addDays((int) \App\Models\AppSetting::get('due_soon_days', 14))))
            ->orderBy('asset_code');

        $paginator = $query->paginate((int) ($filters['per_page'] ?? 10))->withQueryString();

        return $paginator->through(fn (Asset $asset) => $this->localViewRow($asset));
    }

    public function displayCode(array $apiAsset): string
    {
        return (string) ($apiAsset['kode_manual']
            ?: $apiAsset['kode']
            ?: $apiAsset['asset_number']
            ?: 'RS-'.$apiAsset['id']);
    }

    private function resolveDeviceType(array $apiAsset, ?int $currentId = null): DeviceType
    {
        if ($currentId && ($existing = DeviceType::find($currentId))) {
            return $existing;
        }

        $text = Str::lower(($apiAsset['tipe'] ?? '').' '.($apiAsset['nama_asset'] ?? ''));

        $code = match (true) {
            str_contains($text, 'laptop'), str_contains($text, 'notebook'), str_contains($text, 'netbook') => 'laptop',
            str_contains($text, 'workstation') => 'workstation',
            str_contains($text, 'printer'), str_contains($text, 'pencetak') => 'printer',
            str_contains($text, 'ups'), str_contains($text, 'uninterruptible') => 'ups',
            str_contains($text, 'scanner'), str_contains($text, 'pemindai') => 'scanner',
            str_contains($text, 'komputer'), str_contains($text, 'desktop'), str_contains($text, 'all in one'), str_contains($text, 'pc') => 'desktop-pc',
            default => 'other',
        };

        return DeviceType::where('code', $code)->first()
            ?: DeviceType::orderBy('sort_order')->firstOrFail();
    }

    private function uniqueCode(string $code, int $externalId): string
    {
        $code = $this->truncate($code, 50) ?: 'RS-'.$externalId;

        $exists = Asset::withTrashed()
            ->where('asset_code', $code)
            ->where(fn ($q) => $q->whereNull('external_id')->orWhere('external_id', '<>', $externalId))
            ->exists();

        if ($exists) {
            $code = $this->truncate($code.'-'.$externalId, 50);
        }

        return $code;
    }

    /**
     * @return LengthAwarePaginator
     */
    private function applyLocalFilters(Collection $items, array $filters): Collection
    {
        if (! empty($filters['device_type_id'])) {
            $items = $items->filter(fn ($row) => (string) $row->device_type_id === (string) $filters['device_type_id']);
        }

        if (! empty($filters['health'])) {
            $items = $items->filter(fn ($row) => $row->current_health_status === $filters['health']);
        }

        if (! empty($filters['due'])) {
            $items = $items->filter(fn ($row) => $row->next_maintenance_date && $row->next_maintenance_date->lte(now()->addDays((int) \App\Models\AppSetting::get('due_soon_days', 14))));
        }

        return $items;
    }

    private function viewRow(array $apiAsset, ?Asset $profile): object
    {
        return (object) [
            'id' => $profile?->id,
            'external_id' => $apiAsset['id'] ?? null,
            'asset_code' => $profile?->asset_code ?? $this->displayCode($apiAsset),
            'asset_name' => $apiAsset['nama_asset'] ?? $profile?->asset_name,
            'hostname' => $profile?->hostname ?: ($apiAsset['nama_asset'] ?? null),
            'device_type_id' => $profile?->device_type_id,
            'device_type_name' => $profile?->deviceType?->name ?? ($apiAsset['tipe'] ?? null),
            'brand' => $apiAsset['brand'] ?? $profile?->brand,
            'model' => $profile?->model,
            'serial_number' => $apiAsset['serial_number'] ?? $profile?->serial_number,
            'pic_name' => $apiAsset['pic_user']['nama_lengkap'] ?? $profile?->pic_name,
            'pic_nip' => $apiAsset['pic_user']['nip'] ?? $profile?->pic_nip,
            'unit_name' => $apiAsset['pic_user']['unit'] ?? $profile?->unit_name,
            'location_label' => $apiAsset['lokasi'] ?? $profile?->location_label,
            'asset_status' => $apiAsset['status'] ?? $profile?->asset_status,
            'condition_label' => $apiAsset['kondisi'] ?? $profile?->condition_label,
            'current_health_status' => $profile?->current_health_status ?? 'BELUM_DIEVALUASI',
            'next_maintenance_date' => $profile?->next_maintenance_date,
            'is_api' => true,
        ];
    }

    private function localViewRow(Asset $asset): object
    {
        return (object) [
            'id' => $asset->id,
            'external_id' => $asset->external_id,
            'asset_code' => $asset->asset_code,
            'asset_name' => $asset->asset_name,
            'hostname' => $asset->hostname,
            'device_type_id' => $asset->device_type_id,
            'device_type_name' => $asset->deviceType?->name,
            'brand' => $asset->brand,
            'model' => $asset->model,
            'serial_number' => $asset->serial_number,
            'pic_name' => $asset->pic_name,
            'pic_nip' => $asset->pic_nip,
            'unit_name' => $asset->unit_name,
            'location_label' => $asset->location_label ?: $asset->currentLocation?->label(),
            'asset_status' => $asset->asset_status,
            'condition_label' => $asset->condition_label ?: $asset->physical_condition,
            'current_health_status' => $asset->current_health_status,
            'next_maintenance_date' => $asset->next_maintenance_date,
            'is_api' => false,
        ];
    }

    private function applyLocalProfile(Asset $asset, array $data, int $userId): void
    {
        $attributes = [
            'device_type_id' => $data['device_type_id'] ?? $asset->device_type_id,
            'hostname' => $this->truncate($data['hostname'] ?? null, 100) ?: $asset->hostname,
            'processor' => $this->truncate($data['processor'] ?? null, 150),
            'ram_gb' => $data['ram_gb'] ?? null,
            'storage_summary' => $this->truncate($data['storage_summary'] ?? null, 200),
            'gpu' => $this->truncate($data['gpu'] ?? null, 150),
            'operating_system' => $this->truncate($data['operating_system'] ?? null, 120),
            'ip_address' => $this->truncate($data['ip_address'] ?? null, 45),
            'mac_address' => $this->truncate($data['mac_address'] ?? null, 17),
            'current_location_id' => $data['current_location_id'] ?? null,
            'current_organization_unit_id' => $data['current_organization_unit_id'] ?? null,
            'location_id' => $data['current_location_id'] ?? $asset->location_id,
            'purchase_date' => $data['purchase_date'] ?? null,
            'warranty_status' => $data['warranty_status'] ?? $asset->warranty_status,
            'warranty_until' => $data['warranty_until'] ?? null,
            'physical_condition' => $data['physical_condition'] ?? $asset->physical_condition,
            'asset_status' => $data['asset_status'] ?? $asset->asset_status,
            'has_battery' => (bool) ($data['has_battery'] ?? $asset->has_battery),
            'maintenance_interval_days' => $data['maintenance_interval_days'] ?? null,
            'notes' => $data['notes'] ?? null,
            'updated_by' => $userId,
        ];

        if (! empty($data['photo_path'])) {
            $attributes['photo_path'] = $data['photo_path'];
        }

        $asset->update($attributes);
    }

    private function payload(array $data, ?Asset $asset = null): array
    {
        return [
            'nama_asset' => $this->nullIfBlank($data['nama_asset'] ?? $asset?->asset_name),
            'kode' => $this->nullIfBlank($data['kode'] ?? null),
            'kode_manual' => $this->nullIfBlank($data['kode_manual'] ?? $data['asset_code'] ?? $asset?->asset_code),
            'asset_number' => $this->nullIfBlank($data['asset_number'] ?? $asset?->asset_number),
            'po' => $this->nullIfBlank($data['po'] ?? $asset?->po),
            'serial_number' => $this->nullIfBlank($data['serial_number'] ?? $asset?->serial_number),
            'brand' => $this->nullIfBlank($data['brand'] ?? $asset?->brand),
            'vendor' => $this->nullIfBlank($data['vendor'] ?? $asset?->vendor),
            'asset_type_id' => $this->nullableInt($data['asset_type_id'] ?? null),
            'location_id' => $this->nullableInt($data['api_location_id'] ?? null),
            'status_id' => $this->nullableInt($data['status_id'] ?? null),
            'condition_id' => $this->nullableInt($data['condition_id'] ?? null),
            'nilai_awal' => $this->nullableNumber($data['nilai_awal'] ?? $asset?->nilai_awal),
            'efektif_mulai' => $this->nullIfBlank($data['efektif_mulai'] ?? $asset?->efektif_mulai?->format('Y-m-d')),
            'taksiran_umur' => $this->nullableInt($data['taksiran_umur'] ?? $asset?->taksiran_umur),
            'deskripsi' => $this->nullIfBlank($data['deskripsi'] ?? $asset?->deskripsi),
            'harus_dicek_fisik' => (bool) ($data['harus_dicek_fisik'] ?? $asset?->harus_dicek_fisik ?? false),
        ];
    }

    private function mapStatus(?string $status): string
    {
        $value = Str::lower((string) $status);

        return match (true) {
            str_contains($value, 'tidak aktif'), str_contains($value, 'nonaktif'), str_contains($value, 'non-aktif') => 'Tidak Aktif',
            str_contains($value, 'pinjam') => 'Dipinjamkan',
            str_contains($value, 'perbaikan'), str_contains($value, 'maintenance'), str_contains($value, 'rusak') => 'Dalam Perbaikan',
            str_contains($value, 'hapus'), str_contains($value, 'disposal') => 'Dihapuskan',
            default => 'Aktif',
        };
    }

    private function mapCondition(?string $condition): ?string
    {
        if ($condition === null || $condition === '') {
            return null;
        }

        $value = Str::lower($condition);

        return match (true) {
            str_contains($value, 'rusak berat') => 'Rusak Berat',
            str_contains($value, 'rusak ringan') => 'Rusak Ringan',
            str_contains($value, 'perhatian') => 'Perhatian',
            default => 'Baik',
        };
    }

    private function truncate(mixed $value, int $length): ?string
    {
        $value = $this->nullIfBlank($value);

        return $value === null ? null : Str::limit($value, $length, '');
    }

    private function nullIfBlank(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $string = trim((string) $value);

        return $string === '' ? null : $string;
    }

    private function nullableInt(mixed $value): ?int
    {
        return $value === null || $value === '' ? null : (int) $value;
    }

    private function nullableNumber(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (float) str_replace(',', '.', (string) $value);
    }

    private function dateOrNull(mixed $value): ?string
    {
        if (empty($value)) {
            return null;
        }

        try {
            return Carbon::parse($value)->toDateString();
        } catch (Throwable) {
            return null;
        }
    }

    private function dateTimeOrNull(mixed $value): ?string
    {
        if (empty($value)) {
            return null;
        }

        try {
            return Carbon::parse($value)->toDateTimeString();
        } catch (Throwable) {
            return null;
        }
    }
}
