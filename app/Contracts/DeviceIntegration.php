<?php

namespace App\Contracts;

use App\Models\Camera;
use App\Models\Device;
use Illuminate\Support\Carbon;

interface DeviceIntegration
{
    /**
     * Test connectivity to the device and return latency + error info.
     *
     * @return array{ok: bool, latency_ms?: int, error?: string, details?: array}
     */
    public function testConnection(Device $device, array $credentials): array;

    /**
     * Discover channels/cameras on the device.
     *
     * @return array{ok: bool, channels: array, error?: string}
     *   Each channel: ['channel' => int, 'name' => string, 'mainstream_url_ref' => string|null, 'substream_url_ref' => string|null, 'supported_protocols' => array]
     */
    public function discoverChannels(Device $device, array $credentials): array;

    /**
     * Search for recording segments on the device for a camera within a time range.
     *
     * @return array{ok: bool, segments: array, error?: string, unsupported?: bool}
     *   Each segment: ['start' => string|Carbon, 'end' => string|Carbon, 'url' => string|null, 'duration_sec' => int|null]
     */
    public function searchRecordings(Camera $camera, Carbon $start, Carbon $end, array $credentials): array;

    /**
     * Get a playback URL for a specific recording segment or time point.
     *
     * @return array{ok: bool, url?: string, error?: string, unsupported?: bool}
     */
    public function getPlaybackUrl(Camera $camera, string $segmentIdOrTime, array $credentials): array;

    /**
     * Whether this adapter supports recording search/playback.
     */
    public function supportsRecording(): bool;
}
