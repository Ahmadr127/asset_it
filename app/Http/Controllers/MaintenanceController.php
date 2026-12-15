<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\Asset;
use App\Models\DeviceType;
use App\Models\MaintenanceAttachment;
use App\Models\MaintenancePlan;
use App\Models\MaintenanceRecord;
use App\Models\User;
use App\Services\Integration\InventoryService;
use App\Services\Maintenance\DynamicFieldService;
use App\Services\Maintenance\MaintenanceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MaintenanceController extends Controller
{

    public const PHYSICAL_CONDITIONS = ['Baik', 'Cukup', 'Rusak Ringan', 'Rusak Berat'];


    public const CHECKLIST_STATUSES = ['Sudah dilakukan', 'Tidak diperlukan', 'Belum dilakukan'];


    public const FOLLOW_UP_STATUSES = ['Perlu', 'Tidak Perlu'];

    public function __construct(
        private readonly MaintenanceService $service,
        private readonly DynamicFieldService $fields,
        private readonly InventoryService $inventory,
    ) {}

    public function index(Request $request)
    {
        $search = $request->string('search')->toString();

    
        $month = (string) $request->input('month', '');
        if ($month !== '' && ! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            $month = '';
        }

        $records = MaintenanceRecord::with(['asset.deviceType', 'technician'])
            ->when($search, fn ($q) => $q->where(function ($query) use ($search) {
                $query->where('maintenance_no', 'like', "%{$search}%")
                    ->orWhere('asset_code_snapshot', 'like', "%{$search}%")
                    ->orWhere('pic_name_snapshot', 'like', "%{$search}%");
            }))
            ->when($month !== '', function ($q) use ($month) {
                $start = \Carbon\Carbon::parse($month.'-01')->startOfMonth();
                $q->whereBetween('maintenance_date', [$start->toDateString(), $start->copy()->endOfMonth()->toDateString()]);
            })
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->when($request->filled('health'), fn ($q) => $q->where('evaluated_status', $request->input('health')))
            ->when($request->filled('device_type_id'), fn ($q) => $q->whereHas('asset', fn ($query) => $query->where('device_type_id', $request->input('device_type_id'))))
            ->latest('maintenance_date')
            ->latest('id')
            ->paginate((int) $request->input('per_page', 10))
            ->withQueryString();

        return view('maintenance.index', [
            'records' => $records,
            'search' => $search,
            'month' => $month,
            'types' => \App\Models\DeviceType::where('is_active', true)->orderBy('sort_order')->get(),
            'statuses' => ['Draft', 'Selesai'],
            'healths' => ['BAIK', 'PERHATIAN', 'KRITIS', 'BELUM_DIEVALUASI'],
        ]);
    }

    public function create(Request $request)
    {
        $asset = null;

        if ($request->filled('asset_id')) {
            $asset = Asset::with(['deviceType', 'currentOrganizationUnit', 'currentLocation'])
                ->findOrFail($request->integer('asset_id'));
        } elseif ($request->filled('external_id')) {
            try {
                $asset = $this->inventory->openByExternalId($request->integer('external_id'), $request->user()?->id);
                $asset->load(['deviceType', 'currentOrganizationUnit', 'currentLocation']);
            } catch (\Throwable $e) {
                return redirect()->route('maintenance.create')
                    ->with('error', 'Aset master tidak dapat dibuka: '.$e->getMessage());
            }
        }

        // Jenis perangkat PM tidak pernah ditebak dari master `assets_rs`.
        // Bila belum diisi, pengguna diarahkan memilih dulu agar field dinamis,
        // checklist, dan threshold yang benar dapat dirender.
        if ($asset && $request->filled('device_type_id')) {
            $this->applyChosenDeviceType($asset, $request->integer('device_type_id'));
        }

        $candidates = collect();
        $query = $request->string('q')->toString();

        if (! $asset) {
            try {
                $candidates = $this->inventory->searchMaster($query, 20);
            } catch (\Throwable $e) {
                $candidates = collect();
            }
        }

        $needsDeviceType = $asset !== null && $asset->device_type_id === null;

        return view('maintenance.create', $this->formData($asset, null, $request) + [
            'candidates' => $candidates,
            'query' => $query,
            'needsDeviceType' => $needsDeviceType,
            'deviceTypes' => DeviceType::where('is_active', true)->orderBy('sort_order')->get(),
            'planId' => $this->resolvePlanId($request, $asset),
        ]);
    }


    private function resolvePlanId(Request $request, ?Asset $asset): ?int
    {
        if ($explicit = $request->integer('plan_id')) {
            return $explicit;
        }

        if (! $asset) {
            return null;
        }

        // Plan tidak dibatasi bulan: `created_at` hanya waktu dibuat. Ambil
        // plan aktif untuk aset ini; kalau lebih dari satu, jangan menebak.
        $candidates = MaintenancePlan::query()
            ->where('asset_id', $asset->id)
            ->whereIn('status', MaintenancePlan::ACTIVE_STATUSES)
            ->limit(2)
            ->pluck('id');

        return $candidates->count() === 1 ? (int) $candidates->first() : null;
    }

    /**
     * Terapkan jenis perangkat pilihan pengguna pada objek aset (belum disimpan).
     * `has_battery` mengikuti definisi jenis agar grup baterai ikut tampil.
     */
    private function applyChosenDeviceType(Asset $asset, int $deviceTypeId): void
    {
        $type = DeviceType::find($deviceTypeId);

        if (! $type) {
            return;
        }

        $asset->device_type_id = $type->id;
        $asset->setRelation('deviceType', $type);
        $asset->has_battery = $type->has_battery;
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $record = $this->service->create($data, $request->user());
        $this->storeAttachments($request, $record);

        return redirect()->route('maintenance.show', $record)
            ->with('success', 'Maintenance '.$record->maintenance_no.' berhasil disimpan.');
    }

    public function show(MaintenanceRecord $maintenance)
    {
        $maintenance->load([
            'asset.deviceType', 'plan', 'technician', 'approver',
            'checklistResults', 'attachments.uploader', 'followUps',
        ]);

        $values = $this->fields->loadMaintenanceValues($maintenance);
        $groups = $this->fields->groupsFor('maintenance', $maintenance->asset);

        return view('maintenance.show', compact('maintenance', 'values', 'groups'));
    }

    public function edit(MaintenanceRecord $maintenance)
    {
        $maintenance->load(['asset.deviceType', 'checklistResults', 'attachments']);

        $asset = $maintenance->asset;

        // Jenis perangkat dapat diubah dari form edit; muat ulang grup field
        // sesuai pilihan sebelum form dirender.
        if ($asset && request()->filled('device_type_id')) {
            $this->applyChosenDeviceType($asset, request()->integer('device_type_id'));
        }

        return view('maintenance.edit', $this->formData($asset, $maintenance, request()));
    }

    public function update(Request $request, MaintenanceRecord $maintenance)
    {
        $data = $this->validated($request, $maintenance);
        $this->service->update($maintenance, $data, $request->user());
        $this->storeAttachments($request, $maintenance);

        return redirect()->route('maintenance.show', $maintenance)
            ->with('success', 'Maintenance berhasil diperbarui.');
    }

    public function complete(Request $request, MaintenanceRecord $maintenance)
    {
        $this->service->complete($maintenance, $request->user());

        return redirect()->route('maintenance.show', $maintenance)
            ->with('success', 'Maintenance diselesaikan dan dievaluasi.');
    }

    public function approve(Request $request, MaintenanceRecord $maintenance)
    {
        $request->validate(['approval_notes' => ['nullable', 'string', 'max:500']]);
        $this->service->approve($maintenance, $request->user(), $request->input('approval_notes'));

        return back()->with('success', 'Maintenance telah disetujui.');
    }

    public function destroy(MaintenanceRecord $maintenance)
    {
        $this->service->delete($maintenance);

        return redirect()->route('maintenance.index')->with('success', 'Maintenance berhasil dihapus.');
    }

    public function upload(Request $request, MaintenanceRecord $maintenance)
    {
        $this->storeAttachments($request, $maintenance);

        return back()->with('success', 'Dokumentasi berhasil diunggah.');
    }

    public function destroyAttachment(MaintenanceRecord $maintenance, MaintenanceAttachment $attachment)
    {
        abort_unless($attachment->maintenance_record_id === $maintenance->id, 404);

        Storage::disk('local')->delete($attachment->stored_path);
        $attachment->delete();

        return back()->with('success', 'Dokumentasi berhasil dihapus.');
    }

    public function print(MaintenanceRecord $maintenance)
    {
        $maintenance->load(['asset.deviceType', 'technician', 'approver', 'checklistResults', 'attachments']);
        $values = $this->fields->loadMaintenanceValues($maintenance);
        $groups = $this->fields->groupsFor('maintenance', $maintenance->asset);

        // Manager IT diambil dari kepala unit kerja (organization unit) aset, jika ada.
        $managerName = $maintenance->approver?->name;
        if (! $managerName && $maintenance->asset?->currentOrganizationUnit?->head) {
            $managerName = $maintenance->asset->currentOrganizationUnit->head->name;
        }
        if (! $managerName && $maintenance->organization_unit_snapshot) {
            $orgUnit = \App\Models\OrganizationUnit::where('name', $maintenance->organization_unit_snapshot)->first();
            $managerName = $orgUnit?->head?->name;
        }

        return view('maintenance.print', [
            'maintenance' => $maintenance,
            'values' => $values,
            'groups' => $groups,
            'institution' => AppSetting::get('institution_name', config('app.name')),
            'managerName' => $managerName,
        ]);
    }

    private function formData(?Asset $asset, ?MaintenanceRecord $record, ?Request $request = null): array
    {
        $values = [];
        $checklist = [];

        if ($record) {
            $values = $this->fields->loadMaintenanceValues($record);
            $checklist = $record->checklistResults->mapWithKeys(fn ($row) => [
                $row->checklist_code => ['status' => $row->status, 'notes' => $row->notes],
            ])->all();
        }

        if ($request?->old('values')) {
            $values = $request->old('values');
        }
        if ($request?->old('checklist')) {
            $checklist = $request->old('checklist');
        }

        return [
            'asset' => $asset,
            'record' => $record,
            'assets' => Asset::with(['deviceType'])->orderBy('asset_code')->get(),
            'groups' => $asset ? $this->fields->groupsFor('maintenance', $asset) : collect(),
            'values' => $values,
            'checklists' => $asset ? $this->service->checklistDefinitions($asset) : collect(),
            'checklist' => $checklist,
            'technicians' => User::where('is_active', true)->orderBy('name')->get(),
            'deviceTypes' => DeviceType::where('is_active', true)->orderBy('sort_order')->get(),
            'physicalConditions' => self::PHYSICAL_CONDITIONS,
            'checklistStatuses' => self::CHECKLIST_STATUSES,
            'followUpStatuses' => self::FOLLOW_UP_STATUSES,
        ];
    }

    private function validated(Request $request, ?MaintenanceRecord $record = null): array
    {
        $data = $request->validate([
            'asset_id' => ['required', 'exists:assets,id'],
            // Jenis perangkat PM wajib dipilih eksplisit: master `assets_rs`
            // tidak menyediakannya dan sistem tidak boleh menebak.
            'device_type_id' => ['required', 'exists:device_types,id'],
            'maintenance_date' => ['required', 'date'],
            'plan_id' => ['nullable', 'exists:maintenance_plans,id'],
            'check_time' => ['nullable', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'technician_user_id' => ['nullable', 'exists:users,id'],
            'status' => ['required', 'in:Draft,Selesai'],
            'physical_condition' => ['nullable', 'in:'.implode(',', self::PHYSICAL_CONDITIONS)],
            'user_complaint' => ['nullable', 'string'],
            'findings' => ['nullable', 'string'],
            'root_cause' => ['nullable', 'string'],
            'actions_taken' => ['nullable', 'string'],
            'recommendation' => ['nullable', 'string'],
            'spare_parts_needed' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
            'follow_up_status' => ['nullable', 'in:'.implode(',', self::FOLLOW_UP_STATUSES)],
            'attachments.*' => ['nullable', 'file', 'max:10240'],
            'attachment_category' => ['nullable', 'string', 'max:40'],
            'values' => ['nullable', 'array'],
            'checklist' => ['nullable', 'array'],
            'checklist.*.status' => ['nullable', 'string', 'in:'.implode(',', self::CHECKLIST_STATUSES)],
            // Catatan wajib diisi bila status Tidak diperlukan / Belum dilakukan.
            'checklist.*.notes' => ['nullable', 'string', 'required_if:checklist.*.status,Tidak diperlukan,Belum dilakukan'],
        ], [
            'checklist.*.notes.required_if' => 'Catatan checklist wajib diisi bila status "Tidak diperlukan" atau "Belum dilakukan".',
        ]);

        return $data;
    }

    private function storeAttachments(Request $request, MaintenanceRecord $record): void
    {
        if (! $request->hasFile('attachments')) {
            return;
        }

        foreach ($request->file('attachments') as $file) {
            $path = $file->store('maintenance/'.$record->id, 'local');

            $record->attachments()->create([
                'category' => $request->input('attachment_category', 'DOKUMEN'),
                'original_name' => $file->getClientOriginalName(),
                'stored_path' => $path,
                'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                'size_bytes' => $file->getSize(),
                'sha256' => hash_file('sha256', $file->getRealPath()),
                'uploaded_by' => $request->user()->id,
            ]);
        }
    }
}
