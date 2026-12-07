<?php

use App\Models\Camera;
use App\Models\Device;
use App\Models\Location;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class CameraTest extends \Tests\TestCase
{
    private function seedCameraPermissions(): Role
    {
        $permissions = [
            ['name' => 'camera.view', 'resource' => 'cameras', 'action' => 'view'],
            ['name' => 'camera.create', 'resource' => 'cameras', 'action' => 'create'],
            ['name' => 'camera.edit', 'resource' => 'cameras', 'action' => 'edit'],
            ['name' => 'camera.delete', 'resource' => 'cameras', 'action' => 'delete'],
        ];

        foreach ($permissions as $data) {
            Permission::firstOrCreate(['name' => $data['name']], $data);
        }

        $role = Role::create([
            'name' => 'Camera Admin',
            'description' => 'test',
            'is_system' => false,
        ]);
        $role->permissions()->sync(Permission::pluck('id'));

        return $role;
    }

    public function test_can_create_a_camera_assigned_to_device_and_location(): void
    {
        $role = $this->seedCameraPermissions();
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
            'manufacturer' => 'Dahua',
            'type' => 'dvr',
            'ip_address' => '10.0.0.10',
            'protocol' => 'rtsp',
        ]);

        $token = $this->postJson('/api/auth/login', [
            'email' => 'admin@example.com',
            'password' => 'password123',
        ])->json('token');

        $create = $this->withHeader('Authorization', "Bearer $token")
            ->postJson('/api/cameras', [
                'device_id' => $device->id,
                'location_id' => $location->id,
                'name' => 'Entrance Camera',
                'channel' => 1,
                'mainstream_url_ref' => 'rtsp://device/stream1',
                'substream_url_ref' => 'rtsp://device/stream2',
                'recording_capable' => true,
            ]);

        $create->assertStatus(201);
        $create->assertJson(['name' => 'Entrance Camera', 'channel' => 1]);
        $this->assertDatabaseHas('cameras', ['name' => 'Entrance Camera', 'channel' => 1]);
    }

    public function test_rejects_camera_creation_without_permission(): void
    {
        $role = Role::create([
            'name' => 'Viewer',
            'description' => 'view only',
            'is_system' => false,
        ]);
        $user = User::create([
            'name' => 'Viewer',
            'email' => 'viewer@example.com',
            'password' => Hash::make('password123'),
            'role_id' => $role->id,
        ]);

        $token = $this->postJson('/api/auth/login', [
            'email' => 'viewer@example.com',
            'password' => 'password123',
        ])->json('token');

        $response = $this->withHeader('Authorization', "Bearer $token")
            ->postJson('/api/cameras', [
                'name' => 'Nope',
                'channel' => 1,
            ]);

        $response->assertStatus(403);
    }
}

