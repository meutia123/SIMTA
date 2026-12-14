<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jadwal_penilaians', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jadwal_id')->constrained('jadwals')->cascadeOnDelete();
            $table->foreignId('dosen_id')->constrained('users')->cascadeOnDelete();
            $table->decimal('nilai_sistematika', 5, 2)->nullable();
            $table->decimal('nilai_konten', 5, 2)->nullable();
            $table->decimal('nilai_presentasi', 5, 2)->nullable();
            $table->decimal('nilai_pembimbing', 5, 2)->nullable();
            $table->timestamps();

            $table->unique(['jadwal_id', 'dosen_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jadwal_penilaians');
    }
};
