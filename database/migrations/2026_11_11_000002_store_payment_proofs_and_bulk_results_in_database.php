<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Payment receipts and bulk-verification results are kept in the database (base64):
     * the free host wipes uploaded files on every restart, so the Ministry could not open
     * a receipt, nor an employer download results, after the server slept.
     */
    public function up(): void
    {
        Schema::table('subscription_payments', function (Blueprint $table) {
            $table->string('payment_proof_mime', 100)->nullable()->after('payment_proof_path');
            $table->longText('payment_proof_data')->nullable()->after('payment_proof_mime');
        });

        Schema::table('bulk_verifications', function (Blueprint $table) {
            $table->longText('result_data')->nullable()->after('result_file_path');
        });
    }

    public function down(): void
    {
        Schema::table('subscription_payments', function (Blueprint $table) {
            $table->dropColumn(['payment_proof_mime', 'payment_proof_data']);
        });

        Schema::table('bulk_verifications', function (Blueprint $table) {
            $table->dropColumn('result_data');
        });
    }
};
