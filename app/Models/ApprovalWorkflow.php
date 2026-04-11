<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApprovalWorkflow extends Model
{
    protected $fillable = [
        'graduate_id', 'actor_id', 'action', 'stage', 'remarks', 'snapshot', 'ip_address',
    ];

    protected $casts = [
        'snapshot' => 'array',
    ];

    const ACTIONS = [
        'submitted'    => 'Submitted for Review',
        'hei_approved' => 'Approved by HEI',
        'hei_rejected' => 'Rejected by HEI',
        'moe_approved' => 'Approved by Ministry',
        'moe_rejected' => 'Rejected by Ministry',
        'revoked'      => 'Credential Revoked',
        'resubmitted'  => 'Resubmitted after Rejection',
    ];

    const ACTION_ICONS = [
        'submitted'    => '📤',
        'hei_approved' => '✅',
        'hei_rejected' => '❌',
        'moe_approved' => '🏆',
        'moe_rejected' => '❌',
        'revoked'      => '🚫',
        'resubmitted'  => '🔄',
    ];

    public function graduate(): BelongsTo
    {
        return $this->belongsTo(Graduate::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function getActionLabelAttribute(): string
    {
        return self::ACTIONS[$this->action] ?? ucfirst($this->action);
    }

    public function getActionIconAttribute(): string
    {
        return self::ACTION_ICONS[$this->action] ?? '📋';
    }
}
