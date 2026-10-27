<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChatbotFaq extends Model
{
    protected $fillable = ['category', 'keywords', 'language', 'question', 'answer', 'is_active', 'use_count'];

    protected $casts = [
        'keywords'  => 'array',
        'is_active' => 'boolean',
    ];

    const CATEGORIES = [
        'verification' => 'Verification Process',
        'submission'   => 'Credential Submission',
        'process'      => 'Approval Process',
        'institutions' => 'Institutions & Accreditation',
        'fraud'        => 'Fraud & Security',
        'general'      => 'General Information',
    ];

    /** The chatbot caches FAQs (Chatbot\FaqMatcher); refresh it whenever an admin edits one. */
    protected static function booted(): void
    {
        static::saved(fn () => \App\Services\Chatbot\FaqMatcher::forget());
        static::deleted(fn () => \App\Services\Chatbot\FaqMatcher::forget());
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeForLanguage($query, string $lang)
    {
        return $query->where('language', $lang);
    }
}
