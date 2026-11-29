<?php

namespace App\Models;

use Database\Factories\OrganizationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Organization extends Model
{
    /** @use HasFactory<OrganizationFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'is_company',
        'parent_company_id',
        'contact_email',
        'status',
        'subscription_plan_id',
        'subscription_status',
        'payment_status',
        'subscription_renews_at',
    ];

    protected function casts(): array
    {
        return [
            'is_company' => 'boolean',
            'subscription_renews_at' => 'date',
        ];
    }

    public function subscriptionPlan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class);
    }

    public function parentCompany(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_company_id');
    }

    public function contractors(): HasMany
    {
        return $this->hasMany(self::class, 'parent_company_id')->where('is_company', false);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
