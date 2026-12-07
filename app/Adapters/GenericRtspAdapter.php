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
        $username = $credentials['username'] ?? '';
        $password = $credentials['password'] ?? '';
        $host = $device->ip_address;
        $port = $device->port ?? 554;
        $channel = $credentials['channel'] ?? 1;

        $rtspUrl = "rtsp://{$username}:{$password}@{$host}:{$port}/stream?channel={$channel}";

        try {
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
                        'url' => $rtspUrl,
                    ],
                ];
            }

            return [
                'ok' => false,
                'error' => 'FFprobe failed: ' . $result->errorOutput(),
            ];
        } catch (ProcessFailedException $e) {
            Log::warning('Generic RTSP test connection failed', [
                'device_id' => $device->id,
                'error' => $e->getMessage(),
            ]);

            return ['ok' => false, 'error' => $e->getMessage()];
        } catch (\Throwable $e) {
            Log::warning('Generic RTSP test connection failed', [
                'device_id' => $device->id,
                'error' => $e->getMessage(),
            ]);

            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    public function discoverChannels(Device $device, array $credentials): array
    {
        // Generic RTSP has no channel discovery capability
        // Return a single channel placeholder
        $username = $credentials['username'] ?? '';
        $password = $credentials['password'] ?? '';
        $host = $device->ip_address;
        $port = $device->port ?? 554;

        $rtspUrl = "rtsp://{$username}:{$password}@{$host}:{$port}/stream";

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
}
