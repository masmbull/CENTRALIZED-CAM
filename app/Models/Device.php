<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Model;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class Device extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'location_id',
        'name',
        'manufacturer',
        'model',
        'type',
        'ip_address',
        'port',
        'protocol',
        'onvif_supported',
        'recording_capable',
        'last_connected_at',
        'last_error',
        'status',
        'health_check_interval_sec',
    ];

    protected $casts = [
        'onvif_supported' => 'boolean',
        'recording_capable' => 'boolean',
        'last_connected_at' => 'datetime',
    ];

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function credential(): HasOne
    {
        return $this->hasOne(DeviceCredential::class);
    }

    public function cameras(): HasMany
    {
        return $this->hasMany(Camera::class);
    }

    public function recordingSources(): HasMany
    {
        return $this->hasMany(RecordingSource::class);
    }

    public function healthChecks(): HasMany
    {
        return $this->morphMany(HealthCheck::class, 'target');
    }

    public function scopeOnline($query)
    {
        return $query->where('status', 'online');
    }
}

