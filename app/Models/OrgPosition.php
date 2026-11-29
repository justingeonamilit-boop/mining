<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrgPosition extends Model
{
    protected $fillable = [
        'name',
        'level',
        'parent_id',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(OrgPosition::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(OrgPosition::class, 'parent_id');
    }

    public function workers(): HasMany
    {
        return $this->hasMany(Worker::class, 'org_position_id');
    }
}
