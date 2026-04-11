<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('fayda_national_id', 20)->nullable()->unique()->after('email');
            $table->string('phone', 20)->nullable()->after('fayda_national_id');
            $table->string('preferred_language', 5)->default('en')->after('phone');
            $table->boolean('is_active')->default(false)->after('preferred_language'); // Active only after admin role assignment
        });

        Schema::create('user_institution', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('institution_id')->constrained('higher_education_institutions')->cascadeOnDelete();
            $table->string('role_in_hei')->nullable(); // e.g. "Head Registrar"
            $table->timestamps();
            $table->unique(['user_id', 'institution_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_institution');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['fayda_national_id', 'phone', 'preferred_language', 'is_active']);
        });
    }
};
