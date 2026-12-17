<?php

namespace App\Policies;

use App\Models\Laporan;
use App\Models\User;

class LaporanPolicy
{
    /** Laporan hanya boleh dilihat pelapor (atau admin bila ada). */
    public function view(User $user, Laporan $laporan): bool
    {
        return (int) $laporan->pelapor_id === (int) $user->id
            || (string) ($user->role ?? '') === 'admin';
    }

    /** Bukti laporan mengikuti hak akses detail laporan. */
    public function unduh(User $user, Laporan $laporan): bool
    {
        return $this->view($user, $laporan);
    }

    /** Perubahan status hanya untuk moderator/admin, bukan pelapor. */
    public function updateStatus(User $user, Laporan $laporan): bool
    {
        return (string) ($user->role ?? '') === 'admin';
    }
}
