<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordIsChanged
{
    /**
     * Paksa pengguna mengganti password sebelum mengakses modul lain.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if ($user && $user->must_change_password
            && ! $request->routeIs('profile.*')
            && ! $request->routeIs('logout')) {
            return redirect()->route('profile.index')
                ->with('error', 'Untuk keamanan, Anda wajib mengganti password terlebih dahulu.');
        }

        return $next($request);
    }
}
