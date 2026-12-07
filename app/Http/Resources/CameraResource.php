<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CameraResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'device_id' => $this->device_id,
            'location_id' => $this->location_id,
            'name' => $this->name,
            'channel' => $this->channel,
            // URL references WITHOUT credentials — frontend never sees RTSP credentials
            'mainstream_url_ref' => $this->safeUrlReference($this->mainstream_url_ref),
            'substream_url_ref' => $this->safeUrlReference($this->substream_url_ref),
            'connection_status' => $this->connection_status,
            'streaming_status' => $this->streaming_status,
            'recording_capable' => $this->recording_capable,
            'supported_protocols' => $this->supported_protocols,
            'last_health_check_at' => $this->last_health_check_at?->toISOString(),
            'notes' => $this->notes,
            'device' => $this->whenLoaded('device', fn () => $this->device->only(['id', 'name', 'manufacturer', 'type', 'status'])),
            'location' => $this->whenLoaded('location', fn () => $this->location->only(['id', 'name', 'type'])),
            'stream' => $this->whenLoaded('stream', fn () => [
                'mediamtx_path' => $this->stream?->mediamtx_path,
                'webrtc_endpoint' => $this->stream?->webrtc_endpoint,
                'hls_endpoint' => $this->stream?->hls_endpoint,
                'is_active' => $this->stream?->is_active,
                'active_viewers' => $this->stream?->active_viewers,
            ]),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }

    private function safeUrlReference(?string $url): ?string
    {
        if (blank($url)) {
            return null;
        }

        $parts = parse_url($url);
        if (! is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            return null;
        }

        $host = $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '');
        $path = $parts['path'] ?? '';
        $query = isset($parts['query']) ? '?' . $parts['query'] : '';

        return "{$parts['scheme']}://{$host}{$path}{$query}";
    }
}
