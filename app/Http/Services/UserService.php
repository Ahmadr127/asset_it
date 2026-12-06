<?php

namespace App\Http\Services;

use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\Integration\DbUserService;
use Illuminate\Support\Facades\Hash;

class UserService
{
    public function __construct(
        protected ActivityLogService $activityLogger,
        protected DbUserService $dbUsers,
    ) {}

    public function getUsers(array $filters = [])
    {
        $query = User::with('role');

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }
        if (! empty($filters['date_from'])) {
            $query->where('created_at', '>=', $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $query->where('created_at', '<=', $filters['date_to']);
        }

        // pagination
        $perPage = in_array((int) ($filters['per_page'] ?? 10), [5, 10, 25, 50, 100]) ? (int) ($filters['per_page'] ?? 10) : 10;

        return $query
            ->latest()
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Buat profil akses lokal untuk user db_user terpilih.
     *
     * Kredensial (username/email/password) tetap milik db_user; di sini hanya
     * disimpan role, status aktif, dan tautan `db_user_id`.
     */
    public function createUser(array $data)
    {
        $directoryUser = $this->dbUsers->find($data['db_user_id']);

        if (! $directoryUser) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'db_user_id' => 'Pengguna tidak ditemukan di db_user.',
            ]);
        }

        if (User::withTrashed()->where('db_user_id', $directoryUser->id)->exists()) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'db_user_id' => 'Pengguna ini sudah memiliki akses aplikasi.',
            ]);
        }

        return User::create([
            'db_user_id' => $directoryUser->id,
            'name' => $directoryUser->nama_lengkap,
            'nik' => $directoryUser->nip ?? null,
            'username' => $directoryUser->username,
            'email' => $directoryUser->email,
            // Salinan hash agar login tetap bisa diverifikasi saat db_user down.
            'password' => $directoryUser->password ?? Hash::make(str()->random(32)),
            'role_id' => $data['role_id'],
            'is_active' => (bool) ($data['is_active'] ?? true),
            'must_change_password' => false,
        ]);
    }

    public function updateUser(User $user, array $data)
    {
        $attributes = [
            'role_id' => $data['role_id'],
            'is_active' => (bool) ($data['is_active'] ?? true),
        ];

        // Pindah tautan ke user db_user lain (opsional).
        if (! empty($data['db_user_id']) && (int) $data['db_user_id'] !== (int) $user->db_user_id) {
            $directoryUser = $this->dbUsers->find($data['db_user_id']);

            if (! $directoryUser) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'db_user_id' => 'Pengguna tidak ditemukan di db_user.',
                ]);
            }

            $attributes = array_merge($attributes, [
                'db_user_id' => $directoryUser->id,
                'name' => $directoryUser->nama_lengkap,
                'nik' => $directoryUser->nip ?? null,
                'username' => $directoryUser->username,
                'email' => $directoryUser->email,
                'password' => $directoryUser->password ?? $user->password,
            ]);
        }

        // Simpan snapshot sebelum update untuk log
        $oldData = $user->toArray();
        $oldData['role'] = $user->role?->toArray();

        $user->update($attributes);
        $user->refresh();
        $user->load('role');

        $newData = $user->toArray();
        $newData['role'] = $user->role?->toArray();

        $this->activityLogger->logUpdated($user, $oldData, $newData);

        return $user;
    }

    public function deleteUser(User $user)
    {
        $user->loadMissing('role', 'organizationUnit');
        $this->activityLogger->logDeleted($user);

        return $user->delete();
    }

    /**
     * Pilihan user db_user yang bisa ditautkan (belum punya akses + yang sedang diedit).
     *
     * @return array<int, array{value: int|string, label: string}>
     */
    public function directoryOptions(?User $current = null): array
    {
        try {
            $rows = $this->dbUsers->unlinkedUsers();
        } catch (\Throwable) {
            return [];
        }

        $options = $rows->map(fn ($row) => [
            'value' => (int) $row->id,
            'label' => $row->nama_lengkap
                .($row->nama_unit ? ' — '.$row->nama_unit : '')
                .' ('.$row->username.')',
        ])->all();

        if ($current && $current->db_user_id) {
            array_unshift($options, [
                'value' => (int) $current->db_user_id,
                'label' => $current->name.' ('.$current->username.') — tertaut',
            ]);
        }

        return $options;
    }
}
