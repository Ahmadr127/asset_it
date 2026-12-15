<?php

namespace App\Http\Controllers;

use App\Services\Integration\DbUserService;
use App\Services\Integration\DirectoryAuthenticator;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class DirectoryUserController extends Controller
{
    public function __construct(
        private readonly DbUserService $dbUsers,
        private readonly DirectoryAuthenticator $authenticator,
    ) {}

    public function index(Request $request)
    {
        $filters = [
            'search' => $request->string('search')->toString(),
            'unit_id' => $request->input('unit_id'),
            'per_page' => (int) $request->input('per_page', 15),
            'page' => (int) $request->input('page', 1),
        ];

        try {
            $users = $this->dbUsers->list($filters);
            $units = $this->dbUsers->units();
            $error = null;
        } catch (Throwable $e) {
            $users = new \Illuminate\Pagination\LengthAwarePaginator(collect(), 0, $filters['per_page'] ?: 15, 1);
            $units = collect();
            $error = $e->getMessage();
        }

        return view('directory-users.index', [
            'users' => $users,
            'units' => $units,
            'error' => $error,
            'search' => $filters['search'],
        ]);
    }

    public function create()
    {
        return view('directory-users.create', $this->formData());
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $this->guardDbUser();

        try {
            $id = $this->dbUsers->create($data);
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        // Bila admin langsung memilih role, buat profil akses lokal agar user
        // dapat login tanpa menunggu provisioning otomatis.
        if (! empty($data['role_id'])) {
            try {
                $dbUser = $this->dbUsers->find($id);
                if ($dbUser) {
                    $this->authenticator->provision($dbUser, (int) $data['role_id']);
                }
            } catch (Throwable $e) {
                session()->flash(
                    'warning',
                    'Data db_user tersimpan, tetapi profil akses lokal gagal dibuat: '.$e->getMessage()
                );
            }
        }

        return redirect()->route('directory-users.show', $id)
            ->with('success', 'Pengguna berhasil ditambahkan ke db_user.');
    }

    public function show(int $directory_user)
    {
        $this->guardDbUser();

        try {
            $user = $this->dbUsers->find($directory_user);
        } catch (Throwable $e) {
            return redirect()->route('directory-users.index')->with('error', $e->getMessage());
        }

        abort_if(! $user, 404);

        $localUser = \App\Models\User::where('db_user_id', $directory_user)->first();
        $roleName = $localUser?->role?->display_name ?: $localUser?->role?->name;

        return view('directory-users.show', compact('user', 'roleName'));
    }

    public function edit(int $directory_user)
    {
        $this->guardDbUser();

        try {
            $user = $this->dbUsers->find($directory_user);
        } catch (Throwable $e) {
            return redirect()->route('directory-users.index')->with('error', $e->getMessage());
        }

        abort_if(! $user, 404);

        return view('directory-users.edit', $this->formData($user));
    }

    public function update(Request $request, int $directory_user)
    {
        $data = $this->validated($request, true);
        $this->guardDbUser();

        try {
            $this->dbUsers->update($directory_user, $data);
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        // Sinkronkan role pada profil lokal (akses aplikasi) bila role dikirim.
        if (! empty($data['role_id'])) {
            $local = \App\Models\User::withTrashed()->where('db_user_id', $directory_user)->first();
            if (! $local) {
                // Provision profil lokal bila belum ada, agar role bisa disimpan.
                try {
                    $dbUser = $this->dbUsers->find($directory_user);
                    if ($dbUser) {
                        $local = $this->authenticator->provision($dbUser, (int) $data['role_id']);
                    }
                } catch (Throwable $e) {
                    session()->flash(
                        'warning',
                        'Data db_user tersimpan, tetapi profil akses lokal gagal disinkronkan: '.$e->getMessage()
                    );
                }
            }
            if ($local) {
                if (method_exists($local, 'trashed') && $local->trashed()) {
                    $local->restore();
                }
                $local->update(['role_id' => $data['role_id']]);
            }
        }

        return redirect()->route('directory-users.show', $directory_user)
            ->with('success', 'Pengguna berhasil diperbarui.');
    }

    public function destroy(int $directory_user)
    {
        $this->guardDbUser();

        if ((int) auth()->user()?->db_user_id === $directory_user) {
            return back()->with('error', 'Tidak dapat menghapus akun sendiri.');
        }

        try {
            $this->dbUsers->delete($directory_user);
        } catch (ValidationException $e) {
            return back()->with('error', $e->validator->errors()->first());
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        // Cabut akses lokal agar profil yatim tidak bisa dipakai sebagai
        // fallback login saat db_user tidak tersedia.
        try {
            \App\Models\User::where('db_user_id', $directory_user)->first()?->delete();
        } catch (Throwable) {
            // Penghapusan db_user sudah berhasil; kegagalan lokal tidak fatal.
        }

        return redirect()->route('directory-users.index')
            ->with('success', 'Pengguna berhasil dihapus.');
    }

    public function sync()
    {
        $this->guardDbUser();
        $result = $this->dbUsers->syncAssetsUsers();

        return back()->with(
            $result['ok'] ? 'success' : 'error',
            $result['ok']
                ? 'Data pengguna berhasil disinkronkan ke assets_rs.'
                : 'Sinkronisasi gagal: '.($result['message'] ?? 'tidak diketahui')
        );
    }

    private function formData(?object $user = null): array
    {
        try {
            $units = $this->dbUsers->units();
            $error = null;
        } catch (Throwable $e) {
            $units = collect();
            $error = $e->getMessage();
        }

        $roles = \App\Models\Role::where('is_active', true)->orderBy('display_name')->get();
        $currentRole = null;
        if ($user) {
            $local = \App\Models\User::where('db_user_id', $user->id)->first();
            $currentRole = $local?->role_id;
        }

        return [
            'user' => $user,
            'units' => $units,
            'roles' => $roles,
            'currentRole' => $currentRole,
            'error' => $error,
        ];
    }

    private function validated(Request $request, bool $isUpdate = false): array
    {
        return $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'nip' => ['nullable', 'string', 'max:50'],
            'username' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150'],
            'unit_id' => ['nullable', 'integer'],
            'role_id' => ['nullable', 'integer', Rule::exists('roles', 'id')],
            'password' => [$isUpdate ? 'nullable' : 'required', 'string', 'min:6', 'confirmed'],
        ]);
    }

    private function guardDbUser(): void
    {
        if (! $this->dbUsers->isAvailable()) {
            abort(503, 'Koneksi db_user tidak tersedia. Periksa konfigurasi DB_USER_* pada .env.');
        }
    }
}
