<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('master_kategoris', function (Blueprint $table) {
            $table->id();
            $table->string('grup', 40)->index();
            $table->string('kode', 80);
            $table->string('label', 120);
            $table->string('warna', 120)->nullable();
            $table->boolean('aktif')->default(true)->index();
            $table->timestamps();

            $table->unique(['grup', 'kode']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('master_kategoris');
    }
};
