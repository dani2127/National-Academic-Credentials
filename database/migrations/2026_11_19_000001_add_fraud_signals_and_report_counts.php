<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Suspicious-activity leads for the Ministry (FraudDetectionService), public fraud
 * reports merged per certificate number, and the index the visitor limits need.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fraud_signals', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 30);               // guessing, repeated_fake, busy_genuine, repeat_one_address
            $table->string('subject', 100);           // the address (guessing) or the number that was checked
            $table->foreignId('graduate_id')->nullable()->constrained()->nullOnDelete();
            $table->string('severity', 10);           // high, medium, low
            $table->unsignedInteger('checks_count');
            $table->unsignedInteger('distinct_addresses');
            $table->timestamp('first_seen_at')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->string('status', 20)->default('open');   // open, dismissed, confirmed
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('review_notes')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->index(['kind', 'subject', 'status']);
            $table->index(['status', 'last_seen_at']);
        });

        Schema::table('chatbot_escalations', function (Blueprint $table) {
            $table->string('reported_certificate', 60)->nullable()->after('user_question');
            $table->unsignedInteger('report_count')->default(1)->after('reported_certificate');
            $table->index(['reported_certificate', 'status'], 'chatbot_escalations_reported_index');
        });

        Schema::table('verifications', function (Blueprint $table) {
            $table->index(['verifier_ip', 'created_at'], 'verifications_ip_recent_index');
        });
    }

    public function down(): void
    {
        Schema::table('verifications', fn (Blueprint $table) => $table->dropIndex('verifications_ip_recent_index'));
        Schema::table('chatbot_escalations', function (Blueprint $table) {
            $table->dropIndex('chatbot_escalations_reported_index');
            $table->dropColumn(['reported_certificate', 'report_count']);
        });
        Schema::dropIfExists('fraud_signals');
    }
};
