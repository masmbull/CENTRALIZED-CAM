<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Device\DeviceCredentialRequest;
use App\Http\Requests\Device\DeviceRequest;
use App\Http\Resources\DeviceResource;
use App\Jobs\Streaming\DiscoverChannelsJob;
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

    public function manufacturers(): JsonResponse
    {
        $this->authorize('viewAny', Device::class);

        $manufacturers = Device::query()
            ->whereNotNull('manufacturer')
            ->where('manufacturer', '<>', '')
            ->distinct()
            ->orderBy('manufacturer')
            ->pluck('manufacturer')
            ->values();

        return response()->json(['data' => $manufacturers]);
    }

    public function store(DeviceRequest $request): JsonResponse
    {
        $device = Device::create($request->validated());

        return response()->json(new DeviceResource($device->load('location', 'credential')), 201);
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

        return response()->json(new DeviceResource($device->load('location', 'credential')));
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

    public function testConnection(Request $request, Device $device, DeviceIntegrationService $integration): JsonResponse
    {
        $this->authorize('test-connection', $device);

        $credential = $device->credential;
        if (! $credential) {
            return response()->json([
                'message' => 'Save the device login before testing its connection.',
                'status' => 'missing_credentials',
            ], 422);
        }

        $result = $integration->testConnection($device, [
            'username' => $credential->username,
            'password' => $credential->password,
            'rtsp_url' => $credential->rtsp_url,
        ]);

        if (! ($result['ok'] ?? false)) {
            $message = match ((int) ($result['http_status'] ?? 0)) {
                401 => 'The NVR responded but rejected the saved login (HTTP 401). Verify the saved username and password are the ONVIF account credentials, and confirm ONVIF is enabled after reboot.',
                403 => 'The NVR accepted the connection but denied this account access. Check the ONVIF account permissions.',
                404 => 'The NVR responded, but the ONVIF service endpoint was not found. Confirm ONVIF is enabled and the HTTP port is correct.',
                default => 'The connection could not be completed. Check the NVR address, HTTP port, ONVIF setting, and whether the application server can reach this network.',
            };
            $device->update([
                'status' => 'error',
                'last_error' => $message,
            ]);

            return response()->json([
                'message' => $message,
                'status' => 'error',
            ], 422);
        }

        $updates = [
            'status' => 'online',
            'last_error' => null,
            'last_connected_at' => now(),
        ];

        if (($result['detected_protocol'] ?? null) === 'onvif') {
            $updates['protocol'] = 'onvif';
            $updates['onvif_supported'] = true;
        }

        $device->update($updates);

        return response()->json([
            'message' => ($result['detected_protocol'] ?? null) === 'onvif'
                ? 'Connection verified using ONVIF. The device settings were updated automatically.'
                : 'Device connection verified.',
            'status' => 'online',
            'latency_ms' => $result['latency_ms'] ?? null,
            'details' => array_intersect_key(
                $result['details'] ?? [],
                array_flip(['manufacturer', 'model', 'firmware'])
            ),
            'device_id' => $device->id,
        ]);
    }

    public function discoverChannels(Request $request, Device $device): JsonResponse
    {
        $this->authorize('discover-channels', $device);

        $credential = $device->credential;
        if (! $credential) {
            return response()->json([
                'message' => 'No credentials configured for device',
                'device_id' => $device->id,
            ], 400);
        }

        DiscoverChannelsJob::dispatch($device->id, $request->user()->id);

        return response()->json([
            'message' => 'Channel discovery queued',
            'device_id' => $device->id,
        ]);
    }
}
