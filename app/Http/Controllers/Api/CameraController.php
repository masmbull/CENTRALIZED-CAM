<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Camera\CameraRequest;
use App\Http\Resources\CameraResource;
use App\Jobs\Streaming\SearchRecordingsJob;
use App\Models\Camera;
use App\Models\RecordingSource;
use App\Services\DeviceIntegrationService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class CameraController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Camera::with('device', 'location', 'stream');

        // Authorization filter: users only see cameras they're permitted to view,
        // unless they have global camera.view permission.
        $user = $request->user();

        if (! $user->can('view-any', Camera::class)) {
            $query->where(function ($q) use ($user) {
                $q->where('location_id', 'IN', fn ($sub) => $sub->from('user_location_permissions')
                    ->select('location_id')->where('user_id', $user->id))
                    ->orWhere('id', 'IN', fn ($sub) => $sub->from('user_camera_permissions')
                        ->select('camera_id')->where('user_id', $user->id));
            });
        }

        if ($request->filled('location_id')) {
            $query->where('location_id', $request->location_id);
        }
        if ($request->filled('device_id')) {
            $query->where('device_id', $request->device_id);
        }
        if ($request->filled('streaming_status')) {
            $query->where('streaming_status', $request->streaming_status);
        }

        $cameras = $query->paginate(25);

        return response()->json(CameraResource::collection($cameras)->additional([
            'meta' => $cameras->only(['current_page', 'last_page', 'per_page', 'total']),
        ]));
    }

    public function store(CameraRequest $request): JsonResponse
    {
        $camera = Camera::create($request->validated());

        return response()->json(new CameraResource($camera->load('device', 'location')), 201);
    }

    public function show(Request $request, Camera $camera): JsonResponse
    {
        $this->authorize('view', $camera);

        return response()->json(new CameraResource($camera->load('device', 'location', 'stream')));
    }

    public function update(CameraRequest $request, Camera $camera): JsonResponse
    {
        $this->authorize('update', $camera);

        $camera->update($request->validated());

        return response()->json(new CameraResource($camera->load('device', 'location')));
    }

    public function destroy(Camera $camera): JsonResponse
    {
        $this->authorize('delete', $camera);

        $camera->delete();

        return response()->json(['message' => 'Camera deleted']);
    }

    public function recordings(Request $request, Camera $camera): JsonResponse
    {
        $start = $request->query('start', now()->subHours(24)->toISOString());
        $end = $request->query('end', now()->toISOString());

        $existingSource = $camera->recordingSource;
        if ($existingSource && !$existingSource->config['unsupported'] ?? false) {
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
        if (! $credential) {
            return response()->json([
                'camera_id' => $camera->id,
                'start' => $start,
                'end' => $end,
                'segments' => [],
                'total' => 0,
                'error' => 'No credentials configured',
            ], 400);
        }

        SearchRecordingsJob::dispatch($camera->id, $start, $end, $request->user()->id);

        return response()->json([
            'camera_id' => $camera->id,
            'start' => $start,
            'end' => $end,
            'segments' => [],
            'total' => 0,
            'message' => 'Recording search queued',
        ]);
    }
}
