<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    /** Admin tidak dapat didaftarkan lewat registrasi publik; dibuat hanya lewat seeder. */
    public function run(): void
    {
        $email = env('ADMIN_EMAIL', 'admin@askarsa.test');
        $password = env('ADMIN_PASSWORD', 'password');

        $admin = User::firstOrCreate(
            ['email' => $email],
            [
                'name' => 'Administrator ASKARSA',
                'role' => 'admin',
                'aktif' => true,
                'domisili' => 'Purwokerto Utara',
                'email_verified_at' => now(),
                'password' => Hash::make($password),
            ]
        );

        $admin->forceFill(['role' => 'admin', 'aktif' => true])->save();
    }
}
