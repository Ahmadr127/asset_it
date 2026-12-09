<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\FollowUpAction;
use App\Models\User;
use App\Services\Integration\DbUserService;
use Illuminate\Http\Request;

class FollowUpController extends Controller
{
    public function __construct(private readonly DbUserService $dbUsers) {}

    public function index(Request $request)
    {
        $search = $request->string('search')->toString();
        $status = $request->input('status', 'open');

        $followUps = FollowUpAction::with(['asset.deviceType', 'record'])
            ->when($status === 'open', fn ($q) => $q->whereNotIn('status', ['Selesai', 'Dibatalkan']))
            ->when($status !== 'open', fn ($q) => $q->where('status', $status))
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
            'pics' => $this->picOptions(),
            'statuses' => FollowUpAction::STATUSES,
            'priorities' => FollowUpAction::PRIORITIES,
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        // Nama PIC disalin dari pilihan agar tetap terbaca walau pegawai
        // tersebut kemudian pindah unit / berubah nama di `db_user`.
        if (! empty($data['pic_user_id']) && empty($data['pic_name'])) {
            $data['pic_name'] = $this->picName($data['pic_user_id']);
        }

        FollowUpAction::create($data + [
            'status' => 'Terbuka',
            'is_auto_generated' => false,
            'created_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Tindak lanjut berhasil dibuat.');
    }

    public function update(Request $request, FollowUpAction $followUp)
    {
        $data = $this->validated($request);

        if (! empty($data['pic_user_id']) && empty($data['pic_name'])) {
            $data['pic_name'] = $this->picName($data['pic_user_id']);
        }

        if (($data['status'] ?? null) === 'Selesai' && ! $followUp->completed_at) {
            $data['completed_at'] = now();
        }

        $followUp->update($data);

        return back()->with('success', 'Tindak lanjut berhasil diperbarui.');
    }

    public function show(FollowUpAction $followUp)
    {
        $followUp->load(['asset.deviceType', 'record', 'repairs.technician', 'repairs.asset']);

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
            // PIC berasal dari `db_user.users`, bukan tabel `users` lokal, jadi
            // tidak divalidasi dengan `exists:users,id`.
            'pic_user_id' => ['nullable', 'integer'],
            'pic_name' => ['nullable', 'string', 'max:150'],
            'resolution' => ['nullable', 'string'],
        ]);
    }

    /**
     * Pilihan PIC untuk dropdown: seluruh pegawai pada `db_user`.
     *
     * @return array<int, array{value: string, label: string}>
     */
    private function picOptions(): array
    {
        try {
            return $this->dbUsers->allUsers()
                ->map(fn ($u) => [
                    'value' => (string) $u->id,
                    'label' => $u->nama_lengkap
                        .(($u->nama_unit ?? null) ? ' — '.$u->nama_unit : '')
                        .(($u->nip ?? null) ? ' ('.$u->nip.')' : ''),
                ])
                ->values()
                ->all();
        } catch (\Throwable) {
            // db_user tidak tersedia: dropdown PIC dikosongkan, pic_name manual
            // tetap bisa dipakai.
            return [];
        }
    }

    private function picName(int|string $id): ?string
    {
        try {
            return $this->dbUsers->find($id)?->nama_lengkap;
        } catch (\Throwable) {
            return null;
        }
    }
}
