<?php

namespace App\Services\Maintenance;

use App\Models\AppSetting;
use App\Models\Asset;
use App\Models\AssetMovement;
use App\Models\FollowUpAction;
use App\Models\MaintenanceChecklistDefinition;
use App\Models\MaintenancePlan;
use App\Models\MaintenanceRecord;
use App\Models\NumberSequence;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MaintenanceService
{
    public function __construct(
        private readonly DynamicFieldService $fields,
        private readonly EvaluationService $evaluation,
    ) {}

    public function create(array $data, User $user): MaintenanceRecord
    {
        return DB::transaction(function () use ($data, $user) {
            $asset = Asset::with(['deviceType', 'currentOrganizationUnit', 'currentLocation'])
                ->findOrFail($data['asset_id']);

            // Jenis perangkat PM dipilih pengguna pada form dan disimpan di
            // profil lokal (master `assets_rs` tidak menyediakannya).
            $this->syncDeviceType($asset, $data['device_type_id'] ?? null);

            $record = MaintenanceRecord::create(array_merge(
                $this->snapshot($asset),
                $this->baseAttributes($data, $user),
                [
                    'maintenance_no' => NumberSequence::maintenanceNumber($data['maintenance_date'] ?? null),
                    'status' => $data['status'] ?? 'Draft',
                    'created_by' => $user->id,
                    'updated_by' => $user->id,
                ]
            ));

            $this->fields->saveMaintenanceValues($record, $data['values'] ?? []);
            $this->saveChecklist($record, $asset, $data['checklist'] ?? []);

            if (($data['status'] ?? 'Draft') === 'Selesai') {
                $record->setRelation('asset', $asset);
                $this->complete($record, $user);
            }

            return $record->fresh();
        });
    }

    /**
     * Simpan jenis perangkat PM pada profil aset bila pengguna memilihnya.
     * `has_battery` mengikuti definisi jenis agar grup baterai konsisten.
     */
    private function syncDeviceType(Asset $asset, mixed $deviceTypeId): void
    {
        if ($deviceTypeId === null || $deviceTypeId === '') {
            return;
        }

        $type = \App\Models\DeviceType::find((int) $deviceTypeId);

        if (! $type) {
            return;
        }

        if ((int) $asset->device_type_id === (int) $type->id && (bool) $asset->has_battery === (bool) $type->has_battery) {
            return;
        }

        $asset->update([
            'device_type_id' => $type->id,
            'has_battery' => $type->has_battery,
        ]);

        $asset->setRelation('deviceType', $type);
    }

    public function update(MaintenanceRecord $record, array $data, User $user): MaintenanceRecord
    {
        return DB::transaction(function () use ($record, $data, $user) {
            $asset = Asset::with(['deviceType', 'currentOrganizationUnit', 'currentLocation'])
                ->findOrFail($data['asset_id'] ?? $record->asset_id);

            $previousDeviceType = $asset->device_type_id;

            // Jenis perangkat PM hanya bisa diisi/diubah lewat form maintenance.
            $this->syncDeviceType($asset, $data['device_type_id'] ?? null);

            // Pastikan relasi pada record memakai objek aset terbaru agar
            // grup field & checklist mengikuti jenis yang baru dipilih.
            $record->setRelation('asset', $asset);

            $attributes = $this->baseAttributes($data, $user, $record);
            $attributes['updated_by'] = $user->id;

            $deviceTypeChanged = (int) $previousDeviceType !== (int) $asset->device_type_id;
            $assetChanged = (int) $asset->id !== (int) $record->asset_id;

            if ($assetChanged || $deviceTypeChanged) {
                // Grup field & checklist berbeda per jenis; buang nilai lama agar
                // tidak ada sisa data dari template yang tidak lagi berlaku.
                $attributes = array_merge($attributes, $this->snapshot($asset));
                $record->valueSets()->delete();
                $record->checklistResults()->delete();
            }

            $record->update($attributes);
            $this->fields->saveMaintenanceValues($record, $data['values'] ?? []);
            $this->saveChecklist($record, $asset, $data['checklist'] ?? []);

            if (($data['status'] ?? $record->status) === 'Selesai' && ! $record->completed_at) {
                $this->complete($record, $user);
            } elseif ($record->completed_at) {
                $this->evaluation->evaluate($record);
            }

            return $record->fresh();
        });
    }

    /**
     * Finalisasi record: validasi field wajib, evaluasi, update aset, jadwal, follow-up, approval.
     */
    public function complete(MaintenanceRecord $record, User $user): MaintenanceRecord
    {
        return DB::transaction(function () use ($record, $user) {
            // Idempoten: record yang sudah final tidak diproses ulang. Tanpa guard
            // ini, memanggil ulang endpoint complete (atau simpan ulang record
            // Selesai) akan menggandakan follow-up, AssetMovement, dan plan.
            if ($record->completed_at !== null) {
                return $record->fresh();
            }

            $record->unsetRelation('asset');
            $record->loadMissing(['asset.deviceType', 'valueSets.values']);
            $this->assertRequiredFields($record);

            $result = $this->evaluation->evaluate($record);
            $status = $result['status'];
            $asset = $record->asset;

            $record->update([
                'status' => 'Selesai',
                'completed_at' => $record->completed_at ?? now(),
                'evaluated_status' => $status,
                'approval_status' => $this->approvalStatus($status),
            ]);

            $interval = $this->resolveNextInterval($asset, $status);
            $nextDate = $record->maintenance_date->copy()->addDays($interval);
            $record->update(['next_maintenance_date' => $nextDate->toDateString()]);

            $this->syncPlan($record, $asset, $user);

            $previousHealth = $asset->current_health_status;

            $asset->update([
                'current_health_status' => $status,
                'last_maintenance_date' => $record->maintenance_date->toDateString(),
                'next_maintenance_date' => $nextDate->toDateString(),
                // Kondisi fisik aset hanya diambil dari kondisi fisik record.
                // `final_condition` sudah tidak dipakai di form (data historis
                // tetap disimpan di record, tetapi tidak lagi menimpa master).
                'physical_condition' => $record->physical_condition ?: $asset->physical_condition,
                'updated_by' => $user->id,
            ]);

            // Keputusan tindak lanjut: pilihan teknisi (`follow_up_status`)
            // menang atas hasil evaluasi.
            //   Perlu        → selalu buat follow-up, walau hasilnya BAIK.
            //   Tidak Perlu  → selalu hapus follow-up otomatis record ini.
            //   kosong       → perilaku otomatis lama: hanya untuk hasil
            //                  non-BAIK dan bila Auto Tindak Lanjut aktif.
            $needsFollowUp = $record->follow_up_status === 'Perlu'
                || ($record->follow_up_status !== 'Tidak Perlu'
                    && $status !== EvaluationService::BAIK
                    && AppSetting::get('auto_follow_up', '1') === '1');

            if ($needsFollowUp) {
                $this->maybeCreateFollowUp($record, $asset, $status, $user);
            } else {
                FollowUpAction::where('maintenance_record_id', $record->id)
                    ->where('is_auto_generated', true)
                    ->delete();
            }

            AssetMovement::create([
                'asset_id' => $asset->id,
                'movement_type' => 'MAINTENANCE',
                'from_value' => $previousHealth,
                'to_value' => $status,
                'moved_at' => now(),
                'reason' => 'Hasil maintenance '.$record->maintenance_no,
                'moved_by' => $user->id,
            ]);

            return $record->fresh();
        });
    }

    /**
     * Satukan plan dengan record hasil maintenance (satu sumber kebenaran).
     *
     * Aturan, berurutan:
     *  1. Record yang sudah menunjuk plan (`plan_id`) → plan itu yang ditutup.
     *  2. Ada tepat SATU plan aktif untuk aset → tutup itu. Plan tidak dibatasi
     *     bulan: `created_at` hanyalah waktu plan dibuat, bukan tenggat.
     *  3. Lebih dari satu kandidat (ambigu) → JANGAN menebak dan JANGAN buat
     *     plan baru; record dibiarkan tanpa plan sampai plan ganda dirapikan.
     *  4. Tidak ada kandidat → buat plan `Selesai` dan tautkan ke record.
     *
     * `plan_id` pada record dan `maintenance_record_id` pada plan selalu diisi
     * bersamaan agar kedua arah tautan konsisten.
     */
    private function syncPlan(
        MaintenanceRecord $record,
        Asset $asset,
        User $user,
    ): void {
        $plan = null;

        if ($record->plan_id) {
            $plan = MaintenancePlan::find($record->plan_id);
        }

        if (! $plan) {
            $candidates = MaintenancePlan::query()
                ->where('asset_id', $asset->id)
                ->whereIn('status', MaintenancePlan::ACTIVE_STATUSES)
                ->get();

            if ($candidates->count() === 1) {
                $plan = $candidates->first();
            } elseif ($candidates->count() > 1) {
                // Ambigu: lebih dari satu plan aktif untuk aset ini. Jangan
                // menebak DAN jangan membuat plan baru — plan baru justru
                // menambah baris kembar untuk aset yang sama. Biarkan record
                // tanpa plan; admin membereskan plan gandanya lebih dulu.
                return;
            }
        }

        if (! $plan) {
            // `created_at` dibiarkan apa adanya (waktu plan dibuat). Tanggal
            // realisasi tetap dibaca dari `maintenance_date` record lewat
            // `MaintenancePlan::referenceDate()`.
            $plan = MaintenancePlan::create([
                'asset_id' => $asset->id,
                'status' => 'Selesai',
                'source' => 'MAINTENANCE',
                'maintenance_record_id' => $record->id,
                'notes' => 'Dibuat otomatis dari maintenance '.$record->maintenance_no,
                'created_by' => $user->id,
                'updated_by' => $user->id,
            ]);
        } else {
            $plan->update([
                'status' => 'Selesai',
                'maintenance_record_id' => $record->id,
                'updated_by' => $user->id,
            ]);
        }

        // Jaga tautan arah sebaliknya tetap sinkron.
        if ((int) $record->plan_id !== (int) $plan->id) {
            $record->update(['plan_id' => $plan->id]);
        }
    }

    public function approve(MaintenanceRecord $record, User $user, ?string $notes = null): MaintenanceRecord
    {
        $record->update([
            'approval_status' => 'Disetujui',
            'approved_by' => $user->id,
            'approved_at' => now(),
            'approval_notes' => $notes,
        ]);

        return $record->fresh();
    }

    public function delete(MaintenanceRecord $record): void
    {
        DB::transaction(function () use ($record) {
            foreach ($record->attachments as $attachment) {
                \Illuminate\Support\Facades\Storage::disk('local')->delete($attachment->stored_path);
            }

            $record->delete();
        });
    }

    private function baseAttributes(array $data, User $user, ?MaintenanceRecord $record = null): array
    {
        return [
            'asset_id' => $data['asset_id'] ?? $record?->asset_id,
            'plan_id' => $data['plan_id'] ?? $record?->plan_id,
            'maintenance_date' => $data['maintenance_date'] ?? $record?->maintenance_date?->toDateString(),
            'check_time' => $data['check_time'] ?? null,
            'technician_user_id' => $data['technician_user_id'] ?? $user->id,
            'physical_condition' => $data['physical_condition'] ?? null,
            // `final_condition` sudah tidak ada di form. Nilai lama dipertahankan
            // agar data historis tidak terhapus saat record lama disimpan ulang.
            'final_condition' => $data['final_condition'] ?? $record?->final_condition,
            'user_complaint' => $data['user_complaint'] ?? null,
            'findings' => $data['findings'] ?? null,
            'root_cause' => $data['root_cause'] ?? null,
            'actions_taken' => $data['actions_taken'] ?? null,
            'recommendation' => $data['recommendation'] ?? null,
            'spare_parts_needed' => $data['spare_parts_needed'] ?? null,
            'notes' => $data['notes'] ?? null,
            'follow_up_status' => $data['follow_up_status'] ?? $record?->follow_up_status,
            // PIC tindak lanjut tidak lagi diisi dari form maintenance; dikelola
            // di menu Tindak Lanjut. Nilai lama tetap dipertahankan.
            'follow_up_pic' => $data['follow_up_pic'] ?? $record?->follow_up_pic,
        ];
    }

    private function snapshot(Asset $asset): array
    {
        $location = $asset->currentLocation;

        return [
            'asset_code_snapshot' => $asset->asset_code,
            'hostname_snapshot' => $asset->hostname,
            'device_type_snapshot' => $asset->deviceType?->name,
            'brand_model_snapshot' => trim(($asset->brand ?? '').' '.($asset->model ?? '')) ?: null,
            'pic_name_snapshot' => $asset->pic_name,
            'pic_nip_snapshot' => $asset->pic_nip,
            'organization_unit_snapshot' => $asset->unit_name ?: $asset->currentOrganizationUnit?->name,
            'location_snapshot' => $asset->location_label ?: $location?->label(),
            'room_snapshot' => $location?->room,
        ];
    }

    public function checklistDefinitions(Asset $asset)
    {
        $type = $asset->deviceType;

        return MaintenanceChecklistDefinition::query()
            ->where('is_active', true)
            ->where(function ($query) use ($type) {
                $query->whereNull('device_type_id');
                if ($type) {
                    $query->orWhere('device_type_id', $type->id);
                }
            })
            ->where(function ($query) use ($type) {
                $query->whereNull('category');
                if ($type) {
                    $query->orWhere('category', $type->category);
                }
            })
            ->orderBy('sort_order')
            ->get();
    }

    private function saveChecklist(MaintenanceRecord $record, Asset $asset, array $input): void
    {
        $definitions = $this->checklistDefinitions($asset);
        $keptCodes = [];

        foreach ($definitions as $definition) {
            $row = $input[$definition->code] ?? null;
            if (! is_array($row) || empty($row['status'])) {
                continue;
            }

            $keptCodes[] = $definition->code;
            $record->checklistResults()->updateOrCreate(
                ['checklist_code' => $definition->code],
                [
                    'checklist_definition_id' => $definition->id,
                    'checklist_name' => $definition->name,
                    'status' => $row['status'],
                    'notes' => $row['notes'] ?? null,
                    'sort_order' => $definition->sort_order,
                ]
            );
        }

        $record->checklistResults()
            ->when($keptCodes, fn ($q) => $q->whereNotIn('checklist_code', $keptCodes))
            ->delete();
    }

    private function assertRequiredFields(MaintenanceRecord $record): void
    {
        $groups = $this->fields->groupsFor('maintenance', $record->asset);
        $values = $this->fields->loadMaintenanceValues($record);
        $errors = [];

        foreach ($groups as $group) {
            $rows = $values[$group->code] ?? [];

            if ($group->is_repeatable && count($rows) < (int) $group->min_rows) {
                $errors["values.{$group->code}"] = "{$group->name} minimal {$group->min_rows} baris.";
            }

            if (! $group->is_repeatable && empty($rows)) {
                $rows = [0 => []];
            }

            foreach ($rows as $rowIndex => $row) {
                foreach ($group->fields as $field) {
                    if (! $field->required_on_complete) {
                        continue;
                    }

                    $value = $row[$field->code] ?? null;
                    if ($value === null || $value === '') {
                        $errors["values.{$group->code}.{$rowIndex}.{$field->code}"] =
                            "{$field->label} wajib diisi saat menyelesaikan maintenance.";
                    }
                }
            }
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
    }

    private function approvalStatus(string $status): string
    {
        $mode = AppSetting::get('approval_mode', 'KRITIS');

        return match ($mode) {
            'SEMUA' => 'Menunggu Persetujuan',
            'KRITIS' => $status === EvaluationService::KRITIS ? 'Menunggu Persetujuan' : 'Tidak Diperlukan',
            default => 'Tidak Diperlukan',
        };
    }

    private function resolveNextInterval(Asset $asset, string $status): int
    {
        $default = $asset->effectiveIntervalDays();

        return match ($status) {
            EvaluationService::KRITIS => (int) AppSetting::get('interval_critical_days', 45),
            EvaluationService::PERHATIAN => (int) AppSetting::get('interval_warning_days', 75),
            default => $default,
        };
    }

    /**
     * Buat follow-up otomatis untuk record maintenance.
     *
     * Keputusan perlu/tidaknya sudah diambil pemanggil (`complete()`); method ini
     * hanya menulis record-nya. Prioritas mengikuti hasil evaluasi.
     */
    private function maybeCreateFollowUp(MaintenanceRecord $record, Asset $asset, string $status, User $user): void
    {
        FollowUpAction::create([
            'asset_id' => $asset->id,
            'maintenance_record_id' => $record->id,
            'title' => 'Tindak lanjut '.$record->maintenance_no.' — '.$asset->asset_code,
            'description' => $record->notes ?: ($record->findings ?: 'Ditemukan kondisi '.strtolower($status).' saat maintenance.'),
            'priority' => $status === EvaluationService::KRITIS ? 'Kritis' : 'Sedang',
            'status' => 'Terbuka',
            'pic_name' => $record->follow_up_pic,
            'is_auto_generated' => true,
            'created_by' => $user->id,
        ]);
    }
}
