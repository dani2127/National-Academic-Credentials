<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The organisation behind an employer account, checked by the Ministry before the account
     * is switched on. The trade license is kept in the database (base64) because the free host
     * wipes uploaded files on every restart.
     */
    public function up(): void
    {
        Schema::create('employer_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('organization_name', 200);
            $table->string('organization_type', 30);
            $table->string('tin', 20);
            $table->string('contact_title', 120);
            $table->string('contact_phone', 30);
            $table->string('license_name', 200);
            $table->string('license_mime', 100);
            $table->longText('license_data');
            $table->string('status', 20)->default('pending');   // pending, approved, rejected
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('rejection_reason', 500)->nullable();
            $table->timestamps();

            $table->index('tin');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employer_profiles');
    }
};
