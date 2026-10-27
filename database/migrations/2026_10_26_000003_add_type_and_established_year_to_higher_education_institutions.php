<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The "Register HEI" form asks for type and founding year, but there were no columns
 * for them, so both were silently dropped.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('higher_education_institutions', function (Blueprint $table) {
            $table->string('institution_type', 50)->nullable()->after('short_name');
            $table->unsignedSmallInteger('established_year')->nullable()->after('institution_type');
        });
    }

    public function down(): void
    {
        Schema::table('higher_education_institutions', function (Blueprint $table) {
            $table->dropColumn(['institution_type', 'established_year']);
        });
    }
};
