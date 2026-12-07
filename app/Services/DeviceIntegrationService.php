<?php

namespace App\Services;

use App\Adapters\DahuaAdapter;
use App\Adapters\GenericRtspAdapter;
use App\Adapters\HikvisionAdapter;
use App\Adapters\OnvifAdapter;
use App\Contracts\DeviceIntegration;
use App\Models\Camera;
use App\Models\Device;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class DeviceIntegrationService
{
    protected array $adapters = [];

    public function __construct()
    {
        $this->registerAdapter('onvif', new OnvifAdapter());
        $this->registerAdapter('dahua', new DahuaAdapter());
        $this->registerAdapter('hikvision', new HikvisionAdapter());
        $this->registerAdapter('rtsp', new GenericRtspAdapter());
        $this->registerAdapter('vendor', new GenericRtspAdapter());
    }

    protected function registerAdapter(string $key, DeviceIntegration $adapter): void
    {
        $this->adapters[$key] = $adapter;
    }

    public function getAdapter(Device $device): DeviceIntegration
    {
        $protocol = $device->protocol ?? 'rtsp';
        $manufacturer = Str::lower($device->manufacturer ?? '');

        if ($protocol === 'onvif' || $device->onvif_supported) {
            return $this->adapters['onvif'];
        }

        // Map manufacturer to specific adapter when possible
        if (Str::contains($manufacturer, ['dahua', 'dahua technology'])) {
            return $this->adapters['dahua'];
        }

        if (Str::contains($manufacturer, ['hikvision', 'hik'])) {
            return $this->adapters['hikvision'];
        }

        return $this->adapters[$protocol] ?? $this->adapters['rtsp'];
    }

    public function testConnection(Device $device, array $credentials): array
    {
        $adapter = $this->getAdapter($device);
        $result = $adapter->testConnection($device, $credentials);

        $manufacturer = Str::lower($device->manufacturer ?? '');
        $canTryOnvif = $device->protocol !== 'onvif'
            && ! $device->onvif_supported
            && Str::contains($manufacturer, ['hikvision', 'hik'])
            && isset($result['http_status'])
            && $result['http_status'] >= 400;

        if (! ($result['ok'] ?? false) && $canTryOnvif) {
            $onvifResult = $this->adapters['onvif']->testConnection($device, $credentials);

            if ($onvifResult['ok'] ?? false) {
                return [...$onvifResult, 'detected_protocol' => 'onvif'];
            }

            return [
                ...$onvifResult,
                'http_status' => $onvifResult['http_status'] ?? $result['http_status'],
            ];
        }

        return $result;
    }

    public function discoverChannels(Device $device, array $credentials): array
    {
        $adapter = $this->getAdapter($device);
        $result = $adapter->discoverChannels($device, $credentials);

        return $result;
    }

    public function searchRecordings(Camera $camera, Carbon $start, Carbon $end, array $credentials): array
    {
        $adapter = $this->getAdapter($camera->device);

        if (! $adapter->supportsRecording()) {
            return [
                'ok' => false,
                'segments' => [],
                'error' => 'Recording search not supported by ' . get_class($adapter),
                'unsupported' => true,
            ];
        }

        return $adapter->searchRecordings($camera, $start, $end, $credentials);
    }

    public function getPlaybackUrl(Camera $camera, string $segmentIdOrTime, array $credentials): array
    {
        $adapter = $this->getAdapter($camera->device);

        if (! $adapter->supportsRecording()) {
            return [
                'ok' => false,
                'error' => 'Playback not supported by ' . get_class($adapter),
                'unsupported' => true,
            ];
        }

        return $adapter->getPlaybackUrl($camera, $segmentIdOrTime, $credentials);
    }

    public function getAvailableAdapters(): array
    {
        return array_keys($this->adapters);
    }
}
