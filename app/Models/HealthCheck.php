<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Model;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class HealthCheck extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'target_type',
        'target_id',
        'status',
        'latency_ms',
        'error_message',
        'checked_at',
    ];

    protected $casts = [
        'latency_ms' => 'integer',
        'checked_at' => 'datetime',
    ];

    public function target()
    {
        return $this->morphTo();
    }
}

