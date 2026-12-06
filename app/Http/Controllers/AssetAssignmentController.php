<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\AssetMovement;
use App\Models\Employee;
use Illuminate\Http\Request;

class AssetAssignmentController extends Controller
{
    public function store(Request $request, Asset $asset)
    {
        $data = $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'assignment_role' => ['required', 'in:PENGGUNA_UTAMA,PIC_UNIT'],
            'start_date' => ['required', 'date'],
            'reason' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
        ]);

        $employee = Employee::with(['organizationUnit', 'location'])->findOrFail($data['employee_id']);

        $asset->assignments()
            ->where('assignment_role', $data['assignment_role'])
            ->where('is_current', true)
            ->update([
                'is_current' => false,
                'status' => 'Berakhir',
                'end_date' => $data['start_date'],
            ]);

        $locationLabel = $employee->location?->label();

        $asset->assignments()->create([
            'employee_id' => $employee->id,
            'assignment_role' => $data['assignment_role'],
            'organization_unit_id' => $employee->organization_unit_id,
            'location_id' => $employee->location_id,
            'room' => $employee->room,
            'employee_name_snapshot' => $employee->full_name,
            'organization_unit_snapshot' => $employee->organizationUnit?->name,
            'location_snapshot' => $locationLabel,
            'start_date' => $data['start_date'],
            'status' => 'Aktif',
            'is_current' => true,
            'reason' => $data['reason'] ?? null,
            'notes' => $data['notes'] ?? null,
            'created_by' => $request->user()->id,
        ]);

        if ($data['assignment_role'] === 'PENGGUNA_UTAMA') {
            $asset->update([
                'current_employee_id' => $employee->id,
                'current_organization_unit_id' => $employee->organization_unit_id,
                'current_location_id' => $employee->location_id ?: $asset->location_id,
                'updated_by' => $request->user()->id,
            ]);
        }

        AssetMovement::create([
            'asset_id' => $asset->id,
            'movement_type' => 'ASSIGN',
            'from_value' => $asset->currentEmployee?->full_name,
            'to_value' => $employee->full_name,
            'moved_at' => now(),
            'reason' => $data['reason'] ?? 'Penugasan '.$data['assignment_role'],
            'moved_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Penugasan aset berhasil disimpan.');
    }

    public function release(Request $request, Asset $asset, AssetAssignment $assignment)
    {
        abort_unless($assignment->asset_id === $asset->id, 404);

        $request->validate([
            'end_date' => ['nullable', 'date'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $assignment->update([
            'is_current' => false,
            'status' => 'Berakhir',
            'end_date' => $request->input('end_date', now()->toDateString()),
            'reason' => $request->input('reason', $assignment->reason),
        ]);

        if ($assignment->assignment_role === 'PENGGUNA_UTAMA') {
            $asset->update([
                'current_employee_id' => null,
                'current_organization_unit_id' => null,
                'updated_by' => $request->user()->id,
            ]);
        }

        AssetMovement::create([
            'asset_id' => $asset->id,
            'movement_type' => 'RELEASE',
            'from_value' => $assignment->employee_name_snapshot,
            'to_value' => null,
            'moved_at' => now(),
            'reason' => $request->input('reason', 'Pelepasan penugasan'),
            'moved_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Penugasan aset berhasil dilepas.');
    }
}
