<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Device\DeviceCredentialRequest;
use App\Http\Requests\Device\DeviceRequest;
use App\Http\Resources\DeviceResource;
use App\Jobs\Streaming\DiscoverChannelsJob;
use App\Jobs\Streaming\ValidateRtspStream;
use App\Models\Device;
use App\Services\DeviceIntegrationService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class DeviceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Device::with('location', 'credential');

        if ($request->filled('location_id')) {
            $query->where('location_id', $request->location_id);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        $devices = $query->paginate(25);

        return response()->json(DeviceResource::collection($devices)->additional([
            'meta' => $devices->only(['current_page', 'last_page', 'per_page', 'total']),
        ]));
    }

    public function store(DeviceRequest $request): JsonResponse
    {
        $device = Device::create($request->validated());

        return response()->json(new DeviceResource($device->load('location')), 201);
    }

    public function show(Request $request, Device $device): JsonResponse
    {
        $this->authorize('view', $device);

        return response()->json(new DeviceResource($device->load('location', 'credential')));
    }

    public function update(DeviceRequest $request, Device $device): JsonResponse
    {
        $this->authorize('update', $device);

        $device->update($request->validated());

        return response()->json(new DeviceResource($device->load('location')));
    }

    public function destroy(Device $device): JsonResponse
    {
        $this->authorize('delete', $device);

        $device->delete();

        return response()->json(['message' => 'Device deleted']);
    }

    public function credentials(DeviceCredentialRequest $request, Device $device): JsonResponse
    {
        $this->authorize('manage-credentials', $device);

        $credential = $device->credential;

        if ($credential) {
            $credential->update($request->validated());
        } else {
            $credential = $device->credential()->create($request->validated());
        }

        return response()->json([
            'message' => 'Credentials saved (encrypted at rest)',
            'credential_version' => $credential->credential_version,
        ]);
    }

    public function testConnection(Request $request, Device $device): JsonResponse
    {
        $this->authorize('test-connection', $device);

        // Validate RTSP connectivity for each camera on the device.
        foreach ($device->cameras as $camera) {
            ValidateRtspStream::dispatch($camera, 'main');
        }

        return response()->json([
            'message' => 'Connection test queued for device cameras',
            'device_id' => $device->id,
        ]);
    }

    public function discoverChannels(Request $request, Device $device, DeviceIntegrationService $integration): JsonResponse
    {
        $this->authorize('discover-channels', $device);

        $credential = $device->credential;
        if (! $credential) {
            return response()->json([
                'message' => 'No credentials configured for device',
                'device_id' => $device->id,
            ], 400);
        }

        $credentials = [
            'username' => $credential->username,
            'password' => $credential->password,
            'rtsp_url' => $credential->rtsp_url,
            'channel' => 1,
        ];

        DiscoverChannelsJob::dispatch($device->id, $request->user()->id);

        return response()->json([
            'message' => 'Channel discovery queued',
            'device_id' => $device->id,
        ]);
    }
}
