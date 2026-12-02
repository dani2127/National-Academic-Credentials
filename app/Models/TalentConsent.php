<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Proof of a graduate's choice about being listed for employers (Proclamation 1321/2024,
 * Art. 8(5): the data controller must be able to prove consent). One row per change;
 * rows are only ever added, never edited.
 */
class TalentConsent extends Model
{
    public const UPDATED_AT = null;

    public const OPTED_IN = 'opted_in';
    public const UPDATED = 'updated';
    public const OPTED_OUT = 'opted_out';

    protected $fillable = ['user_id', 'graduate_id', 'action', 'fields', 'notice_version', 'ip_address'];

    protected function casts(): array
    {
        return ['fields' => 'array', 'created_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        // Append-only: a consent record is evidence
        static::updating(fn () => false);
        static::deleting(fn () => false);
    }
}
