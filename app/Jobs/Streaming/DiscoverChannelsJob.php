<?php

namespace App\Jobs\Streaming;

use App\Models\Camera;
use App\Models\Device;
use App\Models\User;
use App\Services\DeviceIntegrationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class DiscoverChannelsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, SerializesModels;

    public int $tries = 3;
    public int $timeout = 120;

    public function __construct(
        public string $deviceId,
        public ?string $userId = null,
    ) {}

    public function handle(DeviceIntegrationService $integration): void
    {
        $device = Device::find($this->deviceId);

        if (! $device) {
            Log::error("DiscoverChannelsJob: Device {$this->deviceId} not found");
            return;
        }

        $credential = $device->credential;
        if (! $credential) {
            Log::warning("DiscoverChannelsJob: No credentials for device {$this->deviceId}");
            return;
        }

        $credentials = [
            'username' => $credential->username,
            'password' => $credential->password,
            'rtsp_url' => $credential->rtsp_url,
            'channel' => 1,
        ];

        $result = $integration->discoverChannels($device, $credentials);

        if (! $result['ok']) {
            Log::error("DiscoverChannelsJob: Failed for device {$this->deviceId}", [
                'error' => $result['error'] ?? 'unknown',
            ]);

            $device->update([
                'status' => 'error',
                'last_error' => $result['error'] ?? 'Channel discovery failed',
            ]);

            return;
        }

        $channels = $result['channels'] ?? [];

        foreach ($channels as $channel) {
            Camera::updateOrCreate(
                [
                    'device_id' => $device->id,
                    'channel' => $channel['channel'],
                ],
                [
                    'location_id' => $device->location_id,
                    'name' => $channel['name'] ?? "Channel {$channel['channel']}",
                    'mainstream_url_ref' => $channel['mainstream_url_ref'] ?? null,
                    'substream_url_ref' => $channel['substream_url_ref'] ?? null,
                    'supported_protocols' => $channel['supported_protocols'] ?? ['rtsp'],
                    'recording_capable' => $device->recording_capable,
                    'connection_status' => 'online',
                    'streaming_status' => 'stopped',
                ]
            );
        }

        $device->update([
            'status' => 'online',
            'last_error' => null,
            'last_connected_at' => now(),
        ]);

        Log::info("DiscoverChannelsJob: Discovered " . count($channels) . " channels for device {$this->deviceId}");
    }

    public function failed(\Throwable $exception): void
    {
        $device = Device::find($this->deviceId);
        if ($device) {
            $device->update([
                'status' => 'error',
                'last_error' => $exception->getMessage(),
            ]);
        }

        Log::error("DiscoverChannelsJob failed for device {$this->deviceId}: " . $exception->getMessage());
    }
}
