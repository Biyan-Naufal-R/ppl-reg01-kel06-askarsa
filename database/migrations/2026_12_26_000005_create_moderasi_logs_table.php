<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('moderasi_logs', function (Blueprint $table) {
            $table->id();
            $table->string('objek_type', 40);
            $table->unsignedBigInteger('objek_id');
            $table->string('aksi', 30);
            $table->text('alasan');
            $table->foreignId('admin_id')->constrained('users');
            $table->foreignId('laporan_id')->nullable()->constrained('laporans')->nullOnDelete();
            $table->timestamps();

            $table->index(['objek_type', 'objek_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('moderasi_logs');
    }
};
