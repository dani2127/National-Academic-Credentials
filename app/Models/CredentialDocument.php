<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CredentialDocument extends Model
{
    protected $fillable = [
        'graduate_id', 'document_type', 'file_path',
        'original_filename', 'file_size', 'mime_type', 'uploaded_by',
    ];

    const TYPES = [
        'original_cert' => 'Original Certificate',
        'transcript'    => 'Academic Transcript',
        'id_scan'       => 'National ID Scan',
        'photo'         => 'Passport Photo',
        'other'         => 'Other',
    ];

    public function graduate(): BelongsTo
    {
        return $this->belongsTo(Graduate::class);
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->document_type] ?? $this->document_type;
    }

    public function getFileSizeFormattedAttribute(): string
    {
        if (!$this->file_size) return 'Unknown';
        $units = ['B', 'KB', 'MB', 'GB'];
        $size = $this->file_size;
        $i = 0;
        while ($size >= 1024 && $i < count($units) - 1) { $size /= 1024; $i++; }
        return round($size, 2) . ' ' . $units[$i];
    }
}
