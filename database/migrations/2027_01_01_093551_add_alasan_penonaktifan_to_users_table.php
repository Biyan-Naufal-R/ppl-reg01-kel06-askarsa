<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->text('alasan_nonaktif')->nullable()->after('aktif');
        });

        Schema::create('akun_status_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('admin_id')->constrained('users')->cascadeOnDelete();
            $table->boolean('status_aktif');
            $table->text('alasan');
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('akun_status_logs');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('alasan_nonaktif');
        });
    }
};
