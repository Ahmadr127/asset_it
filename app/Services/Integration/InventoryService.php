<?php

namespace App\Services\Integration;

use App\Models\Asset;
use App\Models\MaintenancePlan;
use App\Models\User;
use App\Services\Maintenance\DynamicFieldService;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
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
     * Kunci tipe untuk endpoint /api/assets/tipe/{tipe} di assets_rs.
     */
    public function assetTypeKey(): string
    {
        return (string) config('services.assets_api.asset_type', 'komputer');
    }

    /**
     * Nama tipe aset master yang dikelola aplikasi ini.
     */
    public function assetTypeName(): string
    {
        return (string) config('services.assets_api.asset_type_name', 'F/A PERALATAN KOMPUTER');
    }

    /**
     * Tipe aset master yang dipakai form (id + nama).
     *
     * @return array{id: ?int, name: string}
     */
    public function masterAssetType(): array
    {
        $name = $this->assetTypeName();
        $types = collect($this->options()['assetTypes'] ?? []);
        $type = $types->firstWhere('name', $name) ?? $types->first();

        return [
            'id' => isset($type['id']) ? (int) $type['id'] : null,
            'name' => $type['name'] ?? $name,
        ];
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
            $data = Cache::remember('assets_api.options', now()->addMinutes(10), function () {
                $response = $this->api->options();

                return $response['data'] ?? [];
            });
        } catch (Throwable) {
            $data = [];
        }

        $units = collect();
        $users = collect();

        try {
            $units = Cache::remember('db_user.units', now()->addMinutes(2), fn () => $this->dbUser->units());
        } catch (Throwable) {
            // db_user tidak tersedia; dropdown kosong.
        }

        try {
            $users = Cache::remember('db_user.users', now()->addMinutes(2), fn () => $this->dbUser->allUsers());
        } catch (Throwable) {
            // db_user tidak tersedia; dropdown kosong.
        }

        $types = collect($data['types'] ?? []);
        $scopedTypes = $types
            ->filter(fn ($type) => ($type['name'] ?? null) === $this->assetTypeName())
            ->values();

        return [
            'locations' => collect($data['locations'] ?? []),
            'statuses' => collect($data['statuses'] ?? []),
            'conditions' => collect($data['conditions'] ?? []),
            'vendors' => collect($data['vendors'] ?? []),
            'brands' => collect($data['brands'] ?? []),
            // Form & filter hanya menampilkan tipe yang dikelola aplikasi ini.
            'assetTypes' => $scopedTypes->isNotEmpty() ? $scopedTypes : $types,
            'units' => $units,
            'users' => $users,
        ];
    }

    /**
     * Daftar aset untuk halaman /assets.
     *
     * Filter mengikuti pm-it lama: q, asset_type_id, status_id, condition_id,
     * location_id, pic_user_id, unit_id, date_from, date_to, pic_status.
     *
     * @return array{assets: LengthAwarePaginator, source: string, error: ?string, total: int}
     */
    public function list(array $filters = []): array
    {
        if (! $this->api->isConfigured()) {
            $local = $this->localList($filters);

            return [
                'assets' => $local,
                'source' => 'local',
                'error' => null,
                'total' => $local->total(),
            ];
        }

        try {
            $page = max(1, (int) ($filters['page'] ?? 1));
            $perPage = min(max((int) ($filters['per_page'] ?? 25), 5), 100);

            $params = [
                'q' => $filters['search'] ?? null,
                'status_id' => $filters['status_id'] ?? null,
                'condition_id' => $filters['condition_id'] ?? null,
                'location_id' => $filters['api_location_id'] ?? null,
                'pic_user_id' => $filters['pic_user_id'] ?? null,
                'unit_id' => $filters['unit_id'] ?? null,
                'date_from' => $filters['date_from'] ?? null,
                'date_to' => $filters['date_to'] ?? null,
                'pic_status' => $filters['pic_status'] ?? null,
                'page' => $page,
                'per_page' => $perPage,
            ];

            $response = $this->api->listAssetsByType($this->assetTypeKey(), $params);
            $rows = collect($response['data'] ?? []);
            $meta = $response['meta'] ?? [];

            // Hanya baca profil yang sudah ada; profil dibuat saat aset dibuka/dipakai.
            $profiles = $this->profilesFor($rows->pluck('id')->all());

            // `profilesFor()` mem-key hasilnya dengan external_id, sedangkan
            // `maintenance_plans.asset_id` menunjuk id aset LOKAL. Memakai
            // `$profiles->keys()` di sini membuat peta plan selalu kosong,
            // sehingga status plan di Master Aset tidak pernah terbaca.
            $planMap = $this->plansForProfiles($profiles->pluck('id')->all());

            $items = $rows->map(function (array $row) use ($profiles, $planMap) {
                $profile = $profiles->get((int) $row['id']);
                $obj = $this->viewRow($row, $profile);

                if ($profile && isset($planMap[$profile->id])) {
                    $plan = $planMap[$profile->id];
                    $obj->plan_id = $plan->id;
                    $obj->plan_status = $plan->status;
                    $obj->plan_date = $plan->planned_date?->format('Y-m-d');
                }

                return $obj;
            });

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
            $response = $this->api->listAssetsByType($this->assetTypeKey(), ['page' => 1, 'per_page' => 1]);

            return (int) ($response['meta']['total'] ?? Asset::count());
        } catch (Throwable) {
            return Asset::count();
        }
    }

    /**
     * Ambil SELURUH baris aset yang cocok filter (untuk ekspor), mengikuti
     * pm-it lama: maksimal 100 halaman x 100 baris.
     *
     * @return Collection<int, object>
     */
    public function exportRows(array $filters = []): Collection
    {
        if (! $this->api->isConfigured()) {
            return $this->localList(['per_page' => 100] + $filters)->getCollection();
        }

        $params = [
            'q' => $filters['search'] ?? null,
            'status_id' => $filters['status_id'] ?? null,
            'condition_id' => $filters['condition_id'] ?? null,
            'location_id' => $filters['api_location_id'] ?? null,
            'pic_user_id' => $filters['pic_user_id'] ?? null,
            'unit_id' => $filters['unit_id'] ?? null,
            'date_from' => $filters['date_from'] ?? null,
            'date_to' => $filters['date_to'] ?? null,
            'pic_status' => $filters['pic_status'] ?? null,
        ];

        $rows = collect();
        $page = 1;
        $lastPage = 1;

        do {
            $response = $this->api->listAssetsByType($this->assetTypeKey(), $params + ['page' => $page, 'per_page' => 100]);
            $batch = collect($response['data'] ?? []);

            if ($batch->isEmpty()) {
                break;
            }

            $profiles = $this->profilesFor($batch->pluck('id')->all());
            $rows = $rows->merge($batch->map(
                fn (array $row) => $this->viewRow($row, $profiles->get((int) $row['id']))
            ));

            $lastPage = min((int) ($response['meta']['last_page'] ?? 1), 100);
            $page++;
        } while ($page <= $lastPage);

        return $rows;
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

        $response = $this->api->listAssetsByType($this->assetTypeKey(), [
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
        $this->guardWrites();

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
        $this->guardWrites();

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
        if ($asset->external_id) {
            $this->guardWrites();
        }

        if ($asset->external_id && $this->api->isConfigured()) {
            $this->api->deleteAsset($asset->external_id);
        }

        DB::transaction(function () use ($asset, $user) {
            MaintenancePlan::where('asset_id', $asset->id)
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

    /**
     * Ambil profil PM yang sudah ada untuk sekumpulan external_id (tanpa membuat baru).
     *
     * @param  array<int, int|string>  $externalIds
     * @return Collection<int, Asset>
     */
    private function plansForProfiles(array $profileIds): array
    {
        if (empty($profileIds)) {
            return [];
        }

        $start = now()->startOfMonth();
        $end = now()->endOfMonth();

        $grouped = MaintenancePlan::whereIn('asset_id', $profileIds)
            ->where(function ($q) use ($start, $end) {
                $q->whereBetween('planned_date', [$start->toDateString(), $end->toDateString()])
                    ->orWhere(function ($q2) use ($start, $end) {
                        $q2->whereNull('planned_date')
                            ->whereBetween('created_at', [$start->copy()->startOfDay(), $end->copy()->endOfDay()]);
                    });
            })
            // Plan aktif didahulukan: satu aset boleh punya beberapa plan dalam
            // satu bulan (mis. plan Selesai lalu di-assign lagi). Status yang
            // dipakai UI untuk memilih tombol Assign/Batalkan harus status plan
            // yang aktif, bukan plan pertama yang kebetulan berstatus Selesai.
            ->orderByRaw("case when status in ('".implode("','", MaintenancePlan::ACTIVE_STATUSES)."') then 0 else 1 end")
            ->orderByRaw('planned_date is null desc')
            ->orderBy('id')
            ->get()
            ->groupBy('asset_id');

        $map = [];
        foreach ($grouped as $assetId => $list) {
            $map[(int) $assetId] = $list->first();
        }

        return $map;
    }

    public function profilesFor(array $externalIds): Collection
    {
        $ids = collect($externalIds)->map(fn ($id) => (int) $id)->filter()->unique()->values();

        if ($ids->isEmpty()) {
            return collect();
        }

        return Asset::with('deviceType')
            ->whereIn('external_id', $ids->all())
            ->get()
            ->keyBy(fn (Asset $asset) => (int) $asset->external_id);
    }

    /**
     * Buka profil PM berdasarkan id master API (membuat profil bila belum ada).
     */
    public function openByExternalId(int $externalId, ?int $userId = null): Asset
    {
        $existing = Asset::withTrashed()->where('external_id', $externalId)->first();

        if ($existing && ! $existing->trashed()) {
            return $this->refresh($existing);
        }

        $response = $this->api->getAssetByType($this->assetTypeKey(), $externalId);
        $apiAsset = $response['data'] ?? $response;

        if (! is_array($apiAsset) || ! isset($apiAsset['id'])) {
            throw new AssetsApiException('Aset tidak ditemukan pada API assets_rs.', 404, $apiAsset);
        }

        return $this->ensureProfile($apiAsset, $userId);
    }

    public function ensureProfile(array $apiAsset, ?int $userId = null): Asset
    {
        $externalId = (int) ($apiAsset['id'] ?? 0);

        if ($externalId <= 0) {
            throw new AssetsApiException('Respons API aset tidak memiliki id.', 502, $apiAsset);
        }

        return DB::transaction(function () use ($apiAsset, $externalId, $userId) {
            $asset = Asset::withTrashed()->where('external_id', $externalId)->first();

            // Jenis perangkat PM TIDAK ditebak dari API: master assets_rs tidak
            // memiliki field tersebut. Profil baru dibuat tanpa jenis dan diisi
            // manual oleh admin lewat form aset.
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
                'api_payload' => $apiAsset,
                'updated_by' => $userId,
            ];

            if ($asset) {
                $attributes['deleted_at'] = null;
                $attributes['hostname'] = $asset->hostname ?: $this->truncate($apiAsset['nama_asset'] ?? $code, 100);
                $asset->update($attributes);
            } else {
                $attributes['hostname'] = $this->truncate($apiAsset['nama_asset'] ?? $code, 100);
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
            ->where('asset_type', $this->assetTypeName())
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

        $paginator = $query->paginate((int) ($filters['per_page'] ?? 25))->withQueryString();

        $planMap = $this->plansForProfiles($paginator->pluck('id')->all());

        return $paginator->through(fn (Asset $asset) => $this->localViewRow($asset, $planMap[$asset->id] ?? null));
    }

    public function displayCode(array $apiAsset): string
    {
        return (string) ($apiAsset['kode_manual']
            ?: $apiAsset['kode']
            ?: $apiAsset['asset_number']
            ?: 'RS-'.$apiAsset['id']);
    }

    /**
     * Riwayat serah terima aset dari API assets_rs.
     *
     * @return array{rows: Collection, meta: array, error: ?string}
     */
    public function handovers(int $externalId, array $filters = []): array
    {
        $page = max(1, (int) ($filters['page'] ?? 1));
        $perPage = min(max((int) ($filters['per_page'] ?? 10), 5), 100);

        try {
            $response = $this->api->listHandovers($externalId, ['page' => $page, 'per_page' => $perPage]);
        } catch (Throwable $e) {
            return ['rows' => collect(), 'meta' => [], 'error' => $e->getMessage()];
        }

        return [
            'rows' => collect($response['data']['handovers'] ?? []),
            'meta' => (array) ($response['meta'] ?? []),
            'error' => null,
        ];
    }

    /**
     * Opsi form serah terima: master API (lokasi/kondisi/status) + pengguna db_user.
     *
     * @return array<string, Collection|array>
     */
    public function handoverOptions(): array
    {
        $data = [];

        try {
            $data = $this->api->handoverOptions()['data'] ?? [];
        } catch (Throwable) {
            $data = [];
        }

        $users = collect();

        try {
            $users = Cache::remember('db_user.users', now()->addMinutes(2), fn () => $this->dbUser->allUsers());
        } catch (Throwable) {
            // db_user tidak tersedia; dropdown PIC kosong.
        }

        return [
            'locations' => collect($data['locations'] ?? []),
            'conditions' => collect($data['conditions'] ?? []),
            'statuses' => collect($data['statuses'] ?? []),
            'users' => $users,
        ];
    }

    /**
     * Buat serah terima lewat API lalu segarkan snapshot PIC pada profil lokal.
     *
     * @return array<string, mixed>
     */
    public function createHandover(int $externalId, array $data, $attachment = null): array
    {
        $this->guardWrites();

        if (! $this->api->isConfigured()) {
            throw new AssetsApiException('Integrasi API assets_rs belum dikonfigurasi.', 503);
        }

        $payload = [
            'to_user_id' => $this->nullableInt($data['to_user_id'] ?? null),
            'handover_date' => $this->nullIfBlank($data['handover_date'] ?? null),
            'location_id' => $this->nullableInt($data['location_id'] ?? null),
            'condition_id' => $this->nullableInt($data['condition_id'] ?? null),
            'status_id' => $this->nullableInt($data['status_id'] ?? null),
            'notes' => $this->nullIfBlank($data['notes'] ?? null),
        ];

        $response = $this->api->createHandover($externalId, $payload, $attachment);

        // Snapshot PIC lokal disusul agar daftar/detail langsung konsisten.
        $this->refreshByExternalId($externalId);

        return $response;
    }

    /**
     * Segarkan snapshot profil berdasarkan id master API (best effort).
     */
    public function refreshByExternalId(int $externalId): void
    {
        $profile = Asset::where('external_id', $externalId)->first();

        if (! $profile) {
            return;
        }

        try {
            $this->refresh($profile);
        } catch (Throwable) {
            // Biarkan snapshot terakhir dipakai bila API sedang tidak tersedia.
        }
    }

    /**
     * Unduh lampiran serah terima lewat API (token tidak pernah sampai ke browser).
     *
     * @return array{contents: string, content_type: string, filename: ?string}
     */
    public function handoverAttachment(int|string $handoverId): array
    {
        return $this->api->downloadHandoverAttachment($handoverId);
    }

    /**
     * Segarkan snapshot profil dari API (best effort).
     */
    public function refresh(Asset $asset): Asset
    {
        if (! $asset->external_id || ! $this->api->isConfigured()) {
            return $asset;
        }

        try {
            $response = $this->api->getAssetByType($this->assetTypeKey(), $asset->external_id);
            $apiAsset = $response['data'] ?? $response;

            if (is_array($apiAsset) && isset($apiAsset['id'])) {
                return $this->ensureProfile($apiAsset, $asset->updated_by);
            }
        } catch (Throwable) {
            // Biarkan snapshot terakhir dipakai bila API sedang tidak tersedia.
        }

        return $asset;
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

    private function viewRow(array $apiAsset, ?Asset $profile): object
    {
        $payload = $profile?->api_payload ?? [];

        return (object) [
            'id' => $profile?->id,
            'external_id' => $apiAsset['id'] ?? null,
            'asset_code' => $profile?->asset_code ?? $this->displayCode($apiAsset),
            'kode' => $apiAsset['kode'] ?? null,
            'kode_manual' => $apiAsset['kode_manual'] ?? null,
            'asset_name' => $apiAsset['nama_asset'] ?? $profile?->asset_name,
            'asset_type' => $apiAsset['tipe'] ?? null,
            'asset_type_id' => $apiAsset['asset_type_id'] ?? null,
            'asset_number' => $apiAsset['asset_number'] ?? null,
            'po' => $apiAsset['po'] ?? $profile?->po,
            'hostname' => $profile?->hostname ?: ($apiAsset['nama_asset'] ?? null),
            'device_type_id' => $profile?->device_type_id,
            'device_type_name' => $profile?->deviceType?->name,
            'brand' => $apiAsset['brand'] ?? $profile?->brand,
            'model' => $profile?->model,
            'serial_number' => $apiAsset['serial_number'] ?? $profile?->serial_number,
            'vendor' => $apiAsset['vendor'] ?? $profile?->vendor,
            'pic' => $apiAsset['pic'] ?? null,
            'pic_user_id' => $apiAsset['pic_user_id'] ?? null,
            'pic_name' => $apiAsset['pic_user']['nama_lengkap'] ?? $profile?->pic_name,
            'pic_nip' => $apiAsset['pic_user']['nip'] ?? $profile?->pic_nip,
            'unit_name' => $apiAsset['pic_user']['unit'] ?? $profile?->unit_name,
            'location_label' => $apiAsset['lokasi'] ?? $profile?->location_label,
            'location_id' => $apiAsset['location_id'] ?? null,
            'asset_status' => $apiAsset['status'] ?? $profile?->asset_status,
            'status_id' => $apiAsset['status_id'] ?? null,
            'condition_label' => $apiAsset['kondisi'] ?? $profile?->condition_label,
            'condition_id' => $apiAsset['condition_id'] ?? null,
            'nilai_awal' => $apiAsset['nilai_awal'] ?? $profile?->nilai_awal,
            'efektif_mulai' => $apiAsset['efektif_mulai'] ?? $profile?->efektif_mulai?->format('Y-m-d'),
            'taksiran_umur' => $apiAsset['taksiran_umur'] ?? $profile?->taksiran_umur,
            'umur' => $apiAsset['umur'] ?? null,
            'deskripsi' => $apiAsset['deskripsi'] ?? $profile?->deskripsi,
            'harus_dicek_fisik' => (bool) ($apiAsset['harus_dicek_fisik'] ?? $profile?->harus_dicek_fisik ?? false),
            'handover_terakhir' => $apiAsset['handover_terakhir'] ?? $payload['handover_terakhir'] ?? null,
            'source_updated_at' => $apiAsset['updated_at'] ?? null,
            'current_health_status' => $profile?->current_health_status ?? 'BELUM_DIEVALUASI',
            'next_maintenance_date' => $profile?->next_maintenance_date,
            'plan_id' => null,
            'plan_status' => null,
            'plan_date' => null,
            'has_profile' => $profile !== null,
            'is_api' => true,
        ];
    }

    private function localViewRow(Asset $asset, ?MaintenancePlan $plan = null): object
    {
        return (object) [
            'id' => $asset->id,
            'external_id' => $asset->external_id,
            'asset_code' => $asset->asset_code,
            'kode' => $asset->api_payload['kode'] ?? null,
            'kode_manual' => $asset->api_payload['kode_manual'] ?? $asset->asset_code,
            'asset_name' => $asset->asset_name,
            'asset_type' => $asset->asset_type,
            'asset_type_id' => $asset->api_payload['asset_type_id'] ?? null,
            'asset_number' => $asset->asset_number,
            'po' => $asset->po,
            'hostname' => $asset->hostname,
            'device_type_id' => $asset->device_type_id,
            'device_type_name' => $asset->deviceType?->name,
            'brand' => $asset->brand,
            'model' => $asset->model,
            'serial_number' => $asset->serial_number,
            'vendor' => $asset->vendor,
            'pic' => $asset->pic_name,
            'pic_user_id' => $asset->pic_user_id,
            'pic_name' => $asset->pic_name,
            'pic_nip' => $asset->pic_nip,
            'unit_name' => $asset->unit_name,
            'location_label' => $asset->location_label ?: $asset->currentLocation?->label(),
            'location_id' => $asset->api_payload['location_id'] ?? null,
            'asset_status' => $asset->asset_status,
            'status_id' => $asset->api_payload['status_id'] ?? null,
            'condition_label' => $asset->condition_label ?: $asset->physical_condition,
            'condition_id' => $asset->api_payload['condition_id'] ?? null,
            'nilai_awal' => $asset->nilai_awal,
            'efektif_mulai' => $asset->efektif_mulai?->format('Y-m-d'),
            'taksiran_umur' => $asset->taksiran_umur,
            'umur' => $asset->api_payload['umur'] ?? null,
            'deskripsi' => $asset->deskripsi,
            'harus_dicek_fisik' => (bool) $asset->harus_dicek_fisik,
            'handover_terakhir' => $asset->api_payload['handover_terakhir'] ?? null,
            'source_updated_at' => $asset->source_updated_at,
            'current_health_status' => $asset->current_health_status,
            'next_maintenance_date' => $asset->next_maintenance_date,
            'plan_id' => $plan?->id,
            'plan_status' => $plan?->status,
            'plan_date' => $plan?->planned_date?->format('Y-m-d'),
            'has_profile' => true,
            'is_api' => false,
        ];
    }

    private function applyLocalProfile(Asset $asset, array $data, int $userId): void
    {
        $attributes = [
            // Jenis perangkat PM opsional: master assets_rs tidak menyediakannya.
            'device_type_id' => array_key_exists('device_type_id', $data)
                ? ($data['device_type_id'] ?: null)
                : $asset->device_type_id,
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

    private function guardWrites(): void
    {
        if (! config('services.assets_api.writes_enabled', true)) {
            throw new AssetsApiException(
                'Penulisan ke API assets_rs dinonaktifkan (ASSETS_API_WRITES=false). Aktifkan di .env untuk mengirim perubahan master.',
                403
            );
        }
    }

    private function payload(array $data, ?Asset $asset = null): array
    {
        $snapshot = $asset?->api_payload ?? [];
        $masterTypeId = $this->masterAssetType()['id'];

        $payload = [
            // API assets_rs memakai nama field `nama_fixed_asset`.
            'nama_fixed_asset' => $this->nullIfBlank($data['nama_fixed_asset'] ?? $data['asset_name'] ?? $asset?->asset_name),
            'kode' => $this->nullIfBlank($data['kode'] ?? $snapshot['kode'] ?? null),
            'kode_manual' => $this->nullIfBlank($data['kode_manual'] ?? $asset?->asset_code),
            'asset_number' => $this->nullIfBlank($data['asset_number'] ?? $asset?->asset_number),
            'po' => $this->nullIfBlank($data['po'] ?? $asset?->po),
            'serial_number' => $this->nullIfBlank($data['serial_number'] ?? $asset?->serial_number),
            'brand' => $this->nullIfBlank($data['brand'] ?? $asset?->brand),
            'vendor' => $this->nullIfBlank($data['vendor'] ?? $asset?->vendor),
            // Aplikasi ini hanya menulis aset bertipe F/A PERALATAN KOMPUTER.
            'asset_type_id' => $masterTypeId ?? $this->nullableInt($data['asset_type_id'] ?? $snapshot['asset_type_id'] ?? null),
            'location_id' => $this->nullableInt($data['api_location_id'] ?? $snapshot['location_id'] ?? null),
            'status_id' => $this->nullableInt($data['status_id'] ?? $snapshot['status_id'] ?? null),
            'condition_id' => $this->nullableInt($data['condition_id'] ?? $snapshot['condition_id'] ?? null),
            'nilai_awal' => $this->nullableNumber($data['nilai_awal'] ?? $asset?->nilai_awal),
            'efektif_mulai' => $this->nullIfBlank($data['efektif_mulai'] ?? $asset?->efektif_mulai?->format('Y-m-d')),
            'taksiran_umur' => $this->nullableInt($data['taksiran_umur'] ?? $asset?->taksiran_umur),
            'deskripsi' => $this->nullIfBlank($data['deskripsi'] ?? $asset?->deskripsi),
            'harus_dicek_fisik' => (bool) ($data['harus_dicek_fisik'] ?? $asset?->harus_dicek_fisik ?? false),
        ];

        return $payload;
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
