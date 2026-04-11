<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ErrorReport extends Model
{
    protected $fillable = [
        'graduate_id', 'reported_by', 'field_in_error',
        'description', 'expected_value', 'status',
        'resolved_by', 'resolution_note', 'resolved_at',
    ];

    protected $casts = [
        'resolved_at' => 'datetime',
    ];

    const STATUSES = ['open', 'under_review', 'resolved', 'dismissed'];

    const FIELDS = [
        'first_name'      => 'First Name',
        'last_name'       => 'Father\'s Name (Last Name)',
        'grandfather_name'=> 'Grandfather\'s Name',
        'date_of_birth'   => 'Date of Birth',
        'fayda_national_id' => 'Fayda National ID',
        'program_name'    => 'Program Name',
        'field_of_study'  => 'Field of Study',
        'degree_type'     => 'Degree Type',
        'graduation_year' => 'Graduation Year',
        'graduation_date' => 'Graduation Date',
        'cgpa'            => 'CGPA',
        'student_id_number' => 'Student ID Number',
        'other'           => 'Other',
    ];

    public function graduate(): BelongsTo
    {
        return $this->belongsTo(Graduate::class);
    }

    public function reportedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    public function resolvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function getFieldLabelAttribute(): string
    {
        return self::FIELDS[$this->field_in_error] ?? $this->field_in_error;
    }

    public function getStatusColorAttribute(): string
    {
        return match($this->status) {
            'open'         => 'warning',
            'under_review' => 'info',
            'resolved'     => 'success',
            'dismissed'    => 'secondary',
        };
    }

    public function scopeOpen($query) { return $query->where('status', 'open'); }
    public function scopeForHei($query, int $institutionId)
    {
        return $query->whereHas('graduate', fn($q) => $q->where('institution_id', $institutionId));
    }
}
