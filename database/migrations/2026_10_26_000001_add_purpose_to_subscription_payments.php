<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Renewals and upgrades used to change the subscription before it was paid for.
 * The payment now records what it is for, and the change is applied once it completes.
 * quota_reset_at drives the monthly quota reset.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscription_payments', function (Blueprint $table) {
            $table->string('purpose', 20)->default('new')->after('payment_method'); // new | renew | upgrade
            $table->string('target_plan')->nullable()->after('purpose');           // upgrade: plan slug to switch to
            $table->unsignedSmallInteger('period_months')->nullable()->after('target_plan'); // renew: months to add
        });

        Schema::table('employer_subscriptions', function (Blueprint $table) {
            $table->dateTime('quota_reset_at')->nullable()->after('quota_used');
        });
    }

    public function down(): void
    {
        Schema::table('subscription_payments', function (Blueprint $table) {
            $table->dropColumn(['purpose', 'target_plan', 'period_months']);
        });

        Schema::table('employer_subscriptions', function (Blueprint $table) {
            $table->dropColumn('quota_reset_at');
        });
    }
};
