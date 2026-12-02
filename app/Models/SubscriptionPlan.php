<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SubscriptionPlan extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'monthly_price',
        'annual_price',
        'monthly_quota',
        'bulk_verification',
        'api_access',
        'priority_support',
        'detailed_reports',
        'fraud_alerts',
        'talent_search',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'monthly_price' => 'decimal:2',
        'annual_price' => 'decimal:2',
        'monthly_quota' => 'integer',
        'bulk_verification' => 'boolean',
        'api_access' => 'boolean',
        'priority_support' => 'boolean',
        'detailed_reports' => 'boolean',
        'fraud_alerts' => 'boolean',
        'talent_search' => 'boolean',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    /**
     * Get subscriptions using this plan.
     */
    public function subscriptions()
    {
        return $this->hasMany(EmployerSubscription::class, 'plan_type', 'slug');
    }

    /**
     * Scope to get only active plans.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to order by sort order.
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order');
    }

    /**
     * Get annual price as formatted string.
     */
    public function getFormattedMonthlyPriceAttribute(): string
    {
        return number_format($this->monthly_price, 2) . ' ETB';
    }

    /**
     * Get annual price as formatted string.
     */
    public function getFormattedAnnualPriceAttribute(): string
    {
        return number_format($this->annual_price, 2) . ' ETB';
    }

    /**
     * Calculate annual savings percentage.
     */
    public function getAnnualSavingsPercentAttribute(): int
    {
        if ($this->monthly_price == 0) {
            return 0;
        }
        
        $monthlyTotal = $this->monthly_price * 12;
        $savings = $monthlyTotal - $this->annual_price;
        
        return (int) round(($savings / $monthlyTotal) * 100);
    }

    /**
     * Get list of features as array.
     */
    public function getFeaturesAttribute(): array
    {
        $features = [
            $this->monthly_quota . ' verifications/month',
        ];

        if ($this->bulk_verification) {
            $features[] = 'Bulk verification';
        }

        if ($this->api_access) {
            $features[] = 'API access';
        }

        if ($this->priority_support) {
            $features[] = 'Priority support';
        }

        if ($this->detailed_reports) {
            $features[] = 'Detailed reports';
        }

        if ($this->fraud_alerts) {
            $features[] = 'Fraud alerts';
        }

        if ($this->talent_search) {
            $features[] = 'Find verified graduates';
        }

        return $features;
    }
}
