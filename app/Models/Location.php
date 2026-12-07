<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Model;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class Location extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'company_id',
        'name',
        'type',
        'address',
        'path',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'company_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Location::class, 'company_id');
    }

    public function devices(): HasMany
    {
        return $this->hasMany(Device::class);
    }

    public function cameras(): HasMany
    {
        return $this->hasMany(Camera::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_location_permissions');
    }
}

