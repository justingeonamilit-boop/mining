<?php

namespace App\Models;

use App\Support\TenantAccess;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceLog extends Model
{
    protected $fillable = [
        'organization_id',
        'employee_id',
        'worker_id',
        'name',
        'department',
        'location',
        'status',
        'checked_in_at',
        'checked_out_at',
        'duration_minutes',
    ];

    protected $casts = [
        'checked_in_at' => 'datetime',
        'checked_out_at' => 'datetime',
    ];

    public function worker(): BelongsTo
    {
        return $this->belongsTo(Worker::class);
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    protected static function booted(): void
    {
        static::creating(function (self $attendanceLog): void {
            $attendanceLog->organization_id ??= request()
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
