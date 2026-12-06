<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('shops', function (Blueprint $table): void {
            $table->string('status', 32)->default('pending_approval')->after('max_cashier_discount')->index();
            $table->string('status_reason', 500)->nullable()->after('status');
            $table->timestamp('approved_at')->nullable()->after('status_reason');
            $table->foreignId('approved_by')->nullable()->after('approved_at')->constrained('users')->nullOnDelete();
        });

        // Preserve existing active shops as approved & active; inactive shops as inactive.
        DB::table('shops')
            ->where('is_active', true)
            ->update([
                'status' => 'active',
                'approved_at' => now(),
            ]);

        DB::table('shops')
            ->where('is_active', false)
            ->update([
                'status' => 'inactive',
            ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('shops', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('approved_by');
            $table->dropColumn(['status', 'status_reason', 'approved_at']);
        });
    }
};
