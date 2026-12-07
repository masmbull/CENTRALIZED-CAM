<?php

namespace App\Services;

use App\Models\Camera;
use App\Models\CameraStream;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class MediaMtxService
{
    protected string $baseUrl;
    protected string $user;
    protected string $password;

    public function __construct()
    {
        $this->baseUrl = rtrim(config('services.mediamtx.api_url', ''), '/');
        $this->user = config('services.mediamtx.api_user');
        $this->password = config('services.mediamtx.api_password');
    }

    /**
     * Build the MediaMTX control API URL for a given path/action.
     */
    protected function apiUrl(string $path = ''): string
    {
        return $this->baseUrl . '/' . ltrim($path, '/');
    }

    /**
     * List all paths/streams on MediaMTX.
     */
    public function listPaths(): array
    {
        $response = Http::withBasicAuth($this->user, $this->password)
            ->timeout(10)
            ->get($this->apiUrl('v3/paths/list'));

        if (! $response->successful()) {
            Log::error('MediaMTX list paths failed', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return [];
        }

        return $response->json('items', []);
    }

    /**
     * Create a path on MediaMTX sourcing an RTSP URL.
     * The path is created but not started until startPath() is called.
     */
    public function createPath(string $name, string $rtspUrl, array $options = []): array
    {
        $payload = array_merge([
            'source' => $rtspUrl,
            'sourceOnDemand' => true,
            'sourceOnDemandStartTimeout' => '10s',
            'sourceOnDemandCloseAfter' => '1m',
            'webRTC' => true,
            'hls' => true,
            'record' => false,
        ], $options);

        $response = Http::withBasicAuth($this->user, $this->password)
            ->timeout(10)
            ->post($this->apiUrl('v3/paths/create'), array_merge(['name' => $name], $payload));

        if (! $response->successful()) {
            Log::error('MediaMTX create path failed', [
                'path' => $name,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return ['ok' => false, 'error' => $response->body()];
        }

        return ['ok' => true, 'path' => $name];
    }

    /**
     * Start a path (begin ingesting the RTSP source).
     */
    public function startPath(string $name): array
    {
        $response = Http::withBasicAuth($this->user, $this->password)
            ->timeout(10)
            ->post($this->apiUrl('v3/paths/start'), ['name' => $name]);

        if (! $response->successful()) {
            Log::error('MediaMTX start path failed', [
                'path' => $name,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return ['ok' => false, 'error' => $response->body()];
        }

        return ['ok' => true];
    }

    /**
     * Stop a path (stop ingesting, release RTSP connection).
     */
    public function stopPath(string $name): array
    {
        $response = Http::withBasicAuth($this->user, $this->password)
            ->timeout(10)
            ->post($this->apiUrl('v3/paths/stop'), ['name' => $name]);

        if (! $response->successful()) {
            Log::error('MediaMTX stop path failed', [
                'path' => $name,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return ['ok' => false, 'error' => $response->body()];
        }

        return ['ok' => true];
    }

    /**
     * Delete a path entirely.
     */
    public function deletePath(string $name): array
    {
        $response = Http::withBasicAuth($this->user, $this->password)
            ->timeout(10)
            ->post($this->apiUrl('v3/paths/delete'), ['name' => $name]);

        if (! $response->successful()) {
            Log::error('MediaMTX delete path failed', [
                'path' => $name,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return ['ok' => false, 'error' => $response->body()];
        }

        return ['ok' => true];
    }

    /**
     * Get path details (configured source, readers, etc).
     */
    public function getPath(string $name): array
    {
        $response = Http::withBasicAuth($this->user, $this->password)
            ->timeout(10)
            ->get($this->apiUrl('v3/paths/get'), ['name' => $name]);

        if (! $response->successful()) {
            return ['ok' => false, 'error' => $response->body()];
        }

        return ['ok' => true, 'data' => $response->json()];
    }

    /**
     * Allocate a MediaMTX path + stream record for a camera.
     * Creates a CameraStream row and the MediaMTX path (without starting ingest).
     */
    public function allocateStream(Camera $camera, string $streamType = 'main'): CameraStream
    {
        $pathName = 'cctv_' . $camera->id . '_' . $streamType;

        // RTSP source URL built server-side from encrypted credentials — never exposed to frontend.
        $rtspUrl = $this->buildRtspUrl($camera, $streamType);

        $this->createPath($pathName, $rtspUrl, [
            'sourceOnDemandCloseAfter' => '2m',
        ]);

        $stream = CameraStream::updateOrCreate(
            ['camera_id' => $camera->id, 'stream_type' => $streamType],
            [
                'mediamtx_path' => $pathName,
                'webrtc_endpoint' => $this->webrtcUrl($pathName),
                'hls_endpoint' => $this->hlsUrl($pathName),
                'is_active' => false,
                'active_viewers' => 0,
            ]
        );

        return $stream->fresh();
    }

    /**
     * Start ingesting a camera stream's RTSP source on MediaMTX.
     */
    public function startStream(CameraStream $stream): array
    {
        $result = $this->startPath($stream->mediamtx_path);

        if ($result['ok']) {
            $stream->update([
                'is_active' => true,
                'last_started_at' => now(),
            ]);
        }

        return $result;
    }

    /**
     * Stop ingesting a camera stream's RTSP source on MediaMTX.
     */
    public function stopStream(CameraStream $stream): array
    {
        $result = $this->stopPath($stream->mediamtx_path);

        if ($result['ok']) {
            $stream->update([
                'is_active' => false,
                'last_stopped_at' => now(),
                'active_viewers' => 0,
            ]);
        }

        return $result;
    }

    /**
     * Release (delete) a stream's MediaMTX path and remove the stream record.
     */
    public function releaseStream(CameraStream $stream): bool
    {
        $this->deletePath($stream->mediamtx_path);
        $stream->delete();

        return true;
    }

    /**
     * Increment the active viewer count for a stream.
     */
    public function addViewer(CameraStream $stream): void
    {
        $stream->increment('active_viewers');
    }

    /**
     * Decrement the active viewer count for a stream.
     */
    public function removeViewer(CameraStream $stream): void
    {
        $stream->decrement('active_viewers');
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    public function buildRtspUrl(Camera $camera, string $streamType): string
    {
        $credential = $camera->device->credential;
        $ref = $streamType === 'sub'
            ? $camera->substream_url_ref
            : $camera->mainstream_url_ref;

        if (filled($ref)) {
            return $credential
                ? $this->addCredentials($ref, $credential->username, $credential->password)
                : $ref;
        }

        if ($credential) {
            if (filled($credential->rtsp_url)) {
                $template = str_replace(
                    ['{channel}', '{subtype}'],
                    [(string) $camera->channel, $streamType === 'sub' ? '1' : '0'],
                    $credential->rtsp_url
                );

                return $this->addCredentials($template, $credential->username, $credential->password);
            }

            $host = $camera->device->ip_address;
            $port = $camera->device->port;
            $channel = $camera->channel;

            return sprintf(
                'rtsp://%s:%s@%s:%d/stream?channel=%d&subtype=%d',
                rawurlencode($credential->username),
                rawurlencode($credential->password),
                $host,
                $port,
                $channel,
                $streamType === 'sub' ? 1 : 0
            );
        }

        return $ref ?? '';
    }

    private function addCredentials(string $url, string $username, string $password): string
    {
        $parts = parse_url($url);
        if (! is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            return $url;
        }

        $authority = rawurlencode($username) . ':' . rawurlencode($password) . '@';
        $host = $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '');
        $path = $parts['path'] ?? '';
        $query = isset($parts['query']) ? '?' . $parts['query'] : '';

        return "{$parts['scheme']}://{$authority}{$host}{$path}{$query}";
    }

    protected function webrtcUrl(string $pathName): string
    {
        // WebRTC signaling uses plain HTTP(S) SDP exchange with MediaMTX.
        $scheme = parse_url(config('app.url', 'http://localhost'), PHP_URL_SCHEME) ?: 'http';
        $host = parse_url(config('app.url', 'http://localhost'), PHP_URL_HOST) ?: 'localhost';
        $port = config('services.mediamtx.api_port', 8889);

        return sprintf('%s://%s:%d/webRTC/%s', $scheme, $host, $port, $pathName);
    }

    protected function hlsUrl(string $pathName): string
    {
        return sprintf('%s/hls/%s/index.m3u8',
            rtrim(config('app.url', 'http://localhost'), '/'),
            $pathName
        );
    }
}
