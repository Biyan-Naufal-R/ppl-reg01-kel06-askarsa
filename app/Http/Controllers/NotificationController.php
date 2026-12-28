<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    /** Daftar notifikasi milik akun yang sedang login saja. */
    public function index(Request $request): View
    {
        $notifications = $request->user()
            ->notifications()
            ->latest()
            ->paginate(10);

        return view('dashboard.notifications', compact('notifications'));
    }

    /** Buka notifikasi milik sendiri, tandai dibaca, lalu arahkan ke detail terkait. */
    public function buka(Request $request, string $notification): RedirectResponse
    {
        $notifikasi = $request->user()
            ->notifications()
            ->where('id', $notification)
            ->firstOrFail();

        if ($notifikasi->read_at === null) {
            $notifikasi->markAsRead();
        }

        // Terima hanya path internal dari payload notifikasi. Dengan membuang
        // host/skema lama, redirect tetap aman walaupun alamat aplikasi berubah.
        $path = parse_url((string) ($notifikasi->data['url'] ?? ''), PHP_URL_PATH);
        $target = is_string($path) && $path !== ''
            ? url($path)
            : route('dashboard.notifications');

        return redirect()->to($target);
    }

    public function tandaiDibaca(Request $request, string $notification): RedirectResponse
    {
        $notifikasi = $request->user()
            ->notifications()
            ->where('id', $notification)
            ->firstOrFail();

        if ($notifikasi->read_at === null) {
            $notifikasi->markAsRead();
        }

        return back()->with('status', 'Notifikasi ditandai sudah dibaca.');
    }

    public function tandaiSemuaDibaca(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('status', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
