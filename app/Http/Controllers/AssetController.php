<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetMovement;
use App\Models\DeviceType;
use App\Models\Employee;
use App\Models\Location;
use App\Models\NumberSequence;
use App\Models\OrganizationUnit;
use App\Services\Maintenance\DynamicFieldService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AssetController extends Controller
{
    public const STATUSES = ['Aktif', 'Tidak Aktif', 'Dipinjamkan', 'Dalam Perbaikan', 'Dihapuskan'];
    public const CONDITIONS = ['Baik', 'Perhatian', 'Rusak Ringan', 'Rusak Berat'];
    public const WARRANTY_STATUSES = ['Aktif', 'Habis', 'Tidak Diketahui'];

    public function __construct(private readonly DynamicFieldService $fields) {}

    public function index(Request $request)
    {
        $search = $request->string('search')->toString();

        $assets = Asset::with(['deviceType', 'currentEmployee', 'currentLocation', 'currentOrganizationUnit'])
            ->when($search, fn ($q) => $q->where(function ($query) use ($search) {
                $query->where('asset_code', 'like', "%{$search}%")
                    ->orWhere('hostname', 'like', "%{$search}%")
                    ->orWhere('serial_number', 'like', "%{$search}%")
                    ->orWhere('brand', 'like', "%{$search}%")
                    ->orWhere('model', 'like', "%{$search}%");
            }))
            ->when($request->filled('device_type_id'), fn ($q) => $q->where('device_type_id', $request->input('device_type_id')))
            ->when($request->filled('asset_status'), fn ($q) => $q->where('asset_status', $request->input('asset_status')))
            ->when($request->filled('health'), fn ($q) => $q->where('current_health_status', $request->input('health')))
            ->when($request->filled('location_id'), fn ($q) => $q->where('location_id', $request->input('location_id')))
            ->when($request->filled('organization_unit_id'), fn ($q) => $q->where('current_organization_unit_id', $request->input('organization_unit_id')))
            ->when($request->boolean('due'), fn ($q) => $q->whereNotNull('next_maintenance_date')->whereDate('next_maintenance_date', '<=', now()->addDays((int) \App\Models\AppSetting::get('due_soon_days', 14))))
            ->orderBy('asset_code')
            ->paginate((int) $request->input('per_page', 10))
            ->withQueryString();

        return view('assets.index', [
            'assets' => $assets,
            'types' => DeviceType::where('is_active', true)->orderBy('sort_order')->get(),
            'locations' => Location::where('is_active', true)->orderBy('name')->get(),
            'units' => OrganizationUnit::where('is_active', true)->orderBy('name')->get(),
            'search' => $search,
            'statuses' => self::STATUSES,
        ]);
    }

    public function create(Request $request)
    {
        $asset = new Asset([
            'device_type_id' => $request->integer('device_type_id') ?: DeviceType::where('is_active', true)->value('id'),
            'asset_status' => 'Aktif',
            'warranty_status' => 'Tidak Diketahui',
            'has_battery' => false,
        ]);

        return view('assets.create', $this->formData($asset, request()));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $type = DeviceType::findOrFail($data['device_type_id']);
        $data['asset_code'] = ($data['asset_code'] ?? null) ?: $this->generateCode($type);
        $data['hostname'] = ($data['hostname'] ?? null) ?: $data['asset_code'];
        $data['has_battery'] = $request->boolean('has_battery', (bool) $type->has_battery);
        $data['photo_path'] = $this->storePhoto($request);
        $data['created_by'] = $request->user()->id;
        $data['updated_by'] = $request->user()->id;

        $asset = Asset::create($data);
        $this->fields->saveAssetValues($asset, $request->input('values', []));
        $this->syncCurrentOwner($asset, $request);

        return redirect()->route('assets.show', $asset)->with('success', 'Aset berhasil ditambahkan.');
    }

    public function show(Asset $asset)
    {
        $asset->load([
            'deviceType', 'location', 'currentEmployee', 'currentOrganizationUnit', 'currentLocation',
            'storageDevices', 'assignments.employee', 'movements',
            'maintenanceRecords' => fn ($q) => $q->latest('maintenance_date')->limit(10),
            'schedules' => fn ($q) => $q->whereIn('status', ['Terjadwal', 'Dalam Proses'])->orderBy('scheduled_date'),
            'followUps' => fn ($q) => $q->latest(),
            'repairs' => fn ($q) => $q->latest('repair_date'),
        ]);

        $assetValues = $this->fields->loadAssetValues($asset);
        $assetGroups = $this->fields->groupsFor('asset', $asset);

        return view('assets.show', compact('asset', 'assetValues', 'assetGroups'));
    }

    public function edit(Asset $asset)
    {
        return view('assets.edit', $this->formData($asset, request()));
    }

    public function update(Request $request, Asset $asset)
    {
        $data = $this->validated($request, $asset);
        $data['hostname'] = ($data['hostname'] ?? null) ?: ($data['asset_code'] ?? $asset->asset_code);
        $data['has_battery'] = $request->boolean('has_battery', $asset->has_battery);
        $data['updated_by'] = $request->user()->id;

        if ($photo = $this->storePhoto($request)) {
            if ($asset->photo_path) {
                Storage::disk('public')->delete($asset->photo_path);
            }
            $data['photo_path'] = $photo;
        }

        $asset->update($data);
        $this->fields->saveAssetValues($asset, $request->input('values', []));
        $this->syncCurrentOwner($asset, $request);

        return redirect()->route('assets.show', $asset)->with('success', 'Aset berhasil diperbarui.');
    }

    public function destroy(Asset $asset)
    {
        if ($asset->maintenanceRecords()->exists()) {
            return back()->with('error', 'Aset tidak dapat dihapus karena memiliki riwayat maintenance.');
        }

        $asset->delete();

        return redirect()->route('assets.index')->with('success', 'Aset berhasil dihapus.');
    }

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
            'employees' => Employee::where('status', 'Aktif')->orderBy('full_name')->get(),
            'units' => OrganizationUnit::where('is_active', true)->orderBy('name')->get(),
            'statuses' => self::STATUSES,
            'conditions' => self::CONDITIONS,
            'warrantyStatuses' => self::WARRANTY_STATUSES,
            'groups' => $this->fields->groupsFor('asset', $asset),
            'values' => $values,
        ];
    }

    private function validated(Request $request, ?Asset $asset = null): array
    {
        $uniqueCode = 'unique:assets,asset_code'.($asset ? ','.$asset->id : '');
        $uniqueInventory = 'unique:assets,inventory_number'.($asset ? ','.$asset->id : '');

        return $request->validate([
            'asset_code' => ['nullable', 'string', 'max:50', $uniqueCode],
            'inventory_number' => ['nullable', 'string', 'max:60', $uniqueInventory],
            'hostname' => ['nullable', 'string', 'max:100'],
            'device_type_id' => ['required', 'exists:device_types,id'],
            'brand' => ['nullable', 'string', 'max:80'],
            'model' => ['nullable', 'string', 'max:120'],
            'serial_number' => ['nullable', 'string', 'max:100'],
            'processor' => ['nullable', 'string', 'max:150'],
            'ram_gb' => ['nullable', 'numeric', 'min:0', 'max:4096'],
            'storage_summary' => ['nullable', 'string', 'max:200'],
            'gpu' => ['nullable', 'string', 'max:150'],
            'operating_system' => ['nullable', 'string', 'max:120'],
            'ip_address' => ['nullable', 'string', 'max:45'],
            'mac_address' => ['nullable', 'string', 'max:17'],
            'location_id' => ['nullable', 'exists:locations,id'],
            'purchase_date' => ['nullable', 'date'],
            'warranty_status' => ['required', 'in:'.implode(',', self::WARRANTY_STATUSES)],
            'warranty_until' => ['nullable', 'date'],
            'physical_condition' => ['nullable', 'in:'.implode(',', self::CONDITIONS)],
            'asset_status' => ['required', 'in:'.implode(',', self::STATUSES)],
            'maintenance_interval_days' => ['nullable', 'integer', 'min:1', 'max:3650'],
            'notes' => ['nullable', 'string'],
            'photo' => ['nullable', 'image', 'max:4096'],
            'current_employee_id' => ['nullable', 'exists:employees,id'],
            'current_organization_unit_id' => ['nullable', 'exists:organization_units,id'],
            'current_location_id' => ['nullable', 'exists:locations,id'],
        ]);
    }

    private function generateCode(DeviceType $type): string
    {
        $prefix = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $type->code) ?: 'AST', 0, 3));
        $sequence = NumberSequence::next('asset:'.$type->code);

        return sprintf('%s-%04d', $prefix, $sequence);
    }

    private function storePhoto(Request $request): ?string
    {
        if (! $request->hasFile('photo')) {
            return null;
        }

        return $request->file('photo')->store('assets', 'public');
    }

    private function syncCurrentOwner(Asset $asset, Request $request): void
    {
        $employee = $asset->currentEmployee;
        $asset->update([
            'current_organization_unit_id' => $request->input('current_organization_unit_id') ?: $employee?->organization_unit_id,
            'current_location_id' => $request->input('current_location_id') ?: $asset->location_id,
        ]);
    }
}
