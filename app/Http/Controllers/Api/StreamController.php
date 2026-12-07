<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Camera;
use App\Models\CameraStream;
use App\Jobs\Streaming\StartCameraStream;
use App\Jobs\Streaming\StopCameraStream;
use App\Jobs\Streaming\ValidateRtspStream;
use App\Services\MediaMtxService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class StreamController extends Controller
{
    public function start(Request $request, Camera $camera): JsonResponse
    {
        $streamType = $request->validate([
            'stream_type' => ['sometimes', 'string', 'in:main,sub'],
        ])['stream_type'] ?? 'main';

        // Ensure a stream record exists and start ingesting via MediaMTX.
        app(MediaMtxService::class)->allocateStream($camera, $streamType);

        StartCameraStream::dispatch($camera->id, $streamType);

        return response()->json([
            'message' => 'Stream start requested',
            'camera_id' => $camera->id,
            'stream_type' => $streamType,
        ]);
    }

    public function stop(Request $request, Camera $camera): JsonResponse
    {
        $streamType = $request->validate([
            'stream_type' => ['sometimes', 'string', 'in:main,sub'],
        ])['stream_type'] ?? 'main';

        StopCameraStream::dispatch($camera->id, $streamType);

        return response()->json([
            'message' => 'Stream stop requested',
            'camera_id' => $camera->id,
            'stream_type' => $streamType,
        ]);
    }

    public function status(Camera $camera): JsonResponse
    {
        $streams = CameraStream::where('camera_id', $camera->id)->get();

        return response()->json([
            'camera_id' => $camera->id,
            'connection_status' => $camera->connection_status,
            'streaming_status' => $camera->streaming_status,
            'streams' => $streams->map(fn ($s) => [
                'stream_type' => $s->stream_type,
                'is_active' => $s->is_active,
                'active_viewers' => $s->active_viewers,
                'mediamtx_path' => $s->mediamtx_path,
                'webrtc_endpoint' => $s->webrtc_endpoint,
                'hls_endpoint' => $s->hls_endpoint,
                'last_started_at' => $s->last_started_at?->toISOString(),
                'last_stopped_at' => $s->last_stopped_at?->toISOString(),
            ]),
        ]);
    }

    public function validateRtsp(Request $request, Camera $camera): JsonResponse
    {
        $streamType = $request->query('stream_type', 'main');

        ValidateRtspStream::dispatch($camera, $streamType);

        return response()->json([
            'message' => 'RTSP validation queued',
            'camera_id' => $camera->id,
            'stream_type' => $streamType,
        ]);
    }

    public function active(): JsonResponse
    {
        $streams = CameraStream::where('is_active', true)
            ->with('camera.device')
            ->get();

        return response()->json([
            'active_streams' => $streams->map(fn ($s) => [
                'camera_id' => $s->camera_id,
                'camera_name' => $s->camera->name,
                'stream_type' => $s->stream_type,
                'active_viewers' => $s->active_viewers,
                'webrtc_endpoint' => $s->webrtc_endpoint,
                'hls_endpoint' => $s->hls_endpoint,
            ]),
            'total' => $streams->count(),
        ]);
    }
}
