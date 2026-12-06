<?php

namespace App\Services\Integration;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Pagination\LengthAwarePaginator as Paginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Integrasi master pengguna & unit dari database `db_user` (aplikasi sistem-user).
 *
 * Sumber kebenaran ada di db_user.users dan db_user.units. Tidak ada replika
 * lokal; setelah perubahan, replika user di assets_rs disegarkan (best effort).
 */
class DbUserService
{
    public function __construct(private readonly AssetsApiClient $assetsApi) {}

    public function connection(): ConnectionInterface
    {
        return DB::connection('db_user');
    }

    public function isAvailable(): bool
    {
        if (! (bool) config('services.db_user.enabled', true)) {
            return false;
        }

        try {
            $this->connection()->getPdo();

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    public function units(): Collection
    {
        try {
            return collect($this->connection()->select(
                'select un.id, un.kode_unit, un.nama_unit, un.status_unit,
                        count(u.id)::int as user_count
                   from units un
                   left join users u on u.unit_id = un.id
                  group by un.id, un.kode_unit, un.nama_unit, un.status_unit
                  order by un.nama_unit'
            ));
        } catch (Throwable $e) {
            throw new \RuntimeException('Tidak dapat membaca units dari db_user: '.$e->getMessage(), 0, $e);
        }
    }

    /**
     * Daftar ringkas seluruh user untuk dropdown PIC/filter.
     */
    public function allUsers(): Collection
    {
        try {
            return collect($this->connection()->select(
                'select u.id, u.nama_lengkap, u.nip, u.username, u.email, u.unit_id,
                        un.nama_unit, un.kode_unit
                   from users u
                   left join units un on un.id = u.unit_id
                  order by u.nama_lengkap'
            ));
        } catch (Throwable $e) {
            throw new \RuntimeException('Tidak dapat membaca users dari db_user: '.$e->getMessage(), 0, $e);
        }
    }

    public function list(array $filters = []): LengthAwarePaginator
    {
        $page = max(1, (int) ($filters['page'] ?? 1));
        $perPage = min(max((int) ($filters['per_page'] ?? 15), 5), 100);
        $term = trim((string) ($filters['search'] ?? ''));
        $unitId = $filters['unit_id'] ?? null;

        $where = ['1 = 1'];
        $bindings = [];

        if ($term !== '') {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';
            $where[] = '(u.nama_lengkap ilike ? or u.nip ilike ? or u.username ilike ? or u.email ilike ? or un.nama_unit ilike ?)';
            array_push($bindings, $like, $like, $like, $like, $like);
        }

        if ($unitId !== null && $unitId !== '') {
            $where[] = 'u.unit_id = ?';
            $bindings[] = (int) $unitId;
        }

        $whereSql = implode(' and ', $where);

        try {
            $total = (int) ($this->connection()->selectOne(
                "select count(*)::int as total
                   from users u left join units un on un.id = u.unit_id
                  where {$whereSql}",
                $bindings
            )->total ?? 0);

            $rows = collect($this->connection()->select(
                "select u.id, u.nama_lengkap, u.nip, u.username, u.email, u.unit_id,
                        un.kode_unit, un.nama_unit, un.status_unit,
                        u.created_at, u.updated_at
                   from users u left join units un on un.id = u.unit_id
                  where {$whereSql}
                  order by u.nama_lengkap asc, u.id asc
                  limit ? offset ?",
                [...$bindings, $perPage, ($page - 1) * $perPage]
            ));
        } catch (Throwable $e) {
            throw new \RuntimeException('Tidak dapat membaca users dari db_user: '.$e->getMessage(), 0, $e);
        }

        return new Paginator(
            $rows,
            $total,
            $perPage,
            $page,
            ['path' => route('directory-users.index'), 'query' => request()->query()]
        );
    }

    /**
     * Cari user untuk proses login berdasarkan username atau email.
     *
     * Prioritas diberikan pada username yang sama persis (case-insensitive)
     * agar akun `admin` tidak tertukar dengan email lain.
     */
    public function findForLogin(string $login): ?object
    {
        $login = trim($login);

        if ($login === '') {
            return null;
        }

        try {
            $row = $this->connection()->selectOne(
                'select u.id, u.nama_lengkap, u.nip, u.username, u.email, u.unit_id, u.password,
                        un.nama_unit, un.kode_unit, un.status_unit
                   from users u left join units un on un.id = u.unit_id
                  where lower(u.username) = lower(?) or lower(u.email) = lower(?)
                  order by (lower(u.username) = lower(?)) desc, u.id asc
                  limit 1',
                [$login, $login, $login]
            );
        } catch (Throwable $e) {
            throw new \RuntimeException('Tidak dapat membaca user dari db_user: '.$e->getMessage(), 0, $e);
        }

        return $row ?: null;
    }

    /**
     * Verifikasi password terhadap hash di db_user (sumber kebenaran kredensial).
     */
    public function verifyPassword(object $user, string $password): bool
    {
        $hash = (string) ($user->password ?? '');

        return $hash !== '' && Hash::check($password, $hash);
    }

    /**
     * Ganti password user di db_user.
     */
    public function changePassword(int|string $id, string $password): void
    {
        if (strlen($password) < 8) {
            throw ValidationException::withMessages([
                'password' => 'Password minimal 8 karakter.',
            ]);
        }

        try {
            $this->connection()->table('users')->where('id', $id)->update([
                'password' => Hash::make($password),
                'updated_at' => now(),
            ]);
        } catch (Throwable $e) {
            throw new \RuntimeException('Gagal mengubah password di db_user: '.$e->getMessage(), 0, $e);
        }
    }

    /**
     * Daftar user db_user yang belum punya profil akses lokal.
     *
     * @return Collection<int, object>
     */
    public function unlinkedUsers(): Collection
    {
        $linked = \App\Models\User::withTrashed()
            ->whereNotNull('db_user_id')
            ->pluck('db_user_id')
            ->all();

        try {
            $rows = collect($this->connection()->select(
                'select u.id, u.nama_lengkap, u.nip, u.username, u.email, un.nama_unit
                   from users u left join units un on un.id = u.unit_id
                  order by u.nama_lengkap'
            ));
        } catch (Throwable $e) {
            throw new \RuntimeException('Tidak dapat membaca users dari db_user: '.$e->getMessage(), 0, $e);
        }

        return $rows->reject(fn ($row) => in_array((int) $row->id, array_map('intval', $linked), true))->values();
    }

    public function find(int|string $id): ?object
    {
        try {
            $row = $this->connection()->selectOne(
                'select u.id, u.nama_lengkap, u.nip, u.username, u.email, u.unit_id, u.password,
                        un.kode_unit, un.nama_unit, un.status_unit,
                        u.created_at, u.updated_at
                   from users u left join units un on un.id = u.unit_id
                  where u.id = ?',
                [$id]
            );
        } catch (Throwable $e) {
            throw new \RuntimeException('Tidak dapat membaca user dari db_user: '.$e->getMessage(), 0, $e);
        }

        return $row ?: null;
    }

    public function create(array $data): int
    {
        $this->assertUnique($data);

        if (empty($data['password']) || strlen((string) $data['password']) < 8) {
            throw ValidationException::withMessages([
                'password' => 'Password minimal 8 karakter.',
            ]);
        }

        $input = [
            'nama_lengkap' => trim((string) $data['nama_lengkap']),
            'nip' => $this->nullIfBlank($data['nip'] ?? null),
            'username' => trim((string) $data['username']),
            'email' => trim((string) $data['email']),
            'password' => Hash::make((string) $data['password']),
            'unit_id' => $this->nullIfBlank($data['unit_id'] ?? null),
            'created_at' => now(),
            'updated_at' => now(),
        ];

        try {
            $id = $this->connection()->table('users')->insertGetId($input);
        } catch (Throwable $e) {
            throw new \RuntimeException('Gagal menyimpan user ke db_user: '.$e->getMessage(), 0, $e);
        }

        $this->syncAssetsUsers();
        $this->forgetCaches();

        return (int) $id;
    }

    public function update(int|string $id, array $data): void
    {
        if (! $this->find($id)) {
            throw ValidationException::withMessages([
                'user' => 'Pengguna tidak ditemukan di db_user.',
            ]);
        }

        $this->assertUnique($data, $id);

        $input = [
            'nama_lengkap' => trim((string) $data['nama_lengkap']),
            'nip' => $this->nullIfBlank($data['nip'] ?? null),
            'username' => trim((string) $data['username']),
            'email' => trim((string) $data['email']),
            'unit_id' => $this->nullIfBlank($data['unit_id'] ?? null),
            'updated_at' => now(),
        ];

        if (! empty($data['password'])) {
            if (strlen((string) $data['password']) < 8) {
                throw ValidationException::withMessages([
                    'password' => 'Password minimal 8 karakter.',
                ]);
            }
            $input['password'] = Hash::make((string) $data['password']);
        }

        try {
            $this->connection()->table('users')->where('id', $id)->update($input);
        } catch (Throwable $e) {
            throw new \RuntimeException('Gagal memperbarui user di db_user: '.$e->getMessage(), 0, $e);
        }

        $this->syncAssetsUsers();
        $this->forgetCaches();
    }

    public function delete(int|string $id): object
    {
        $user = $this->find($id);

        if (! $user) {
            throw ValidationException::withMessages([
                'user' => 'Pengguna tidak ditemukan di db_user.',
            ]);
        }

        $used = \App\Models\Asset::where('pic_user_id', $id)->count();

        try {
            $result = $this->assetsApi->listAssets(['pic_user_id' => $id, 'per_page' => 1]);
            $used += (int) ($result['meta']['total'] ?? 0);
        } catch (Throwable) {
            // Bila API tidak bisa dihubungi, tetap pertimbangkan pemakaian lokal.
        }

        if ($used > 0) {
            throw ValidationException::withMessages([
                'user' => 'User masih menjadi PIC aset. Pindahkan PIC lewat serah terima terlebih dahulu.',
            ]);
        }

        try {
            $this->connection()->table('users')->where('id', $id)->delete();
        } catch (Throwable $e) {
            throw new \RuntimeException('Gagal menghapus user dari db_user: '.$e->getMessage(), 0, $e);
        }

        $this->syncAssetsUsers();
        $this->forgetCaches();

        return $user;
    }

    /**
     * Hapus cache dropdown setelah data user/unit berubah.
     */
    private function forgetCaches(): void
    {
        Cache::forget('db_user.units');
        Cache::forget('db_user.users');
    }

    /**
     * Segarkan replika user/unit di assets_rs. Kegagalan tidak membatalkan CRUD.
     *
     * Dinonaktifkan secara default (`ASSETS_API_SYNC_USERS=false`) agar tidak
     * melakukan penulisan ke API produksi tanpa persetujuan admin.
     *
     * @return array{ok: bool, message?: string}
     */
    public function syncAssetsUsers(): array
    {
        if (! config('services.assets_api.sync_users', false)) {
            return ['ok' => true, 'message' => 'Sinkronisasi ke assets_rs dinonaktifkan (ASSETS_API_SYNC_USERS=false).'];
        }

        try {
            $this->assetsApi->syncUsers();

            return ['ok' => true];
        } catch (Throwable $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    public function assertUnique(array $data, int|string|null $excludeId = null): void
    {
        $checks = [
            'username' => 'Username sudah digunakan.',
            'email' => 'Email sudah digunakan.',
            'nip' => 'NIP sudah terdaftar.',
        ];

        foreach ($checks as $field => $message) {
            $value = $this->nullIfBlank($data[$field] ?? null);

            if ($value === null) {
                continue;
            }

            $query = $this->connection()->table('users')->where($field, $value);

            if ($excludeId !== null && $excludeId !== '') {
                $query->where('id', '<>', $excludeId);
            }

            if ($query->exists()) {
                throw ValidationException::withMessages([$field => $message]);
            }
        }

        $unitId = $this->nullIfBlank($data['unit_id'] ?? null);

        if ($unitId !== null && ! $this->connection()->table('units')->where('id', $unitId)->exists()) {
            throw ValidationException::withMessages([
                'unit_id' => 'Unit tidak ditemukan di db_user.',
            ]);
        }
    }

    private function nullIfBlank(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $string = trim((string) $value);

        return $string === '' ? null : $string;
    }
}
