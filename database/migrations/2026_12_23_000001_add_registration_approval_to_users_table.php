<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('account_status', 20)->default('approved')->index();
            $table->timestamp('account_approved_at')->nullable();
            $table->foreignId('account_approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('account_rejection_reason')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('account_approved_by');
            $table->dropIndex(['account_status']);
            $table->dropColumn([
                'account_status',
                'account_approved_at',
                'account_rejection_reason',
            ]);
        });
    }
};
