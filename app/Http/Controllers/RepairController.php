<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\FollowUpAction;
use App\Models\RepairRecord;
use App\Models\User;
use Illuminate\Http\Request;

class RepairController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->string('search')->toString();

        $repairs = RepairRecord::with(['asset.deviceType', 'followUp'])
            ->when($request->filled('asset_id'), fn ($q) => $q->where('asset_id', $request->input('asset_id')))
            ->when($search, fn ($q) => $q->where(function ($query) use ($search) {
                $query->where('component', 'like', "%{$search}%")
                    ->orWhere('vendor', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhereHas('asset', fn ($asset) => $asset->where('asset_code', 'like', "%{$search}%"));
            }))
            ->latest('repair_date')
            ->paginate((int) $request->input('per_page', 10))
            ->withQueryString();

        return view('repairs.index', [
            'repairs' => $repairs,
            'search' => $search,
            'assets' => Asset::orderBy('asset_code')->get(),
            'followUps' => FollowUpAction::whereNotIn('status', ['Selesai', 'Dibatalkan'])
                ->orderBy('title')->get(),
            'technicians' => User::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'asset_id' => ['required', 'exists:assets,id'],
            'follow_up_id' => ['nullable', 'exists:follow_up_actions,id'],
            'repair_date' => ['required', 'date'],
            'repair_type' => ['required', 'in:Perbaikan,Penggantian,Upgrade,Preventif'],
            'component' => ['nullable', 'string', 'max:150'],
            'old_part' => ['nullable', 'string', 'max:150'],
            'new_part' => ['nullable', 'string', 'max:150'],
            'new_part_serial' => ['nullable', 'string', 'max:100'],
            'cost' => ['nullable', 'numeric', 'min:0'],
            'vendor' => ['nullable', 'string', 'max:150'],
            'technician_user_id' => ['nullable', 'exists:users,id'],
            'description' => ['nullable', 'string'],
        ]);

        RepairRecord::create($data + ['created_by' => $request->user()->id]);

        if (! empty($data['follow_up_id'])) {
            FollowUpAction::where('id', $data['follow_up_id'])
                ->whereNotIn('status', ['Selesai', 'Dibatalkan'])
                ->update(['status' => 'Dalam Proses']);
        }

        return back()->with('success', 'Catatan perbaikan berhasil disimpan.');
    }

    public function destroy(RepairRecord $repair)
    {
        $repair->delete();

        return back()->with('success', 'Catatan perbaikan berhasil dihapus.');
    }
}
