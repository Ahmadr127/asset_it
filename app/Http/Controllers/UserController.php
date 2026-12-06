<?php

namespace App\Http\Controllers;

use App\Http\Requests\User\Store;
use App\Http\Requests\User\Update;
use App\Http\Services\UserService;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function __construct(protected UserService $userService) {}

    public function index(Request $request)
    {
        $users = $this->userService->getUsers($request->only('search', 'date_from', 'date_to', 'per_page'));

        return view('users.index', compact('users'));
    }

    public function create()
    {
        $roles = Role::where('is_active', true)->orderBy('name')->get();

        return view('users.create', [
            'roles' => $roles,
            'directoryOptions' => $this->userService->directoryOptions(),
        ]);
    }

    public function store(Store $request)
    {
        $this->userService->createUser($request->validated());

        return redirect()->route('users.index')->with('success', 'Akses pengguna berhasil dibuat!');
    }

    public function edit(User $user)
    {
        $roles = Role::where('is_active', true)->orderBy('name')->get();

        return view('users.edit', [
            'user' => $user,
            'roles' => $roles,
            'directoryOptions' => $this->userService->directoryOptions($user),
        ]);
    }

    public function update(Update $request, User $user)
    {
        $this->userService->updateUser($user, $request->validated());

        return redirect()->route('users.index')->with('success', 'Akses pengguna berhasil diperbarui!');
    }

    public function destroy(User $user)
    {
        // Mencegah user menghapus dirinya sendiri
        if ($user->id === auth()->id()) {
            return redirect()->route('users.index')->with('error', 'Tidak dapat menghapus akun sendiri!');
        }

        $this->userService->deleteUser($user);

        return redirect()->route('users.index')->with('success', 'Akses pengguna berhasil dicabut!');
    }
}
