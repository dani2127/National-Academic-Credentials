<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Staff accounts and official email:
 * - each university can have an official email domain (e.g. aau.edu.et); staff accounts
 *   must then use it, so a fake person needs a real university mailbox;
 * - a university without one may use any email, but the Ministry must also approve each
 *   new staff account before the invitation is sent.
 */
return new class extends Migration
{
    /** Free mailbox providers: never an official university domain. */
    private const PUBLIC_PROVIDERS = ['gmail.com', 'yahoo.com', 'outlook.com', 'hotmail.com', 'live.com', 'icloud.com', 'proton.me', 'protonmail.com', 'aol.com', 'mail.com', 'gmx.com', 'yandex.com'];

    public function up(): void
    {
        Schema::table('higher_education_institutions', function (Blueprint $table) {
            $table->string('email_domain', 100)->nullable()->after('email');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('ministry_check_required')->default(false)->after('staff_confirmed_by');
            $table->timestamp('ministry_approved_at')->nullable()->after('ministry_check_required');
            $table->foreignId('ministry_approved_by')->nullable()->after('ministry_approved_at')->constrained('users')->nullOnDelete();
        });

        // Start from each university's contact address (info@aau.edu.et gives aau.edu.et),
        // unless it is a free mailbox. The super admin can change it on the Institutions page.
        DB::table('higher_education_institutions')->whereNotNull('email')->orderBy('id')->each(function ($row) {
            $domain = strtolower(trim((string) substr(strrchr((string) $row->email, '@') ?: '', 1)));
            if ($domain !== '' && ! in_array($domain, self::PUBLIC_PROVIDERS, true)) {
                DB::table('higher_education_institutions')->where('id', $row->id)->update(['email_domain' => $domain]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('ministry_approved_by');
            $table->dropColumn(['ministry_check_required', 'ministry_approved_at']);
        });

        Schema::table('higher_education_institutions', function (Blueprint $table) {
            $table->dropColumn('email_domain');
        });
    }
};
