<?php

namespace App\Services\Integration;

use App\Models\OrganizationUnit;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Throwable;

/**
 * Autentikasi aplikasi memakai kredensial `db_user.users`.
 *
 * Tabel `users` lokal hanya menyimpan profil akses (role, status aktif,
 * penanda keamanan) yang ditautkan lewat `db_user_id`. Password tidak pernah
 * menjadi sumber kebenaran di aplikasi ini.
 */
class DirectoryAuthenticator
{
    public function __construct(private readonly DbUserService $dbUsers) {}

    public function enabled(): bool
    {
        return (bool) config('services.db_user.auth', true);
    }

    /**
     * Coba autentikasi. Mengembalikan array:
     *  - user: ?User (profil akses lokal siap dipakai)
     *  - error: ?string (pesan untuk form login)
     *
     * @return array{user: ?User, error: ?string}
     */
    public function attempt(string $login, string $password): array
    {
        if (! $this->dbUsers->isAvailable()) {
            return $this->fallbackAttempt($login, $password);
        }

        try {
            $directoryUser = $this->dbUsers->findForLogin($login);
        } catch (Throwable $e) {
            return ['user' => null, 'error' => 'Tidak dapat membaca db_user: '.$e->getMessage()];
        }

        if (! $directoryUser) {
            return ['user' => null, 'error' => 'Username/email atau password salah.'];
        }

        if (! $this->dbUsers->verifyPassword($directoryUser, $password)) {
            $this->registerFailedAttempt($directoryUser);

            return ['user' => null, 'error' => 'Username/email atau password salah.'];
        }

        $user = $this->resolveProfile($directoryUser);

        if (! $user) {
            return [
                'user' => null,
                'error' => 'Akun Anda belum memiliki akses ke aplikasi ini. Hubungi Administrator.',
            ];
        }

        if ($user->trashed()) {
            return ['user' => null, 'error' => 'Akses akun ini sudah dicabut. Hubungi Administrator.'];
        }

        if (! $user->is_active) {
            return ['user' => null, 'error' => 'Akun Anda tidak aktif. Hubungi Administrator.'];
        }

        if ($user->isLocked()) {
            return [
                'user' => null,
                'error' => 'Akun terkunci sementara sampai '.$user->locked_until->format('H:i').'. Coba lagi nanti.',
            ];
        }

        // Simpan salinan hash terakhir agar tetap bisa dipakai bila db_user down.
        $this->syncProfileFromDirectory($user, $directoryUser);

        $user->forceFill([
            'failed_attempts' => 0,
            'locked_until' => null,
            'last_login_at' => now(),
        ])->save();

        return ['user' => $user, 'error' => null];
    }

    /**
     * Profil akses untuk user db_user; dibuat otomatis bila diizinkan.
     */
    public function resolveProfile(object $directoryUser): ?User
    {
        $user = User::withTrashed()->where('db_user_id', $directoryUser->id)->first();

        if ($user) {
            return $user;
        }

        // Adopsi akun lama yang username/email-nya sama agar tidak ada duplikat.
        $user = User::withTrashed()
            ->whereNull('db_user_id')
            ->where(function ($query) use ($directoryUser) {
                $query->where('username', $directoryUser->username)
                    ->orWhere('email', $directoryUser->email);
            })
            ->first();

        if ($user) {
            $user->forceFill(['db_user_id' => $directoryUser->id])->save();

            return $user;
        }

        if (! config('services.db_user.auto_provision', false)) {
            return null;
        }

        return $this->provision($directoryUser);
    }

    /**
     * Buat profil akses lokal untuk user db_user memakai role default.
     */
    public function provision(object $directoryUser, ?int $roleId = null, bool $isActive = true): User
    {
        $roleName = (string) config('services.db_user.default_role', 'STAFF');
        $role = $roleId ? Role::find($roleId) : Role::where('name', $roleName)->first();

        if (! $role) {
            throw new \RuntimeException('Role default untuk akun db_user tidak ditemukan: '.$roleName);
        }

        return User::create([
            'db_user_id' => $directoryUser->id,
            'name' => $directoryUser->nama_lengkap,
            'nik' => $directoryUser->nip ?? null,
            'username' => $directoryUser->username,
            'email' => $directoryUser->email,
            'password' => $directoryUser->password ?? Hash::make(str()->random(32)),
            'role_id' => $role->id,
            'organization_unit_id' => $this->resolveOrganizationUnitId($directoryUser),
            'is_active' => $isActive,
            'must_change_password' => false,
        ]);
    }

    /**
     * Sinkronkan identitas & hash password lokal dari db_user.
     */
    public function syncProfileFromDirectory(User $user, object $directoryUser): void
    {
        $attributes = [
            'name' => $directoryUser->nama_lengkap,
            'nik' => $directoryUser->nip ?? null,
            'username' => $directoryUser->username,
            'email' => $directoryUser->email,
        ];

        $organizationUnitId = $this->resolveOrganizationUnitId($directoryUser);
        if ($organizationUnitId !== null) {
            $attributes['organization_unit_id'] = $organizationUnitId;
        }

        if (! empty($directoryUser->password)) {
            $attributes['password'] = $directoryUser->password;
        }

        $user->forceFill($attributes)->save();
    }

    /**
     * Petakan unit db_user ke OrganizationUnit lokal (best effort).
     */
    private function resolveOrganizationUnitId(object $directoryUser): ?int
    {
        $name = trim((string) ($directoryUser->nama_unit ?? ''));
        $code = trim((string) ($directoryUser->kode_unit ?? ''));

        if ($name === '' && $code === '') {
            return null;
        }

        $match = OrganizationUnit::query()
            ->where(function ($q) use ($name, $code) {
                if ($name !== '') {
                    $q->whereRaw('LOWER(name) = LOWER(?)', [$name]);
                }
                if ($code !== '') {
                    $q->orWhereRaw('LOWER(code) = LOWER(?)', [$code]);
                }
            })
            ->first();

        if ($match) {
            return $match->id;
        }

        // Auto-create local unit from db_user source when missing.
        try {
            $type = \App\Models\OrganizationType::where('name', 'unit-kerja')->first() ?? \App\Models\OrganizationType::first();
            if (! $type) {
                return null;
            }

            $created = OrganizationUnit::create([
                'name' => $name !== '' ? $name : $code,
                'code' => $code !== '' ? $code : strtoupper(str()->slug($name, '_')),
                'type_id' => $type->id,
                'is_active' => true,
            ]);

            return $created->id;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Ubah password: tulis ke db_user, lalu simpan salinan hash lokal.
     */
    public function changePassword(User $user, string $newPassword): void
    {
        if (! $user->db_user_id) {
            throw new \RuntimeException('Akun ini tidak tertaut ke db_user sehingga password tidak dapat diubah.');
        }

        $this->dbUsers->changePassword($user->db_user_id, $newPassword);

        $user->forceFill([
            'password' => Hash::make($newPassword),
            'must_change_password' => false,
            'password_changed_at' => now(),
        ])->save();
    }

    /**
     * Verifikasi password saat ini (db_user bila tersedia).
     */
    public function verifyCurrentPassword(User $user, string $password): bool
    {
        if ($user->db_user_id && $this->dbUsers->isAvailable()) {
            try {
                $directoryUser = $this->dbUsers->find($user->db_user_id);

                if ($directoryUser && isset($directoryUser->password)) {
                    return $this->dbUsers->verifyPassword($directoryUser, $password);
                }
            } catch (Throwable) {
                // Lanjut ke salinan hash lokal.
            }
        }

        return Hash::check($password, (string) $user->password);
    }

    /**
     * Fallback bila db_user tidak dapat dihubungi: pakai salinan hash lokal.
     *
     * @return array{user: ?User, error: ?string}
     */
    private function fallbackAttempt(string $login, string $password): array
    {
        $user = User::where('username', $login)->orWhere('email', $login)->first();

        if (! $user || ! Hash::check($password, (string) $user->password)) {
            if ($user) {
                $user->increment('failed_attempts');

                if ($user->failed_attempts >= 5) {
                    $user->forceFill(['locked_until' => now()->addMinutes(15), 'failed_attempts' => 0])->save();
                }
            }

            return ['user' => null, 'error' => 'Username/email atau password salah.'];
        }

        if (! $user->is_active) {
            return ['user' => null, 'error' => 'Akun Anda tidak aktif. Hubungi Administrator.'];
        }

        if ($user->isLocked()) {
            return [
                'user' => null,
                'error' => 'Akun terkunci sementara sampai '.$user->locked_until->format('H:i').'. Coba lagi nanti.',
            ];
        }

        $user->forceFill([
            'failed_attempts' => 0,
            'locked_until' => null,
            'last_login_at' => now(),
        ])->save();

        return ['user' => $user, 'error' => null];
    }

    private function registerFailedAttempt(object $directoryUser): void
    {
        $user = User::where('db_user_id', $directoryUser->id)->first();

        if (! $user) {
            return;
        }

        $user->increment('failed_attempts');

        if ($user->failed_attempts >= 5) {
            $user->forceFill(['locked_until' => now()->addMinutes(15), 'failed_attempts' => 0])->save();
        }
    }
}
