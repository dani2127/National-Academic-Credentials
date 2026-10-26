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
        Schema::create('employer_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('plan_type'); // 'basic', 'premium', 'enterprise'
            $table->string('status'); // 'active', 'expired', 'cancelled', 'pending'
            $table->dateTime('starts_at');
            $table->dateTime('expires_at');
            $table->integer('monthly_quota')->default(0);
            $table->integer('quota_used')->default(0);
            $table->decimal('price', 10, 2);
            $table->string('payment_reference')->nullable();
            $table->dateTime('last_payment_at')->nullable();
            $table->boolean('auto_renew')->default(false);
            $table->timestamps();
            $table->softDeletes();

            // Indexes for common queries
            $table->index('user_id');
            $table->index('status');
            $table->index(['user_id', 'status']);
            $table->index('expires_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employer_subscriptions');
    }
};
