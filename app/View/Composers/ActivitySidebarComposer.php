<?php

namespace App\View\Composers;

use App\Models\Lamaran;
use App\Models\Pesanan;
use App\Models\ProfilJasa;
use App\Models\User;
use Illuminate\View\View;

class ActivitySidebarComposer
{
    /** Tentukan menu yang tampil tanpa menjalankan query di Blade. */
    public function compose(View $view): void
    {
        $menu = [
            'pesanan' => false,
            'permintaan' => false,
            'lamaran' => false,
            'pelamar' => false,
        ];

        $user = auth()->user();

        if ($user instanceof User) {
            $id = $user->getAuthIdentifier();

            $menu['pesanan'] = Pesanan::query()
                ->where('pelanggan_id', $id)
                ->exists();

            $menu['permintaan'] = ProfilJasa::query()
                    ->where('user_id', $id)
                    ->aktif()
                    ->where('dinonaktifkan_admin', false)
                    ->exists()
                || Pesanan::query()
                    ->where('penyedia_id', $id)
                    ->whereIn('status', [Pesanan::STATUS_MENUNGGU, Pesanan::STATUS_DIPROSES])
                    ->exists();

            $menu['lamaran'] = Lamaran::query()
                ->where('user_id', $id)
                ->whereIn('status', [Lamaran::STATUS_MENUNGGU, Lamaran::STATUS_DIPROSES])
                ->exists();

            $menu['pelamar'] = Lamaran::query()
                ->whereHas('lowongan', fn ($query) => $query->where('user_id', $id))
                ->exists();
        }

        $view->with('sidebarMenu', $menu);
    }
}
