<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\AssetMovement;
use App\Services\Integration\DbUserService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AssetAssignmentController extends Controller
{
    public function __construct(private readonly DbUserService $dbUsers) {}

    public function store(Request $request, Asset $asset)
    {
        $data = $request->validate([
            'pic_user_id' => ['required', 'integer'],
            'assignment_role' => ['required', 'in:PENGGUNA_UTAMA,PIC_UNIT'],
            'start_date' => ['required', 'date'],
            'reason' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
        ]);

        $user = $this->dbUsers->find($data['pic_user_id']);

        if (! $user) {
            throw ValidationException::withMessages([
                'pic_user_id' => 'Pengguna tidak ditemukan di db_user.',
            ]);
        }

        $asset->assignments()
            ->where('assignment_role', $data['assignment_role'])
            ->where('is_current', true)
            ->update([
                'is_current' => false,
                'status' => 'Berakhir',
                'end_date' => $data['start_date'],
            ]);

        $asset->assignments()->create([
            'pic_user_id' => $user->id,
            'assignment_role' => $data['assignment_role'],
            'room' => null,
            'pic_name_snapshot' => $user->nama_lengkap,
            'pic_nip_snapshot' => $user->nip,
            'organization_unit_snapshot' => $user->nama_unit,
            'location_snapshot' => $asset->location_label,
            'start_date' => $data['start_date'],
            'status' => 'Aktif',
            'is_current' => true,
            'reason' => $data['reason'] ?? null,
            'notes' => $data['notes'] ?? null,
            'created_by' => $request->user()->id,
        ]);

        if ($data['assignment_role'] === 'PENGGUNA_UTAMA') {
            $asset->update([
                'pic_user_id' => $user->id,
                'pic_name' => $user->nama_lengkap,
                'pic_nip' => $user->nip,
                'unit_name' => $user->nama_unit,
                'updated_by' => $request->user()->id,
            ]);
        }

        AssetMovement::create([
            'asset_id' => $asset->id,
            'movement_type' => 'ASSIGN',
            'from_value' => $asset->getOriginal('pic_name'),
            'to_value' => $user->nama_lengkap,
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
                'pic_user_id' => null,
                'pic_name' => null,
                'pic_nip' => null,
                'unit_name' => null,
                'updated_by' => $request->user()->id,
            ]);
        }

        AssetMovement::create([
            'asset_id' => $asset->id,
            'movement_type' => 'RELEASE',
            'from_value' => $assignment->pic_name_snapshot,
            'to_value' => null,
            'moved_at' => now(),
            'reason' => $request->input('reason', 'Pelepasan penugasan'),
            'moved_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Penugasan aset berhasil dilepas.');
    }
}
