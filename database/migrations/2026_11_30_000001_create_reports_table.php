<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Summary reports the Ministry and the super admin generate (daily, weekly or monthly).
 * The numbers are counted by NACVS; the written summary comes from the AI, or from a
 * template when the AI is unavailable or its text fails the number check.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->string('audience', 20);              // ministry, super-admin
            $table->string('period', 10);                // daily, weekly, monthly
            // dateTime, not timestamp: MySQL/MariaDB without explicit_defaults_for_timestamp
            // refuse a second NOT NULL timestamp column without a default
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->json('data');                        // sections of numbers, current and previous period
            $table->json('attention');                   // the "needs attention" list
            $table->text('summary');                     // the written paragraphs
            $table->string('summary_source', 20);        // ai, template
            $table->string('template_reason', 40)->nullable();   // why the template was used
            $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['audience', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};
