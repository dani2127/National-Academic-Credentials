<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BulkVerification extends Model
{
    protected $fillable = [
        'user_id', 'file_path', 'original_filename',
        'total_records', 'found_count', 'not_found_count',
        'status', 'result_file_path', 'result_data', 'error_message',
        'subscription_id',
    ];

    /** The results spreadsheet is large; never send it along with the record. */
    protected $hidden = ['result_data'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(EmployerSubscription::class, 'subscription_id');
    }

    public function getSuccessRateAttribute(): float
    {
        if ($this->total_records === 0) return 0;
        return round(($this->found_count / $this->total_records) * 100, 1);
    }
}
