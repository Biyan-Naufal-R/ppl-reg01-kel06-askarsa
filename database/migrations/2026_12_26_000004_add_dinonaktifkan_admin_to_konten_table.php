<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['profil_jasa', 'lowongans'] as $tabel) {
            if (! Schema::hasColumn($tabel, 'dinonaktifkan_admin')) {
                Schema::table($tabel, function (Blueprint $table) {
                    $table->boolean('dinonaktifkan_admin')->default(false)->index();
                });
            }
        }
    }

    public function down(): void
    {
        foreach (['profil_jasa', 'lowongans'] as $tabel) {
            if (Schema::hasColumn($tabel, 'dinonaktifkan_admin')) {
                Schema::table($tabel, function (Blueprint $table) {
                    $table->dropColumn('dinonaktifkan_admin');
                });
            }
        }
    }
};
