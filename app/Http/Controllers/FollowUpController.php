<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\FollowUpAction;
use App\Models\User;
use Illuminate\Http\Request;

class FollowUpController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->string('search')->toString();
        $status = $request->input('status', 'open');

        $followUps = FollowUpAction::with(['asset.deviceType', 'pic', 'record'])
            ->when($status === 'open', fn ($q) => $q->whereNotIn('status', ['Selesai', 'Dibatalkan']))
            ->when($status === 'late', fn ($q) => $q->whereNotIn('status', ['Selesai', 'Dibatalkan'])->whereDate('target_date', '<', today()))
            ->when(! in_array($status, ['open', 'late'], true), fn ($q) => $q->where('status', $status))
            ->when($request->filled('priority'), fn ($q) => $q->where('priority', $request->input('priority')))
            ->when($search, fn ($q) => $q->where(function ($query) use ($search) {
                $query->where('title', 'like', "%{$search}%")->orWhere('pic_name', 'like', "%{$search}%");
            }))
            ->latest()
            ->paginate((int) $request->input('per_page', 10))
            ->withQueryString();

        return view('follow-ups.index', [
            'followUps' => $followUps,
            'status' => $status,
            'search' => $search,
            'assets' => Asset::orderBy('asset_code')->get(),
            'users' => User::where('is_active', true)->orderBy('name')->get(),
            'statuses' => FollowUpAction::STATUSES,
            'priorities' => FollowUpAction::PRIORITIES,
        ]);
    }

    public function store(Request $request)
    {
        FollowUpAction::create($this->validated($request) + [
            'status' => 'Terbuka',
            'created_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Tindak lanjut berhasil dibuat.');
    }

    public function update(Request $request, FollowUpAction $followUp)
    {
        $data = $this->validated($request);

        if (($data['status'] ?? null) === 'Selesai' && ! $followUp->completed_at) {
            $data['completed_at'] = now();
        }

        $followUp->update($data);

        return back()->with('success', 'Tindak lanjut berhasil diperbarui.');
    }

    public function show(FollowUpAction $followUp)
    {
        $followUp->load(['asset.deviceType', 'pic', 'record', 'repairs.technician', 'repairs.asset']);

        return view('follow-ups.show', [
            'followUp' => $followUp,
            'assets' => Asset::orderBy('asset_code')->get(),
            'technicians' => User::where('is_active', true)->orderBy('name')->get(),
            'repairTypes' => ['Perbaikan', 'Penggantian', 'Upgrade', 'Preventif'],
        ]);
    }

    public function destroy(FollowUpAction $followUp)
    {
        $followUp->delete();

        return back()->with('success', 'Tindak lanjut berhasil dihapus.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'asset_id' => ['nullable', 'exists:assets,id'],
            'maintenance_record_id' => ['nullable', 'exists:maintenance_records,id'],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string'],
            'priority' => ['required', 'in:'.implode(',', FollowUpAction::PRIORITIES)],
            'status' => ['sometimes', 'in:'.implode(',', FollowUpAction::STATUSES)],
            'pic_user_id' => ['nullable', 'exists:users,id'],
            'pic_name' => ['nullable', 'string', 'max:150'],
            'target_date' => ['nullable', 'date'],
            'resolution' => ['nullable', 'string'],
        ]);
    }
}
