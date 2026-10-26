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
        Schema::create('subscription_usage_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employer_subscription_id')->constrained()->onDelete('cascade');
            $table->string('action_type'); // 'verification', 'bulk_verification', 'api_call'
            $table->integer('credits_used')->default(1);
            $table->foreignId('verification_id')->nullable()->constrained()->onDelete('set null');
            $table->foreignId('bulk_verification_id')->nullable()->constrained()->onDelete('set null');
            $table->string('ip_address')->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamps();

            // Indexes for common queries
            $table->index('employer_subscription_id');
            $table->index('action_type');
            $table->index('verification_id');
            $table->index('bulk_verification_id');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subscription_usage_logs');
    }
};
