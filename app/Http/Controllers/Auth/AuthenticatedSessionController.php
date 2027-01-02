<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthenticatedSessionController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => 'Email atau password tidak sesuai.',
            ]);
        }

        if (! (bool) $user->aktif) {
            throw ValidationException::withMessages([
                'email' => $this->pesanAkunNonaktif($user->alasan_nonaktif),
            ]);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return ($request->user()->isAdmin()
            ? redirect()->route('admin.dashboard')
            : redirect()->intended(route('home')))
            ->with('status', 'Login berhasil. Selamat datang kembali!');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')
            ->with('status', 'Anda berhasil logout.');
    }

    public static function pesanAkunNonaktif(?string $alasan): string
    {
        $alasan = trim((string) $alasan);

        if ($alasan === '') {
            return 'Akun Anda telah dinonaktifkan. Hubungi admin untuk informasi lebih lanjut.';
        }

        return 'Akun Anda telah dinonaktifkan karena melakukan pelanggaran: '.$alasan.'. Hubungi admin untuk informasi lebih lanjut.';
    }
}
