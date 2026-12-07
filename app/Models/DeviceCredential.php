<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Model;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class DeviceCredential extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'device_id',
        'username',
        'password',
        'rtsp_url',
        'credential_version',
    ];

    protected $hidden = [
        'encrypted_username',
        'encrypted_password',
        'encrypted_rtsp_url',
    ];

    protected $casts = [
        'credential_version' => 'integer',
    ];

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    public function getUsernameAttribute($value = null): string
    {
        return decrypt($this->attributes['encrypted_username']);
    }

    public function setUsernameAttribute($value): void
    {
        $this->attributes['encrypted_username'] = encrypt($value);
    }

    public function getPasswordAttribute($value = null): string
    {
        return decrypt($this->attributes['encrypted_password']);
    }

    public function setPasswordAttribute($value): void
    {
        $this->attributes['encrypted_password'] = encrypt($value);
    }

    public function getRtspUrlAttribute($value = null): ?string
    {
        $encryptedUrl = $this->attributes['encrypted_rtsp_url'] ?? null;
        if (blank($encryptedUrl)) {
            return null;
        }

        return decrypt($encryptedUrl);
    }

    public function setRtspUrlAttribute(?string $value): void
    {
        $this->attributes['encrypted_rtsp_url'] = blank($value) ? null : encrypt($value);
    }
}

