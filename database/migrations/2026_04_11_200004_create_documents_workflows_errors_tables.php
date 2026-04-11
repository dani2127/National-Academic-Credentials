<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Supporting documents uploaded per graduate
        Schema::create('credential_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('graduate_id')->constrained()->cascadeOnDelete();
            $table->string('document_type', 50); // original_cert, transcript, id_scan, photo
            $table->string('file_path');
            $table->string('original_filename');
            $table->bigInteger('file_size')->nullable();
            $table->string('mime_type', 50)->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Append-only workflow log — never deleted
        Schema::create('approval_workflows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('graduate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 30); // submitted, hei_approved, hei_rejected, moe_approved, moe_rejected, revoked
            $table->string('stage', 10); // hei, moe, system
            $table->text('remarks')->nullable();
            $table->json('snapshot')->nullable(); // Snapshot of graduate data at this point
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
        });

        // Error reports from graduates
        Schema::create('error_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('graduate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('field_in_error', 50); // name, cgpa, graduation_date, etc.
            $table->text('description');
            $table->text('expected_value')->nullable();
            $table->string('status', 20)->default('open'); // open, under_review, resolved, dismissed
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('resolution_note')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('error_reports');
        Schema::dropIfExists('approval_workflows');
        Schema::dropIfExists('credential_documents');
    }
};
