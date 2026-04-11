<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('graduates', function (Blueprint $table) {
            $table->id();

            // Identity
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // Linked after graduate registers
            $table->foreignId('institution_id')->constrained('higher_education_institutions')->cascadeOnDelete();

            // Personal details (Ethiopian naming convention)
            $table->string('first_name');
            $table->string('last_name');          // Father's name
            $table->string('grandfather_name')->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('gender', 10)->nullable();
            $table->string('fayda_national_id', 20)->nullable()->index();
            $table->string('student_id_number')->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('email')->nullable();

            // Academic details
            $table->string('program_name');
            $table->string('field_of_study');
            $table->string('degree_type', 20); // BSc, MSc, PhD, Diploma, Certificate
            $table->year('graduation_year');
            $table->date('graduation_date');
            $table->decimal('cgpa', 4, 2)->nullable();

            // Credential
            $table->string('certificate_number', 50)->unique()->nullable(); // Generated on MoE approval
            $table->string('status', 30)->default('pending'); // pending, hei_approved, moe_approved, hei_rejected, moe_rejected, revoked
            $table->string('qr_code_path')->nullable();
            $table->string('pdf_path')->nullable();

            // Fraud
            $table->boolean('is_flagged_for_fraud')->default(false);
            $table->text('fraud_flag_reason')->nullable();

            // Audit trail
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('hei_approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('moe_approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('hei_approved_at')->nullable();
            $table->timestamp('moe_approved_at')->nullable();

            $table->text('remarks')->nullable(); // Latest rejection/approval remarks
            $table->timestamps();
            $table->softDeletes();

            // Indexes for fast search
            $table->index(['certificate_number', 'status']);
            $table->index(['fayda_national_id', 'graduation_year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('graduates');
    }
};
