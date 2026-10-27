<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatbotConversation extends Model
{
    use MassPrunable;

    protected $fillable = ['session_id', 'user_id', 'user_role', 'language', 'message_count', 'tokens_used'];

    /**
     * Chats contain personal data (names, IDs, phone numbers people type), so they are not
     * kept forever: `php artisan model:prune` (scheduled daily) deletes conversations idle for
     * CHATBOT_RETENTION_DAYS, with their messages and tickets (cascade). A conversation with a
     * ticket staff haven't answered yet is kept.
     */
    public function prunable(): Builder
    {
        return static::where('updated_at', '<', now()->subDays(config('services.chatbot.retention_days', 90)))
            ->whereDoesntHave('escalations', fn ($q) => $q->where('status', '!=', 'resolved'));
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ChatbotMessage::class, 'conversation_id');
    }

    public function escalations(): HasMany
    {
        return $this->hasMany(ChatbotEscalation::class, 'conversation_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Last 3 messages only — for AI context window efficiency */
    public function recentMessages(): HasMany
    {
        return $this->hasMany(ChatbotMessage::class, 'conversation_id')->latest()->limit(3);
    }
}
