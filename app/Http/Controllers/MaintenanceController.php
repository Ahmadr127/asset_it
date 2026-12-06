<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\Asset;
use App\Models\MaintenanceAttachment;
use App\Models\MaintenanceChecklistResult;
use App\Models\MaintenanceRecord;
use App\Models\User;
use App\Services\Maintenance\DynamicFieldService;
use App\Services\Maintenance\MaintenanceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MaintenanceController extends Controller
{
    public const PHYSICAL_CONDITIONS = ['Baik', 'Perhatian', 'Rusak Ringan', 'Rusak Berat'];
    public const CHECKLIST_STATUSES = ['Baik', 'Perlu Perhatian', 'Rusak', 'Tidak Diperiksa'];
    public const FOLLOW_UP_STATUSES = ['Tidak Perlu', 'Perlu Tindak Lanjut', 'Sudah Ditindaklanjuti'];

    public function __construct(
        private readonly MaintenanceService $service,
        private readonly DynamicFieldService $fields,
    ) {}

    public function index(Request $request)
    {
        $search = $request->string('search')->toString();

        $records = MaintenanceRecord::with(['asset.deviceType', 'technician'])
            ->when($search, fn ($q) => $q->where(function ($query) use ($search) {
                $query->where('maintenance_no', 'like', "%{$search}%")
                    ->orWhere('asset_code_snapshot', 'like', "%{$search}%")
                    ->orWhere('employee_name_snapshot', 'like', "%{$search}%");
            }))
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
            'types' => \App\Models\DeviceType::where('is_active', true)->orderBy('sort_order')->get(),
            'statuses' => ['Draft', 'Selesai'],
            'healths' => ['BAIK', 'PERHATIAN', 'KRITIS', 'BELUM_DIEVALUASI'],
        ]);
    }

    public function create(Request $request)
    {
        $asset = null;
        if ($request->filled('asset_id')) {
            $asset = Asset::with(['deviceType', 'currentEmployee', 'currentOrganizationUnit', 'currentLocation'])
                ->findOrFail($request->integer('asset_id'));
        }

        return view('maintenance.create', $this->formData($asset, null, $request));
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
            'asset.deviceType', 'asset.currentEmployee', 'schedule', 'technician', 'approver',
            'checklistResults', 'attachments.uploader', 'followUps',
        ]);

        $values = $this->fields->loadMaintenanceValues($maintenance);
        $groups = $this->fields->groupsFor('maintenance', $maintenance->asset);

        return view('maintenance.show', compact('maintenance', 'values', 'groups'));
    }

    public function edit(MaintenanceRecord $maintenance)
    {
        $maintenance->load(['asset.deviceType', 'checklistResults', 'attachments']);

        return view('maintenance.edit', $this->formData($maintenance->asset, $maintenance, request()));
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

        return view('maintenance.print', [
            'maintenance' => $maintenance,
            'values' => $values,
            'groups' => $groups,
            'institution' => AppSetting::get('institution_name', config('app.name')),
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
            'assets' => Asset::with(['deviceType', 'currentEmployee'])->orderBy('asset_code')->get(),
            'groups' => $asset ? $this->fields->groupsFor('maintenance', $asset) : collect(),
            'values' => $values,
            'checklists' => $asset ? $this->service->checklistDefinitions($asset) : collect(),
            'checklist' => $checklist,
            'technicians' => User::where('is_active', true)->orderBy('name')->get(),
            'physicalConditions' => self::PHYSICAL_CONDITIONS,
            'checklistStatuses' => self::CHECKLIST_STATUSES,
            'followUpStatuses' => self::FOLLOW_UP_STATUSES,
        ];
    }

    private function validated(Request $request, ?MaintenanceRecord $record = null): array
    {
        return $request->validate([
            'asset_id' => ['required', 'exists:assets,id'],
            'maintenance_date' => ['required', 'date'],
            'check_time' => ['nullable', 'date_format:H:i'],
            'technician_user_id' => ['nullable', 'exists:users,id'],
            'status' => ['required', 'in:Draft,Selesai'],
            'physical_condition' => ['nullable', 'in:'.implode(',', self::PHYSICAL_CONDITIONS)],
            'final_condition' => ['nullable', 'in:'.implode(',', self::PHYSICAL_CONDITIONS)],
            'user_complaint' => ['nullable', 'string'],
            'findings' => ['nullable', 'string'],
            'root_cause' => ['nullable', 'string'],
            'actions_taken' => ['nullable', 'string'],
            'recommendation' => ['nullable', 'string'],
            'spare_parts_needed' => ['nullable', 'string'],
            'follow_up_status' => ['nullable', 'string', 'max:40'],
            'follow_up_pic' => ['nullable', 'string', 'max:150'],
            'follow_up_target_date' => ['nullable', 'date'],
            'attachments.*' => ['nullable', 'file', 'max:10240'],
            'attachment_category' => ['nullable', 'string', 'max:40'],
            'values' => ['nullable', 'array'],
            'checklist' => ['nullable', 'array'],
        ]);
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
