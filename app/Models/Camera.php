<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Model;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class Camera extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'device_id',
        'location_id',
        'name',
        'channel',
        'mainstream_url_ref',
        'substream_url_ref',
        'connection_status',
        'streaming_status',
        'recording_capable',
        'supported_protocols',
        'last_health_check_at',
        'notes',
    ];

    protected $casts = [
        'channel' => 'integer',
        'recording_capable' => 'boolean',
        'supported_protocols' => 'array',
        'last_health_check_at' => 'datetime',
    ];

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function stream(): HasOne
    {
        return $this->hasOne(CameraStream::class);
    }

    public function recordingSource(): HasOne
    {
        return $this->hasOne(RecordingSource::class);
    }

    public function playbackSessions(): HasMany
    {
        return $this->hasMany(PlaybackSession::class);
    }

    public function healthChecks(): HasMany
    {
        return $this->morphMany(HealthCheck::class, 'target');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_camera_permissions');
    }
}

