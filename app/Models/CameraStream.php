<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Model;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class CameraStream extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'camera_id',
        'stream_type',
        'mediamtx_path',
        'webrtc_endpoint',
        'hls_endpoint',
        'active_viewers',
        'is_active',
        'last_started_at',
        'last_stopped_at',
    ];

    protected $casts = [
        'active_viewers' => 'integer',
        'is_active' => 'boolean',
        'last_started_at' => 'datetime',
        'last_stopped_at' => 'datetime',
    ];

    public function camera(): BelongsTo
    {
        return $this->belongsTo(Camera::class);
    }
}

