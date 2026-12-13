<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jadwals', function (Blueprint $table) {
            $table->timestamp('sempro_repeat_approved_at')->nullable();
            $table->foreignId('sempro_repeat_approved_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('jadwals', function (Blueprint $table) {
            $table->dropConstrainedForeignId('sempro_repeat_approved_by');
            $table->dropColumn('sempro_repeat_approved_at');
        });
    }
};
