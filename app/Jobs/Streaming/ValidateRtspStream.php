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
use Illuminate\Support\Process;
use Symfony\Component\Process\Exception\ProcessFailedException;

class ValidateRtspStream implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, SerializesModels;

    public int $tries = 3;
    public int $timeout = 60;

    public function __construct(
        public Camera $camera,
        public string $streamType = 'main',
    ) {}

    public function handle(MediaMtxService $mediaMtx): void
    {
        $rtspUrl = $mediaMtx->buildRtspUrl($this->camera, $this->streamType);

        if (blank($rtspUrl)) {
            $this->recordFailure('No RTSP URL configured for camera.');
            return;
        }

        // Probe the RTSP source with FFmpeg to verify it is reachable and decodable.
        // We only read a few seconds of frames; we do not keep the connection open.
        $command = sprintf(
            'ffprobe -v error -select_streams v:0 -show_entries stream=codec_name,width,height,r_frame_rate -of default=noprint_wrappers=1 "%s"',
            escapeshellarg($rtspUrl)
        );

        try {
            $result = Process::run($command, timeout: 15);

            if (! $result->successful()) {
                $this->recordFailure(sprintf(
                    'FFprobe failed: %s',
                    $result->errorOutput() ?? 'unknown error'
                ));
                return;
            }

            $output = trim($result->output());
            Log::info('RTSP stream validated', [
                'camera_id' => $this->camera->id,
                'stream_type' => $this->streamType,
                'probe' => $output,
            ]);

            $this->camera->update([
                'connection_status' => 'online',
                'last_error' => null,
            ]);
        } catch (ProcessFailedException $e) {
            $this->recordFailure($e->getMessage());
        } catch (\Throwable $e) {
            $this->recordFailure($e->getMessage());
        }
    }

    protected function recordFailure(string $message): void
    {
        Log::warning('RTSP validation failed', [
            'camera_id' => $this->camera->id,
            'stream_type' => $this->streamType,
            'error' => $message,
        ]);

        $this->camera->update([
            'connection_status' => 'error',
            'last_error' => $message,
        ]);
    }
}
