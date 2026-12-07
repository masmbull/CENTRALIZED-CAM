<?php

namespace App\Jobs\Streaming;

use App\Models\CameraStream;
use App\Services\MediaMtxService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class StopCameraStream implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, SerializesModels;

    public int $tries = 3;
    public int $timeout = 30;

    public function __construct(
        public string $cameraId,
        public string $streamType = 'main',
    ) {}

    public function handle(MediaMtxService $mediaMtx): void
    {
        $stream = CameraStream::where('camera_id', $this->cameraId)
            ->where('stream_type', $this->streamType)
            ->first();

        if (! $stream) {
            Log::warning('StopCameraStream: stream record not found', [
                'camera_id' => $this->cameraId,
                'stream_type' => $this->streamType,
            ]);
            return;
        }

        $result = $mediaMtx->stopStream($stream);

        if ($result['ok']) {
            Log::info('Camera stream stopped', [
                'camera_id' => $this->cameraId,
                'stream_type' => $this->streamType,
            ]);
        } else {
            Log::error('Camera stream stop failed', [
                'camera_id' => $this->cameraId,
                'stream_type' => $this->streamType,
                'error' => $result['error'] ?? 'unknown',
            ]);
        }
    }
}
