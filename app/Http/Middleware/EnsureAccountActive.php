<?php

namespace App\Http\Middleware;

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountActive
{
    /** Akun yang dinonaktifkan Admin tidak boleh mengakses layanan apa pun. */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user) {
            $akun = User::query()
                ->whereKey($user->getAuthIdentifier())
                ->first(['aktif', 'alasan_nonaktif']);

            if ($akun && ! (bool) $akun->aktif) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')
                    ->withErrors(['email' => AuthenticatedSessionController::pesanAkunNonaktif($akun->alasan_nonaktif)]);
            }
        }

        return $next($request);
    }
}
