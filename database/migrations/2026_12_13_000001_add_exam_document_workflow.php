<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->foreignId('jadwal_id')->nullable()->constrained()->nullOnDelete();
        });

        DB::table('jadwals')
            ->whereIn('jenis', ['sempro', 'sidang'])
            ->where('status', 'menunggu')
            ->update(['status' => 'perlu_perbaikan_berkas']);
    }

    public function down(): void
    {
        DB::table('jadwals')
            ->whereIn('jenis', ['sempro', 'sidang'])
            ->where('status', 'perlu_perbaikan_berkas')
            ->update(['status' => 'menunggu']);

        Schema::table('documents', function (Blueprint $table) {
            $table->dropConstrainedForeignId('jadwal_id');
        });
    }
};
