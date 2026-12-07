<?php

namespace Database\Seeders;

use App\Models\Camera;
use App\Models\Device;
use App\Models\Location;
use Illuminate\Database\Seeder;

class SampleDataSeeder extends Seeder
{
    public function run(): void
    {
        $location = Location::create([
            'name' => 'Headquarters',
            'type' => 'company',
            'address' => 'Jl. Sudirman No. 1, Jakarta',
        ]);

        $device = Device::create([
            'location_id' => $location->id,
            'name' => 'DVR Main Building',
            'manufacturer' => 'Dahua Technology',
            'model' => 'DHI-NVR4216-4KS2',
            'type' => 'dvr',
            'ip_address' => '192.168.1.100',
            'port' => 80,
            'protocol' => 'onvif',
            'onvif_supported' => true,
            'recording_capable' => true,
            'status' => 'online',
            'health_check_interval_sec' => 60,
        ]);

        Camera::create([
            'device_id' => $device->id,
            'location_id' => $location->id,
            'name' => 'Lobby Entrance',
            'channel' => 1,
            'mainstream_url_ref' => 'rtsp://192.168.1.100:554/cam/realmonitor?channel=1&subtype=0',
            'substream_url_ref' => 'rtsp://192.168.1.100:554/cam/realmonitor?channel=1&subtype=1',
            'connection_status' => 'online',
            'streaming_status' => 'streaming',
            'recording_capable' => true,
            'supported_protocols' => ['rtsp', 'onvif'],
        ]);

        Camera::create([
            'device_id' => $device->id,
            'location_id' => $location->id,
            'name' => 'Parking Area',
            'channel' => 2,
            'mainstream_url_ref' => 'rtsp://192.168.1.100:554/cam/realmonitor?channel=2&subtype=0',
            'substream_url_ref' => 'rtsp://192.168.1.100:554/cam/realmonitor?channel=2&subtype=1',
            'connection_status' => 'online',
            'streaming_status' => 'stopped',
            'recording_capable' => true,
            'supported_protocols' => ['rtsp', 'onvif'],
        ]);

        Camera::create([
            'device_id' => $device->id,
            'location_id' => $location->id,
            'name' => 'Warehouse',
            'channel' => 3,
            'mainstream_url_ref' => 'rtsp://192.168.1.100:554/cam/realmonitor?channel=3&subtype=0',
            'substream_url_ref' => 'rtsp://192.168.1.100:554/cam/realmonitor?channel=3&subtype=1',
            'connection_status' => 'error',
            'streaming_status' => 'stopped',
            'recording_capable' => false,
            'supported_protocols' => ['rtsp'],
        ]);
    }
}
