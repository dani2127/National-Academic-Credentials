<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Indexes for lookups that ran as full table scans:
 * - verifications(search_query, created_at): the fraud check counts recent lookups
 *   of one certificate on every verification; the existing index starts with
 *   search_type, which that query doesn't filter on, so it couldn't be used.
 * - graduates(email): a graduate account claims its record by email.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('verifications', function (Blueprint $table) {
            $table->index(['search_query', 'created_at'], 'verifications_query_recent_index');
        });

        Schema::table('graduates', function (Blueprint $table) {
            $table->index('email', 'graduates_email_index');
        });
    }

    public function down(): void
    {
        Schema::table('verifications', function (Blueprint $table) {
            $table->dropIndex('verifications_query_recent_index');
        });

        Schema::table('graduates', function (Blueprint $table) {
            $table->dropIndex('graduates_email_index');
        });
    }
};
