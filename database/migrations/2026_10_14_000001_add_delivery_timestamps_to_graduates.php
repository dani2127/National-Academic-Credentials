<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('graduates', function (Blueprint $table) {
            $table->timestamp('certificate_dispatched_at')->nullable()->after('certificate_emailed_at');
            $table->timestamp('certificate_delivered_at')->nullable()->after('certificate_dispatched_at');
            $table->timestamp('certificate_returned_at')->nullable()->after('certificate_delivered_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('graduates', function (Blueprint $table) {
            $table->dropColumn([
                'certificate_dispatched_at',
                'certificate_delivered_at',
                'certificate_returned_at',
            ]);
        });
    }
};
