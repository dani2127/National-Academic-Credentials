<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatbotConversation extends Model
{
    protected $fillable = ['session_id', 'user_id', 'user_role', 'language', 'message_count', 'tokens_used'];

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
