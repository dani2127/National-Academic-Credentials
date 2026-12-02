<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Who switched off a university staff account, when and why (Hei\StaffController::switchOff).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dateTime('switched_off_at')->nullable();
            $table->foreignId('switched_off_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('switched_off_reason', 30)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('switched_off_by');
            $table->dropColumn(['switched_off_at', 'switched_off_reason']);
        });
    }
};
