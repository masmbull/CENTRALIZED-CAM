<?php

namespace App\Jobs\Streaming;

use App\Models\Camera;
use App\Services\MediaMtxService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class StartCameraStream implements ShouldQueue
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
        $camera = \App\Models\Camera::find($this->cameraId);

        if (! $camera) {
            Log::warning('StartCameraStream: camera not found', ['camera_id' => $this->cameraId]);
            return;
        }

        // Authorization-safe: stream start is orchestrated server-side; the
        // caller must have already been authorized via the API controller.

        $stream = $mediaMtx->allocateStream($camera, $this->streamType);
        $result = $mediaMtx->startStream($stream);

        if ($result['ok']) {
            Log::info('Camera stream started', [
                'camera_id' => $camera->id,
                'stream_type' => $this->streamType,
                'path' => $stream->mediamtx_path,
            ]);
        } else {
            Log::error('Camera stream start failed', [
                'camera_id' => $camera->id,
                'stream_type' => $this->streamType,
                'error' => $result['error'] ?? 'unknown',
            ]);
        }
    }
}
