<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /** Admin boleh mengubah status akun, tetapi tidak boleh menonaktifkan akunnya sendiri. */
    public function toggleAktif(User $admin, User $target): bool
    {
        return $admin->isAdmin() && (int) $admin->id !== (int) $target->id;
    }
}
