<?php

use App\Models\Device;
use App\Models\Location;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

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
}

