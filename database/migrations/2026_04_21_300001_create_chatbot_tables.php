<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Conversations — one per chat session
        Schema::create('chatbot_conversations', function (Blueprint $table) {
            $table->id();
            $table->string('session_id', 64)->index();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('user_role', 30)->nullable(); // guest, graduate, employer, etc.
            $table->string('language', 5)->default('en'); // en or am
            $table->integer('message_count')->default(0);
            $table->integer('tokens_used')->default(0);
            $table->timestamps();
        });

        // Messages — every turn in a conversation
        Schema::create('chatbot_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained('chatbot_conversations')->cascadeOnDelete();
            $table->enum('sender', ['user', 'bot']);
            $table->text('content');
            $table->enum('layer', ['keyword', 'database', 'ai', 'escalation'])->default('keyword');
            $table->integer('tokens_used')->default(0);
            $table->timestamps();
        });

        // FAQ knowledge base — managed by chatbot-admin
        Schema::create('chatbot_faqs', function (Blueprint $table) {
            $table->id();
            $table->string('category', 60); // verification, submission, process, general
            $table->json('keywords'); // array of trigger words
            $table->string('language', 5)->default('en');
            $table->text('question'); // human-readable question
            $table->text('answer');
            $table->boolean('is_active')->default(true);
            $table->integer('use_count')->default(0);
            $table->timestamps();
        });

        // Escalation tickets — when bot cannot answer
        Schema::create('chatbot_escalations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained('chatbot_conversations')->cascadeOnDelete();
            $table->text('user_question'); // the question that triggered escalation
            $table->enum('escalation_type', ['hei_registrar', 'fraud_officer', 'government_officer', 'super_admin', 'chatbot_admin']);
            $table->foreignId('institution_id')->nullable()->constrained('higher_education_institutions')->nullOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('status', ['open', 'in_progress', 'resolved'])->default('open');
            $table->text('staff_response')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chatbot_escalations');
        Schema::dropIfExists('chatbot_messages');
        Schema::dropIfExists('chatbot_conversations');
        Schema::dropIfExists('chatbot_faqs');
    }
};
