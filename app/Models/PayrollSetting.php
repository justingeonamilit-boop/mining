<?php

namespace App\Models;

use App\Support\TenantAccess;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayrollSetting extends Model
{
    protected $fillable = [
        'organization_id',
        'payday',
        'tax_rate',
        'sss_rate',
        'philhealth_rate',
        'pagibig_rate',
        'overtime_rate',
        'working_hours_per_day',
        'working_days_per_week',
    ];

    protected $casts = [
        'payday' => 'integer',
        'tax_rate' => 'decimal:2',
        'sss_rate' => 'decimal:2',
        'philhealth_rate' => 'decimal:2',
        'pagibig_rate' => 'decimal:2',
        'overtime_rate' => 'decimal:2',
        'working_hours_per_day' => 'integer',
        'working_days_per_week' => 'integer',
    ];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    protected static function booted(): void
    {
        static::creating(function (self $payrollSetting): void {
            $payrollSetting->organization_id ??= request()
                ? TenantAccess::organizationIdFor(request())
                : auth()->user()?->organization_id;
        });

        static::addGlobalScope('organization', function (Builder $query): void {
            $organizationId = request()
                ? TenantAccess::organizationIdFor(request())
                : auth()->user()?->organization_id;

            if ($organizationId !== null) {
                $query->where('organization_id', $organizationId);
            }
        });
    }
}
