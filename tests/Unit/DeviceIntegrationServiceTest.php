<?php

namespace Tests\Unit;

use App\Adapters\OnvifAdapter;
use App\Adapters\HikvisionAdapter;
use App\Models\Device;
use App\Services\DeviceIntegrationService;
use PHPUnit\Framework\TestCase;

class DeviceIntegrationServiceTest extends TestCase
{
    public function test_explicit_onvif_protocol_takes_precedence_over_manufacturer_adapter(): void
    {
        $device = new Device([
            'manufacturer' => 'Hikvision',
            'protocol' => 'onvif',
        ]);

        $adapter = (new DeviceIntegrationService())->getAdapter($device);

        $this->assertInstanceOf(OnvifAdapter::class, $adapter);
    }

    public function test_hikvision_protocol_still_uses_hikvision_adapter(): void
    {
        $device = new Device([
            'manufacturer' => 'Hikvision',
            'protocol' => 'rtsp',
        ]);

        $adapter = (new DeviceIntegrationService())->getAdapter($device);

        $this->assertInstanceOf(HikvisionAdapter::class, $adapter);
    }
}
