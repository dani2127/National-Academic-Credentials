<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatbotEscalation extends Model
{
    protected $fillable = [
        'conversation_id', 'user_question', 'reported_certificate', 'report_count', 'escalation_type',
        'institution_id', 'assigned_to', 'status', 'staff_response',
        'resolved_by', 'resolved_at',
    ];

    protected $casts = ['resolved_at' => 'datetime'];

    const TYPE_LABELS = [
        'hei_registrar'     => 'HEI Registrar',
        'fraud_officer'     => 'Fraud Officer (Ministry)',
        'government_officer'=> 'Government Officer (MoE)',
        'super_admin'       => 'System Administrator',
        'chatbot_admin'     => 'Chatbot Administrator',
    ];

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(ChatbotConversation::class, 'conversation_id');
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(HigherEducationInstitution::class);
    }

    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function resolvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    /** Fraud reports sent from the chat assistant; the Ministry reviews them on its Fraud page. */
    public function scopeFraudReports($query)
    {
        return $query->where('escalation_type', 'fraud_officer');
    }

    public function scopeOpen($query)
    {
        return $query->where('status', 'open');
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPE_LABELS[$this->escalation_type] ?? $this->escalation_type;
    }
}
