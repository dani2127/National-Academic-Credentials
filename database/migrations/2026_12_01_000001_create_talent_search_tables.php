<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Premium employer search of graduates who chose to be listed (TalentProfile):
 * - which subscription plans include it;
 * - contact requests: the graduate decides whether to share their name and contact details;
 * - profile views, so graduates can see how many employers looked.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscription_plans', function (Blueprint $table) {
            $table->boolean('talent_search')->default(false)->after('fraud_alerts');
        });
        DB::table('subscription_plans')->whereIn('slug', ['premium', 'enterprise'])->update(['talent_search' => true]);

        Schema::create('talent_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('talent_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employer_id')->constrained('users')->cascadeOnDelete();
            $table->string('message', 500);
            $table->string('status', 10)->default('pending');   // pending, accepted, declined
            $table->dateTime('responded_at')->nullable();
            $table->timestamps();
            $table->unique(['talent_profile_id', 'employer_id']);   // one request per employer and graduate
        });

        Schema::create('talent_views', function (Blueprint $table) {
            $table->id();
            $table->foreignId('talent_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employer_id')->constrained('users')->cascadeOnDelete();
            $table->date('viewed_on');
            $table->unique(['talent_profile_id', 'employer_id', 'viewed_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('talent_views');
        Schema::dropIfExists('talent_requests');
        Schema::table('subscription_plans', function (Blueprint $table) {
            $table->dropColumn('talent_search');
        });
    }
};
