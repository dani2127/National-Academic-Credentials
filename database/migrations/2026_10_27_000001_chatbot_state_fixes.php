<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Chatbot state fixes (Bot audit, Phase 1):
 * - one conversation per session: two requests sent at once could each create one
 * - messages.layer becomes a nullable string so staff replies ('staff') can be stored,
 *   and user messages no longer pretend to be answered by the 'keyword' layer
 * - re-label old fallback replies as 'escalation' so the dashboard counts them
 */
return new class extends Migration
{
    private const FALLBACK_EN = "%forwarded your message to our team%";

    public function up(): void
    {
        // Merge duplicate conversations into the oldest one for the same session
        $duplicates = DB::table('chatbot_conversations')
            ->select('session_id', DB::raw('MIN(id) as keep_id'))
            ->groupBy('session_id')->havingRaw('COUNT(*) > 1')->get();

        foreach ($duplicates as $dup) {
            $others = DB::table('chatbot_conversations')
                ->where('session_id', $dup->session_id)->where('id', '!=', $dup->keep_id)->pluck('id');
            DB::table('chatbot_messages')->whereIn('conversation_id', $others)->update(['conversation_id' => $dup->keep_id]);
            DB::table('chatbot_escalations')->whereIn('conversation_id', $others)->update(['conversation_id' => $dup->keep_id]);
            DB::table('chatbot_conversations')->whereIn('id', $others)->delete();
        }

        Schema::table('chatbot_conversations', function (Blueprint $table) {
            $table->dropIndex(['session_id']);
            $table->unique('session_id');
        });

        Schema::table('chatbot_messages', function (Blueprint $table) {
            // keyword, database, ai, escalation, staff (bot side); null for user messages
            $table->string('layer', 20)->nullable()->default(null)->change();
        });

        DB::table('chatbot_messages')->where('sender', 'user')->update(['layer' => null]);
        DB::table('chatbot_messages')->where('sender', 'bot')->where('content', 'like', self::FALLBACK_EN)
            ->update(['layer' => 'escalation']);
        DB::table('chatbot_messages')->where('sender', 'bot')->where('content', 'like', '%አስተላልፌያለሁ%')
            ->update(['layer' => 'escalation']);
    }

    public function down(): void
    {
        DB::table('chatbot_messages')->whereNull('layer')->update(['layer' => 'keyword']);
        DB::table('chatbot_messages')->where('layer', 'staff')->update(['layer' => 'escalation']);

        Schema::table('chatbot_messages', function (Blueprint $table) {
            $table->enum('layer', ['keyword', 'database', 'ai', 'escalation'])->default('keyword')->change();
        });

        Schema::table('chatbot_conversations', function (Blueprint $table) {
            $table->dropUnique(['session_id']);
            $table->index('session_id');
        });
    }
};
