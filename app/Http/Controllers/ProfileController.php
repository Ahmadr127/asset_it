<?php

namespace App\Http\Controllers;

use App\Services\Integration\DbUserService;
use App\Services\Integration\DirectoryAuthenticator;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ProfileController extends Controller
{
    public function __construct(
        private readonly DirectoryAuthenticator $authenticator,
        private readonly DbUserService $dbUsers,
    ) {}

    /**
     * Display the current user's profile.
     */
    public function index()
    {
        $user = auth()->user()->load('role', 'organizationUnit');
        $directoryUnitName = null;

        if (! $user->organizationUnit && $user->db_user_id && $this->dbUsers->isAvailable()) {
            try {
                $directoryUser = $this->dbUsers->find($user->db_user_id);
                $directoryUnitName = $directoryUser->nama_unit ?? null;
            } catch (\Throwable) {
                $directoryUnitName = null;
            }
        }

        return view('profile.view', compact('user', 'directoryUnitName'));
    }

    /**
     * Ubah password akun yang sedang login (kredensial ditulis ke db_user).
     */
    public function updatePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if (! $this->authenticator->verifyCurrentPassword($request->user(), $data['current_password'])) {
            throw ValidationException::withMessages([
                'current_password' => 'Password saat ini tidak sesuai.',
            ]);
        }

        $this->authenticator->changePassword($request->user(), $data['password']);

        return back()->with('success', 'Password berhasil diubah.');
    }
}
