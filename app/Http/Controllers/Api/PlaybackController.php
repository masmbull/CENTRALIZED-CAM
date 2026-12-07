<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Camera;
use App\Models\PlaybackSession;
use App\Models\RecordingSource;
use App\Models\User;
use App\Services\DeviceIntegrationService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class PlaybackController extends Controller
{
    public function getUrl(Request $request, Camera $camera, DeviceIntegrationService $integration): JsonResponse
    {
        $this->authorize('view', $camera);

        $segmentId = $request->query('segment_id');
        $time = $request->query('time');

        if (!$segmentId && !$time) {
            return response()->json([
                'message' => 'segment_id or time query parameter is required',
            ], 400);
        }

        $credential = $camera->device->credential;
        if (!$credential) {
            return response()->json([
                'message' => 'No credentials configured for camera',
            ], 400);
        }

        $credentials = [
            'username' => $credential->username,
            'password' => $credential->password,
            'rtsp_url' => $credential->rtsp_url,
            'channel' => $camera->channel,
        ];

        $result = $integration->getPlaybackUrl($camera, $segmentId ?? $time, $credentials);

        if (!$result['ok']) {
            return response()->json([
                'camera_id' => $camera->id,
                'url' => null,
                'error' => $result['error'] ?? 'Failed to get playback URL',
                'unsupported' => $result['unsupported'] ?? false,
            ], $result['unsupported'] ?? false ? 422 : 400);
        }

        // Create playback session
        $source = $camera->recordingSource;
        $session = PlaybackSession::create([
            'camera_id' => $camera->id,
            'user_id' => $request->user()->id,
            'source_id' => $source?->id,
            'status' => 'active',
            'started_at' => now(),
            'segment_url' => $result['url'],
            'token' => bin2hex(random_bytes(32)),
        ]);

        return response()->json([
            'camera_id' => $camera->id,
            'url' => $result['url'],
            'session_id' => $session->id,
            'token' => $session->token,
            'unsupported' => false,
        ]);
    }

    public function createSession(Request $request): JsonResponse
    {
        $request->validate([
            'camera_id' => ['required', 'string', 'uuid'],
            'source_id' => ['nullable', 'string', 'uuid'],
        ]);

        $camera = Camera::find($request->camera_id);

        if (!$camera) {
            return response()->json(['message' => 'Camera not found'], 404);
        }

        $this->authorize('view', $camera);

        $session = PlaybackSession::create([
            'camera_id' => $camera->id,
            'user_id' => $request->user()->id,
            'source_id' => $request->source_id,
            'status' => 'active',
            'started_at' => now(),
            'segment_url' => null,
            'token' => bin2hex(random_bytes(32)),
        ]);

        return response()->json([
            'session_id' => $session->id,
            'token' => $session->token,
            'status' => $session->status,
        ], 201);
    }

    public function show(Request $request, PlaybackSession $session): JsonResponse
    {
        $this->authorize('view', $session->camera);

        return response()->json([
            'id' => $session->id,
            'camera_id' => $session->camera_id,
            'status' => $session->status,
            'started_at' => $session->started_at?->toISOString(),
            'ended_at' => $session->ended_at?->toISOString(),
            'segment_url' => $session->segment_url,
            'token' => $session->token,
        ]);
    }
}
