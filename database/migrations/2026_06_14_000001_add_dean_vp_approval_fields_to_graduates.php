<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('graduates', function (Blueprint $table) {
            // Add Dean approval fields
            $table->unsignedBigInteger('dean_approved_by')->nullable()->after('submitted_by');
            $table->timestamp('dean_approved_at')->nullable()->after('dean_approved_by');
            
            // Add VP approval fields
            $table->unsignedBigInteger('vp_approved_by')->nullable()->after('dean_approved_at');
            $table->timestamp('vp_approved_at')->nullable()->after('vp_approved_by');
            
            // Add foreign key constraints
            $table->foreign('dean_approved_by')->references('id')->on('users')->onDelete('set null');
            $table->foreign('vp_approved_by')->references('id')->on('users')->onDelete('set null');
        });

        // Migrate existing data: if hei_approved_by exists, copy to vp_approved_by
        DB::statement("
            UPDATE graduates 
            SET vp_approved_by = hei_approved_by,
                vp_approved_at = hei_approved_at
            WHERE hei_approved_by IS NOT NULL
        ");

        // Update existing statuses to new format
        DB::statement("
            UPDATE graduates 
            SET status = 'vp_approved'
            WHERE status = 'hei_approved'
        ");

        DB::statement("
            UPDATE graduates 
            SET status = 'dean_rejected'
            WHERE status = 'hei_rejected'
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Restore old statuses before dropping columns
        DB::statement("
            UPDATE graduates 
            SET status = 'hei_approved'
            WHERE status = 'vp_approved'
        ");

        DB::statement("
            UPDATE graduates 
            SET status = 'hei_rejected'
            WHERE status = 'dean_rejected'
        ");

        Schema::table('graduates', function (Blueprint $table) {
            $table->dropForeign(['dean_approved_by']);
            $table->dropForeign(['vp_approved_by']);
            $table->dropColumn(['dean_approved_by', 'dean_approved_at', 'vp_approved_by', 'vp_approved_at']);
        });
    }
};
