<?php

namespace App\Jobs\Streaming;

use App\Models\Camera;
use App\Models\Device;
use App\Models\PlaybackSession;
use App\Models\RecordingSource;
use App\Models\User;
use App\Services\DeviceIntegrationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

class SearchRecordingsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, SerializesModels;

    public int $tries = 3;
    public int $timeout = 120;

    public function __construct(
        public string $cameraId,
        public string $startTime,
        public string $endTime,
        public ?string $userId = null,
    ) {}

    public function handle(DeviceIntegrationService $integration): void
    {
        $camera = Camera::with('device.credential')->find($this->cameraId);

        if (! $camera) {
            Log::error("SearchRecordingsJob: Camera {$this->cameraId} not found");
            return;
        }

        $credential = $camera->device->credential;
        if (! $credential) {
            Log::warning("SearchRecordingsJob: No credentials for camera {$this->cameraId}");
            return;
        }

        $credentials = [
            'username' => $credential->username,
            'password' => $credential->password,
            'rtsp_url' => $credential->rtsp_url,
            'channel' => $camera->channel,
        ];

        $start = Carbon::parse($this->startTime);
        $end = Carbon::parse($this->endTime);

        $result = $integration->searchRecordings($camera, $start, $end, $credentials);

        if (! $result['ok']) {
            Log::error("SearchRecordingsJob: Failed for camera {$this->cameraId}", [
                'error' => $result['error'] ?? 'unknown',
            ]);

            return;
        }

        $segments = $result['segments'] ?? [];

        // Create or update recording source
        $recordingSource = RecordingSource::updateOrCreate(
            ['camera_id' => $camera->id],
            [
                'device_id' => $camera->device_id,
                'source_type' => $result['unsupported'] ?? false ? 'dvr_nvr' : 'vendor',
                'adapter_type' => $camera->device->protocol,
                'config' => [
                    'segments' => $segments,
                    'search_start' => $this->startTime,
                    'search_end' => $this->endTime,
                    'unsupported' => $result['unsupported'] ?? false,
                ],
            ]
        );

        // Create playback session for the user
        if ($this->userId) {
            PlaybackSession::create([
                'camera_id' => $camera->id,
                'user_id' => $this->userId,
                'source_id' => $recordingSource->id,
                'status' => $result['unsupported'] ?? false ? 'failed' : 'active',
                'started_at' => now(),
                'segment_url' => null,
                'token' => bin2hex(random_bytes(32)),
            ]);
        }

        Log::info("SearchRecordingsJob: Found " . count($segments) . " segments for camera {$this->cameraId}");
    }

    public function failed(\Throwable $exception): void
    {
        Log::error("SearchRecordingsJob failed for camera {$this->cameraId}: " . $exception->getMessage());
    }
}
