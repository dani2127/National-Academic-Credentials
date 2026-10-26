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
        Schema::create('subscription_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employer_subscription_id')->constrained()->onDelete('cascade');
            $table->decimal('amount', 10, 2);
            $table->string('payment_method'); // 'bank_transfer', 'telebirr', 'cbe_birr', 'mpesa'
            $table->string('status'); // 'pending', 'completed', 'failed', 'refunded'
            $table->string('transaction_id')->unique()->nullable();
            $table->text('payment_proof_path')->nullable(); // Uploaded bank receipt
            $table->text('gateway_response')->nullable(); // JSON response from payment gateway
            $table->dateTime('paid_at')->nullable();
            $table->dateTime('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->onDelete('set null');
            $table->text('notes')->nullable();
            $table->timestamps();

            // Indexes for common queries
            $table->index('employer_subscription_id');
            $table->index('status');
            $table->index('transaction_id');
            $table->index('paid_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subscription_payments');
    }
};
