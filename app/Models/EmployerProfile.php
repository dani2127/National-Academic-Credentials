<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

/**
 * The organisation behind an employer account; the Ministry approves it before the account
 * can verify credentials. New sign-ups submit it on the register form; accounts from before
 * this check (and rejected ones) submit it on Employer → Organisation.
 */
class EmployerProfile extends Model
{
    const STATUS_PENDING  = 'pending';
    const STATUS_APPROVED = 'approved';
    const STATUS_REJECTED = 'rejected';

    const ORGANIZATION_TYPES = [
        'company'    => 'Private company',
        'bank'       => 'Bank or financial institution',
        'ngo'        => 'NGO or charity',
        'government' => 'Government office',
        'embassy'    => 'Embassy or international organisation',
        'other'      => 'Other',
    ];

    protected $fillable = [
        'user_id', 'organization_name', 'organization_type', 'tin', 'contact_title', 'contact_phone',
        'license_name', 'license_mime', 'license_data',
        'status', 'reviewed_by', 'reviewed_at', 'rejection_reason',
    ];

    /** The license file is large; never send it along with the profile. */
    protected $hidden = ['license_data'];

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }

    /** Validation for the organisation fields, shared by the register form and the Organisation page. */
    public static function rules(): array
    {
        return [
            'organization_name' => ['required', 'string', 'max:200'],
            'organization_type' => ['required', Rule::in(array_keys(self::ORGANIZATION_TYPES))],
            'tin'               => ['required', 'regex:/^\d{10}$/'],
            'contact_title'     => ['required', 'string', 'max:120'],
            'contact_phone'     => ['required', 'string', 'max:30', 'regex:/^\+?[0-9 ]{9,20}$/'],
            'license'           => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
        ];
    }

    public static function messages(): array
    {
        return [
            'tin.regex'   => __('The TIN is the 10-digit Taxpayer Identification Number on your tax registration.'),
            'license.max' => __('The trade license file must be smaller than 2 MB.'),
        ];
    }

    /** A fresh, pending profile from validated form data (the license is kept in the database). */
    public static function attributesFrom(array $data, UploadedFile $license): array
    {
        return [
            'organization_name' => $data['organization_name'],
            'organization_type' => $data['organization_type'],
            'tin'               => $data['tin'],
            'contact_title'     => $data['contact_title'],
            'contact_phone'     => $data['contact_phone'],
            'license_name'      => $license->getClientOriginalName(),
            'license_mime'      => $license->getMimeType(),
            'license_data'      => base64_encode($license->get()),
            'status'            => self::STATUS_PENDING,
            'reviewed_by'       => null,
            'reviewed_at'       => null,
            'rejection_reason'  => null,
        ];
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    /** Waiting for the Ministry: the email is confirmed and nobody has decided yet. */
    public function scopeAwaitingReview(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING)
            ->whereHas('user', fn ($u) => $u->whereNotNull('email_verified_at'));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function getOrganizationTypeLabelAttribute(): string
    {
        return __(self::ORGANIZATION_TYPES[$this->organization_type] ?? $this->organization_type);
    }
}
