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
        'submitted'              => 'Submitted for Review',
        'dean_approved'          => 'Approved by Dean',
        'vp_approved'            => 'Approved by Vice President',
        'hei_approved'           => 'Approved by HEI Admin',
        'dean_rejected'          => 'Rejected by Dean',
        'vp_rejected'            => 'Rejected by Vice President',
        'hei_rejected'           => 'Rejected by University',
        'moe_approved'           => 'Approved by Ministry',
        'moe_rejected'           => 'Rejected by Ministry',
        'revoked'                => 'Credential Revoked',
        'resubmitted'            => 'Resubmitted after Rejection',
        'certificate_dispatched' => 'Certificate Dispatched',
        'certificate_delivered'  => 'Certificate Delivered',
        'certificate_returned'   => 'Certificate Returned',
    ];

    const ACTION_ICONS = [
        'submitted'              => '📤',
        'dean_approved'          => '✅',
        'vp_approved'            => '✅',
        'hei_approved'           => '✅',
        'dean_rejected'          => '❌',
        'vp_rejected'            => '❌',
        'hei_rejected'           => '❌',
        'moe_approved'           => '🏆',
        'moe_rejected'           => '❌',
        'revoked'                => '🚫',
        'resubmitted'            => '🔄',
        'certificate_dispatched' => '📦',
        'certificate_delivered'  => '🏠',
        'certificate_returned'   => '↩️',
    ];

    private const STAGES = [
        'hei'      => 'University',
        'hei_dean' => 'Dean',
        'hei_vp'   => 'Vice President',
        'moe'      => 'Ministry',
        'delivery' => 'Delivery',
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

    /** Readable name of the office that acted ("hei_dean" -> "Dean"). */
    public function getStageLabelAttribute(): string
    {
        return __(self::STAGES[$this->stage] ?? ucfirst(str_replace('_', ' ', (string) $this->stage)));
    }
}
