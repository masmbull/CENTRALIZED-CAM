<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Camera;
use App\Models\RecordingSource;
use App\Services\DeviceIntegrationService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class RecordingController extends Controller
{
    public function search(Request $request, Camera $camera, DeviceIntegrationService $integration): JsonResponse
    {
        $this->authorize('view', $camera);

        $start = $request->query('start', now()->subHours(24)->toISOString());
        $end = $request->query('end', now()->toISOString());

        $existingSource = $camera->recordingSource;
        if ($existingSource && !($existingSource->config['unsupported'] ?? false)) {
            $segments = $existingSource->config['segments'] ?? [];

            return response()->json([
                'camera_id' => $camera->id,
                'start' => $start,
                'end' => $end,
                'segments' => $segments,
                'total' => count($segments),
                'cached' => true,
            ]);
        }

        $credential = $camera->device->credential;
        if (!$credential) {
            return response()->json([
                'camera_id' => $camera->id,
                'start' => $start,
                'end' => $end,
                'segments' => [],
                'total' => 0,
                'error' => 'No credentials configured',
            ], 400);
        }

        $credentials = [
            'username' => $credential->username,
            'password' => $credential->password,
            'rtsp_url' => $credential->rtsp_url,
            'channel' => $camera->channel,
        ];

        $result = $integration->searchRecordings($camera, \Illuminate\Support\Carbon::parse($start), \Illuminate\Support\Carbon::parse($end), $credentials);

        if (!$result['ok']) {
            return response()->json([
                'camera_id' => $camera->id,
                'start' => $start,
                'end' => $end,
                'segments' => [],
                'total' => 0,
                'error' => $result['error'] ?? 'Recording search failed',
                'unsupported' => $result['unsupported'] ?? false,
            ], $result['unsupported'] ?? false ? 422 : 400);
        }

        $segments = $result['segments'] ?? [];

        // Store recording source
        RecordingSource::updateOrCreate(
            ['camera_id' => $camera->id],
            [
                'device_id' => $camera->device_id,
                'source_type' => $result['unsupported'] ?? false ? 'dvr_nvr' : 'vendor',
                'adapter_type' => $camera->device->protocol,
                'config' => [
                    'segments' => $segments,
                    'search_start' => $start,
                    'search_end' => $end,
                    'unsupported' => $result['unsupported'] ?? false,
                ],
            ]
        );

        return response()->json([
            'camera_id' => $camera->id,
            'start' => $start,
            'end' => $end,
            'segments' => $segments,
            'total' => count($segments),
            'cached' => false,
            'unsupported' => $result['unsupported'] ?? false,
        ]);
    }
}
