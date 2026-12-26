<?php

namespace App\Http\Middleware;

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
            $aktif = User::query()
                ->whereKey($user->getAuthIdentifier())
                ->value('aktif');

            if ($aktif !== null && ! (bool) $aktif) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')
                    ->withErrors(['email' => 'Akun Anda telah dinonaktifkan oleh administrator.']);
            }
        }

        return $next($request);
    }
}
