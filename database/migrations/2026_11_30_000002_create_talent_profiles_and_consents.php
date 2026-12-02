<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * "Let employers find me": a graduate may choose to be listed for premium employers.
 *
 * Personal Data Protection Proclamation No. 1321/2024: the records were collected for
 * verification, so listing them for recruitment needs the graduate's consent (Art. 7(2)(a)),
 * given by an active choice and withdrawable at any time (Art. 8(2), 8(3)). NACVS must be
 * able to prove the consent (Art. 8(5)), hence the separate, append-only consent record.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('talent_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('graduate_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_listed')->default(false);       // off until the graduate turns it on
            $table->boolean('show_cgpa')->default(false);
            $table->string('about', 280)->nullable();
            $table->dateTime('listed_at')->nullable();
            $table->timestamps();
            $table->index('is_listed');
        });

        Schema::create('talent_consents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('graduate_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 20);                       // opted_in, updated, opted_out
            $table->json('fields');                             // what the graduate chose to show
            $table->string('notice_version', 20);               // which explanation they saw
            $table->string('ip_address', 45)->nullable();
            $table->dateTime('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('talent_consents');
        Schema::dropIfExists('talent_profiles');
    }
};
