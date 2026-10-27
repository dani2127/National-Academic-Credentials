<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('verifications', function (Blueprint $table) {
            // verifications has no user_id column (the employer is `verified_by`); SQLite ignores
            // after(), but MySQL rejects an unknown column, which broke migrations on MySQL
            $table->foreignId('subscription_id')->nullable()->after('verified_by')->constrained('employer_subscriptions')->onDelete('set null');
            $table->boolean('is_premium')->default(false)->after('subscription_id');
            
            // Index for subscription queries
            $table->index('subscription_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('verifications', function (Blueprint $table) {
            $table->dropForeign(['subscription_id']);
            $table->dropIndex(['subscription_id']);
            $table->dropColumn(['subscription_id', 'is_premium']);
        });
    }
};
