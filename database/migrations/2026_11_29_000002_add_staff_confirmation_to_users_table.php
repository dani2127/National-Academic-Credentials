<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Two-person rule for staff accounts: the HEI Admin adds a registrar or dean, and the
 * university's Vice President confirms before the invitation is sent. These columns
 * record who confirmed and when.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('staff_confirmed_at')->nullable()->after('invited_by');
            $table->foreignId('staff_confirmed_by')->nullable()->after('staff_confirmed_at')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('staff_confirmed_by');
            $table->dropColumn('staff_confirmed_at');
        });
    }
};
