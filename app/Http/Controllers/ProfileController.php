<?php

namespace App\Http\Controllers;

use App\Services\Integration\DirectoryAuthenticator;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ProfileController extends Controller
{
    public function __construct(private readonly DirectoryAuthenticator $authenticator) {}

    /**
     * Display the current user's profile.
     */
    public function index()
    {
        $user = auth()->user()->load('role', 'organizationUnit');

        return view('profile.view', compact('user'));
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
