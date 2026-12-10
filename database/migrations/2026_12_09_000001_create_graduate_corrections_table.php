<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Corrections to an issued credential (CorrectionService). The data the Dean, VP and Ministry
 * approved stays locked; a correction carries the old and new value through the same chain
 * of people before it changes the record and the certificate is made again.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('graduate_corrections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('graduate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('error_report_id')->nullable()->constrained()->nullOnDelete();
            $table->string('field', 40);
            $table->text('old_value')->nullable();
            $table->text('new_value');
            $table->text('reason');
            $table->string('status', 20)->index();
            $table->foreignId('requested_by')->constrained('users');
            $table->foreignId('dean_approved_by')->nullable()->constrained('users');
            $table->dateTime('dean_approved_at')->nullable();
            $table->foreignId('vp_approved_by')->nullable()->constrained('users');
            $table->dateTime('vp_approved_at')->nullable();
            $table->foreignId('moe_approved_by')->nullable()->constrained('users');
            $table->dateTime('moe_approved_at')->nullable();
            $table->foreignId('rejected_by')->nullable()->constrained('users');
            $table->dateTime('rejected_at')->nullable();
            $table->text('rejection_note')->nullable();
            $table->timestamps();
        });

        Schema::table('graduates', function (Blueprint $table) {
            // Shown on the public verification page: "Corrected on ..."
            $table->dateTime('corrected_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('graduates', fn (Blueprint $table) => $table->dropColumn('corrected_at'));
        Schema::dropIfExists('graduate_corrections');
    }
};
