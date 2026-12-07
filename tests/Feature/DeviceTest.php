<?php

use App\Models\Device;
use App\Models\DeviceCredential;
use App\Models\Location;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class DeviceTest extends \Tests\TestCase
{
    private function seedDevicePermissions(): Role
    {
        $permissions = [
            ['name' => 'device.view', 'resource' => 'devices', 'action' => 'view'],
            ['name' => 'device.create', 'resource' => 'devices', 'action' => 'create'],
            ['name' => 'device.edit', 'resource' => 'devices', 'action' => 'edit'],
            ['name' => 'device.delete', 'resource' => 'devices', 'action' => 'delete'],
            ['name' => 'device.test_connection', 'resource' => 'devices', 'action' => 'test_connection'],
        ];

        foreach ($permissions as $data) {
            Permission::firstOrCreate(['name' => $data['name']], $data);
        }

        $role = Role::create([
            'name' => 'Device Admin',
            'description' => 'test',
            'is_system' => false,
        ]);
        $role->permissions()->sync(Permission::pluck('id'));

        return $role;
    }

    public function test_can_create_and_list_a_device(): void
    {
        $role = $this->seedDevicePermissions();
        $user = User::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('password123'),
            'role_id' => $role->id,
        ]);
        $location = Location::create(['name' => 'HQ', 'type' => 'company']);

        $token = $this->postJson('/api/auth/login', [
            'email' => 'admin@example.com',
            'password' => 'password123',
        ])->json('token');

        $create = $this->withHeader('Authorization', "Bearer $token")
            ->postJson('/api/devices', [
                'location_id' => $location->id,
                'name' => 'DVR-01',
                'manufacturer' => 'Dahua',
                'model' => 'DHI-NVR4216',
                'type' => 'dvr',
                'ip_address' => '10.0.0.10',
                'port' => 554,
                'protocol' => 'rtsp',
            ]);

        $create->assertStatus(201);
        $create->assertJson(['name' => 'DVR-01', 'manufacturer' => 'Dahua']);
        $this->assertDatabaseHas('devices', ['name' => 'DVR-01', 'ip_address' => '10.0.0.10']);

        $list = $this->withHeader('Authorization', "Bearer $token")
            ->getJson('/api/devices');

        $list->assertStatus(200);
    }

    public function test_connection_failure_explains_rejected_device_credentials(): void
    {
        $role = $this->seedDevicePermissions();
        $user = User::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('password123'),
            'role_id' => $role->id,
        ]);
        $location = Location::create(['name' => 'HQ', 'type' => 'company']);
        $device = Device::create([
            'location_id' => $location->id,
            'name' => 'Hikvision NVR',
            'manufacturer' => 'Hikvision',
            'type' => 'nvr',
            'ip_address' => '192.168.0.55',
            'port' => 8779,
            'protocol' => 'onvif',
            'onvif_supported' => true,
        ]);
        DeviceCredential::create([
            'device_id' => $device->id,
            'username' => 'onvif-user',
            'password' => 'device-password',
        ]);

        $token = $this->postJson('/api/auth/login', [
            'email' => 'admin@example.com',
            'password' => 'password123',
        ])->json('token');

        $this->mock(\App\Services\DeviceIntegrationService::class, function ($mock): void {
            $mock->shouldReceive('testConnection')
                ->once()
                ->andReturn(['ok' => false, 'http_status' => 401]);
        });

        $this->withHeader('Authorization', "Bearer $token")
            ->postJson("/api/devices/{$device->id}/test-connection")
            ->assertUnprocessable()
            ->assertJsonPath('message', 'The NVR responded but rejected the saved login (HTTP 401). Verify the saved username and password are the ONVIF account credentials, and confirm ONVIF is enabled after reboot.');
    }

    public function test_successful_onvif_fallback_is_saved_as_the_device_protocol(): void
    {
        $role = $this->seedDevicePermissions();
        $user = User::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('password123'),
            'role_id' => $role->id,
        ]);
        $location = Location::create(['name' => 'HQ', 'type' => 'company']);
        $device = Device::create([
            'location_id' => $location->id,
            'name' => 'Hikvision NVR',
            'manufacturer' => 'Hikvision',
            'type' => 'nvr',
            'ip_address' => '192.168.0.55',
            'port' => 8779,
            'protocol' => 'rtsp',
            'onvif_supported' => false,
        ]);
        DeviceCredential::create([
            'device_id' => $device->id,
            'username' => 'onvif-user',
            'password' => 'device-password',
        ]);

        $token = $this->postJson('/api/auth/login', [
            'email' => 'admin@example.com',
            'password' => 'password123',
        ])->json('token');

        $this->mock(\App\Services\DeviceIntegrationService::class, function ($mock): void {
            $mock->shouldReceive('testConnection')
                ->once()
                ->andReturn([
                    'ok' => true,
                    'latency_ms' => 12,
                    'detected_protocol' => 'onvif',
                ]);
        });

        $this->withHeader('Authorization', "Bearer $token")
            ->postJson("/api/devices/{$device->id}/test-connection")
            ->assertOk()
            ->assertJsonPath('message', 'Connection verified using ONVIF. The device settings were updated automatically.');

        $this->assertDatabaseHas('devices', [
            'id' => $device->id,
            'protocol' => 'onvif',
            'onvif_supported' => true,
            'status' => 'online',
        ]);
    }

    public function test_lists_distinct_manufacturer_options_for_device_forms(): void
    {
        $role = $this->seedDevicePermissions();
        $user = User::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('password123'),
            'role_id' => $role->id,
        ]);
        $location = Location::create(['name' => 'HQ', 'type' => 'company']);

        foreach (['Dahua', 'Hikvision', 'Dahua'] as $manufacturer) {
            Device::create([
                'location_id' => $location->id,
                'name' => "{$manufacturer} recorder",
                'manufacturer' => $manufacturer,
                'type' => 'nvr',
                'ip_address' => '10.0.0.10',
                'port' => 80,
                'protocol' => 'vendor',
            ]);
        }

        $token = $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'password123',
        ])->json('token');

        $this->withHeader('Authorization', "Bearer $token")
            ->getJson('/api/devices/manufacturers')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0', 'Dahua')
            ->assertJsonPath('data.1', 'Hikvision');
    }

    public function test_rejects_device_creation_with_invalid_ip(): void
    {
        $role = $this->seedDevicePermissions();
        $user = User::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('password123'),
            'role_id' => $role->id,
        ]);

        $token = $this->postJson('/api/auth/login', [
            'email' => 'admin@example.com',
            'password' => 'password123',
        ])->json('token');

        $response = $this->withHeader('Authorization', "Bearer $token")
            ->postJson('/api/devices', [
                'name' => 'Bad',
                'manufacturer' => 'X',
                'type' => 'ipc',
                'ip_address' => 'not-an-ip',
                'protocol' => 'rtsp',
            ]);

        $response->assertStatus(422);
    }

    public function test_saves_device_credentials_encrypted_and_tests_the_actual_device(): void
    {
        $role = $this->seedDevicePermissions();
        $user = User::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('password123'),
            'role_id' => $role->id,
        ]);
        $location = Location::create(['name' => 'HQ', 'type' => 'company']);
        $device = Device::create([
            'location_id' => $location->id,
            'name' => 'DVR-01',
            'manufacturer' => 'Generic',
            'type' => 'dvr',
            'ip_address' => '10.0.0.10',
            'port' => 554,
            'protocol' => 'rtsp',
        ]);
        $token = $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'password123',
        ])->json('token');

        $this->withHeader('Authorization', "Bearer $token")
            ->postJson("/api/devices/{$device->id}/credentials", [
                'username' => 'camera-admin',
                'password' => 'private-password',
                'rtsp_url' => 'rtsp://10.0.0.10:554/stream',
            ])
            ->assertOk();

        $this->assertDatabaseHas('device_credentials', ['device_id' => $device->id]);
        $storedPassword = DB::table('device_credentials')
            ->where('device_id', $device->id)
            ->value('encrypted_password');
        $storedUsername = DB::table('device_credentials')
            ->where('device_id', $device->id)
            ->value('encrypted_username');
        $this->assertNotSame('private-password', $storedPassword);
        $this->assertNotSame('camera-admin', $storedUsername);
        $credential = DeviceCredential::where('device_id', $device->id)->firstOrFail();
        $this->assertSame('camera-admin', $credential->username);
        $this->assertSame('private-password', $credential->password);
        $this->assertSame('rtsp://10.0.0.10:554/stream', $credential->rtsp_url);

        $this->mock(\App\Services\DeviceIntegrationService::class, function ($mock): void {
            $mock->shouldReceive('testConnection')
                ->once()
                ->andReturn([
                    'ok' => true,
                    'latency_ms' => 42,
                    'details' => [
                        'manufacturer' => 'Generic',
                        'url' => 'rtsp://camera-admin:private-password@10.0.0.10:554/stream',
                    ],
                ]);
        });

        $this->withHeader('Authorization', "Bearer $token")
            ->postJson("/api/devices/{$device->id}/test-connection")
            ->assertOk()
            ->assertJsonPath('status', 'online')
            ->assertJsonPath('latency_ms', 42)
            ->assertDontSee('private-password')
            ->assertDontSee('camera-admin');

        $this->assertDatabaseHas('devices', ['id' => $device->id, 'status' => 'online']);
    }

    public function test_rejects_credentials_embedded_in_rtsp_url(): void
    {
        $role = $this->seedDevicePermissions();
        $user = User::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('password123'),
            'role_id' => $role->id,
        ]);
        $location = Location::create(['name' => 'HQ', 'type' => 'company']);
        $device = Device::create([
            'location_id' => $location->id,
            'name' => 'DVR-01',
            'manufacturer' => 'Generic',
            'type' => 'dvr',
            'ip_address' => '10.0.0.10',
            'port' => 554,
            'protocol' => 'rtsp',
        ]);
        $token = $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'password123',
        ])->json('token');

        $this->withHeader('Authorization', "Bearer $token")
            ->postJson("/api/devices/{$device->id}/credentials", [
                'username' => 'camera-admin',
                'password' => 'private-password',
                'rtsp_url' => 'rtsp://camera-admin:private-password@10.0.0.10:554/stream',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('rtsp_url');
    }
}

