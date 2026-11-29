<?php

namespace App\Models;

use App\Support\TenantAccess;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Storage;

class Worker extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'organization_id',
        'employee_id',
        'name',
        'department',
        'position',
        'title',
        'location',
        'birthdate',
        'status',
        'base_salary',
        'deductions',
        'profile_picture',
        'last_absence_deduction_on',
        'emergency_contact_name',
        'emergency_contact_relationship',
        'emergency_contact_phone',
        'org_position_id',
        'work_days',
        'shift_start_time',
        'shift_end_time',
        'shift_break_minutes',
    ];

    protected $casts = [
        'birthdate' => 'date',
        'last_absence_deduction_on' => 'date',
        'work_days' => 'array',
        'shift_break_minutes' => 'integer',
    ];

    protected $appends = ['profile_picture_url'];

    protected function profilePictureUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->profile_picture
            ? Storage::disk('public')->temporaryUrl($this->profile_picture, now()->addHour())
            : null);
    }

    public function user(): HasOne
    {
        return $this->hasOne(User::class, 'employee_id', 'employee_id');
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function orgPosition(): BelongsTo
    {
        return $this->belongsTo(OrgPosition::class, 'org_position_id');
    }

    protected static function booted(): void
    {
        static::creating(function (self $worker): void {
            $worker->organization_id ??= request()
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
