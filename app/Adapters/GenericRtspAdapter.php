<?php

namespace App\Adapters;

use App\Contracts\DeviceIntegration;
use App\Models\Camera;
use App\Models\Device;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Symfony\Component\Process\Exception\ProcessFailedException;

class GenericRtspAdapter implements DeviceIntegration
{
    protected int $timeout = 15;

    public function testConnection(Device $device, array $credentials): array
    {
        $channel = $credentials['channel'] ?? 1;

        try {
            $rtspUrl = $this->buildRtspUrl($device, $credentials, $channel, true);
            $start = microtime(true);

            $result = Process::run([
                'ffprobe',
                '-v', 'error',
                '-select_streams', 'v:0',
                '-show_entries', 'stream=codec_name,width,height,r_frame_rate',
                '-of', 'json',
                '-rtsp_transport', 'tcp',
                '-timeout', '5000000',
                $rtspUrl,
            ], timeout: $this->timeout);

            $latencyMs = (int) ((microtime(true) - $start) * 1000);

            if ($result->successful()) {
                return [
                    'ok' => true,
                    'latency_ms' => $latencyMs,
                    'details' => [
                        'source' => 'generic_rtsp',
                    ],
                ];
            }

            return [
                'ok' => false,
                'error' => 'The RTSP stream could not be opened. Check the URL, login and network access.',
            ];
        } catch (ProcessFailedException $e) {
            Log::warning('Generic RTSP test connection failed', [
                'device_id' => $device->id,
                'error' => 'RTSP connectivity probe failed.',
            ]);

            return ['ok' => false, 'error' => 'The RTSP stream could not be opened. Check the URL, login and network access.'];
        } catch (\Throwable $e) {
            Log::warning('Generic RTSP test connection failed', [
                'device_id' => $device->id,
                'error' => 'RTSP connectivity probe failed.',
            ]);

            return ['ok' => false, 'error' => 'The RTSP stream could not be opened. Check the URL, login and network access.'];
        }
    }

    public function discoverChannels(Device $device, array $credentials): array
    {
        // Generic RTSP has no channel discovery capability
        // Return a single channel placeholder
        $rtspUrl = $this->buildRtspUrl($device, $credentials, 1, false);

        return [
            'ok' => true,
            'channels' => [
                [
                    'channel' => 1,
                    'name' => 'Channel 1',
                    'mainstream_url_ref' => $rtspUrl,
                    'substream_url_ref' => null,
                    'supported_protocols' => ['rtsp'],
                ],
            ],
        ];
    }

    public function searchRecordings(Camera $camera, Carbon $start, Carbon $end, array $credentials): array
    {
        // Generic RTSP does not support recording search
        return [
            'ok' => false,
            'segments' => [],
            'error' => 'Recording search not supported by generic RTSP adapter',
            'unsupported' => true,
        ];
    }

    public function getPlaybackUrl(Camera $camera, string $segmentIdOrTime, array $credentials): array
    {
        // Generic RTSP does not support playback URL generation
        return [
            'ok' => false,
            'error' => 'Playback URL not supported by generic RTSP adapter',
            'unsupported' => true,
        ];
    }

    public function supportsRecording(): bool
    {
        return false;
    }

    private function buildRtspUrl(Device $device, array $credentials, int $channel, bool $includeCredentials): string
    {
        $url = $credentials['rtsp_url'] ?? null;
        if (filled($url)) {
            $url = str_replace(
                ['{channel}', '{subtype}'],
                [(string) $channel, '0'],
                $url
            );
        } else {
            $url = sprintf('rtsp://%s:%d/stream?channel=%d', $device->ip_address, $device->port ?? 554, $channel);
        }

        $parts = parse_url($url);
        if (! is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            throw new \InvalidArgumentException('A valid RTSP URL is required.');
        }

        $authority = $includeCredentials
            ? rawurlencode($credentials['username'] ?? '') . ':' . rawurlencode($credentials['password'] ?? '') . '@'
            : '';
        $host = $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '');
        $path = $parts['path'] ?? '';
        $query = isset($parts['query']) ? '?' . $parts['query'] : '';

        return "{$parts['scheme']}://{$authority}{$host}{$path}{$query}";
    }
}
