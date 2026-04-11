<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Every public verification attempt — feeds fraud detection
        Schema::create('verifications', function (Blueprint $table) {
            $table->id();
            $table->string('verifier_name')->nullable();
            $table->string('verifier_organization')->nullable();
            $table->string('verifier_email')->nullable();
            $table->string('verifier_ip', 45)->nullable();
            $table->string('search_type', 30); // certificate_number, fayda_id, qr_code, bulk
            $table->string('search_query')->nullable();
            $table->foreignId('graduate_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('was_found')->default(false);
            $table->boolean('was_valid')->default(false); // true = MOE_APPROVED
            $table->string('user_agent', 500)->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete(); // if logged in
            $table->timestamps();

            $table->index(['search_type', 'search_query', 'created_at']); // Fraud detection queries
            $table->index(['graduate_id', 'created_at']);
        });

        // Bulk Excel verification jobs
        Schema::create('bulk_verifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('file_path');
            $table->string('original_filename');
            $table->integer('total_records')->default(0);
            $table->integer('found_count')->default(0);
            $table->integer('not_found_count')->default(0);
            $table->string('status', 20)->default('processing'); // processing, completed, failed
            $table->string('result_file_path')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();
        });

        // Fraud flag records
        Schema::create('fraud_flags', function (Blueprint $table) {
            $table->id();
            $table->foreignId('graduate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('flagged_by')->nullable()->constrained('users')->nullOnDelete(); // null = system
            $table->string('flag_type', 50); // duplicate_cert, mismatched_data, suspicious_pattern, phantom_cert
            $table->text('description');
            $table->string('status', 30)->default('open'); // open, investigated, cleared, confirmed_fraud
            $table->foreignId('investigated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('investigation_notes')->nullable();
            $table->timestamp('investigated_at')->nullable();
            $table->timestamps();
        });

        // System settings (key-value store)
        Schema::create('system_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->string('group', 50)->default('general');
            $table->string('description')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_settings');
        Schema::dropIfExists('fraud_flags');
        Schema::dropIfExists('bulk_verifications');
        Schema::dropIfExists('verifications');
    }
};
