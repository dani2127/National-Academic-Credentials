<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Each university's own list of programs and their fields of study, shown on the
     * graduate form. A university without a list sees the national one
     * (config/academic_programs.php).
     */
    public function up(): void
    {
        Schema::create('institution_programs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institution_id')->constrained('higher_education_institutions')->cascadeOnDelete();
            $table->string('college', 150)->nullable();
            $table->string('name', 200);
            $table->json('fields');
            $table->timestamps();

            $table->unique(['institution_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('institution_programs');
    }
};
