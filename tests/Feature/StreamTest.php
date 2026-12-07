<?php

use App\Models\Camera;
use App\Models\Device;
use App\Models\Location;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\MediaMtxService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Hash;

class StreamTest extends \Tests\TestCase
{
    private function authHeader(): array
    {
        $role = Role::create([
            'name' => 'Stream Tester',
            'description' => 'test',
            'is_system' => false,
        ]);

        $permissions = [
            ['name' => 'camera.view', 'resource' => 'cameras', 'action' => 'view'],
            ['name' => 'camera.stream', 'resource' => 'cameras', 'action' => 'stream'],
        ];
        foreach ($permissions as $data) {
            Permission::firstOrCreate(['name' => $data['name']], $data);
        }
        $role->permissions()->sync(Permission::pluck('id'));

        $user = User::create([
            'name' => 'Stream User',
            'email' => 'stream@example.com',
            'password' => Hash::make('password123'),
            'role_id' => $role->id,
        ]);

        $token = $this->postJson('/api/auth/login', [
            'email' => 'stream@example.com',
            'password' => 'password123',
        ])->json('token');

        return ['Authorization' => "Bearer $token"];
    }

    private function makeCamera(): Camera
    {
        $location = Location::create(['name' => 'HQ', 'type' => 'company']);
        $device = Device::create([
            'location_id' => $location->id,
            'name' => 'DVR-01',
            'manufacturer' => 'Dahua',
            'type' => 'dvr',
            'ip_address' => '10.0.0.10',
            'protocol' => 'rtsp',
        ]);

        return Camera::create([
            'device_id' => $device->id,
            'location_id' => $location->id,
            'name' => 'Entrance Camera',
            'channel' => 1,
            'streaming_status' => 'stopped',
        ]);
    }

    public function test_media_mtx_create_and_start_path(): void
    {
        Http::fake([
            '*' => Http::response(['items' => []], 200),
        ]);

        $service = app(MediaMtxService::class);
        // Reflectively set a test base URL pointing to the fake.
        $reflection = new \ReflectionClass($service);
        $baseUrlProp = $reflection->getProperty('baseUrl');
        $baseUrlProp->setAccessible(true);
        $baseUrlProp->setValue($service, 'http://localhost:8889');

        $result = $service->createPath('test_cam_1_main', 'rtsp://user:pass@10.0.0.10:554/stream');
        $this->assertTrue($result['ok']);

        $started = $service->startPath('test_cam_1_main');
        $this->assertTrue($started['ok']);

        $stopped = $service->stopPath('test_cam_1_main');
        $this->assertTrue($stopped['ok']);
    }

    public function test_stream_start_endpoint_allocation(): void
    {
        Http::fake([
            '*' => Http::response(['items' => []], 200),
        ]);

        $headers = $this->authHeader();
        $camera = $this->makeCamera();

        $response = $this->withHeaders($headers)
            ->postJson("/api/cameras/{$camera->id}/stream/start", [
                'stream_type' => 'main',
            ]);

        $response->assertStatus(200);
        $response->assertJson([
            'camera_id' => $camera->id,
            'stream_type' => 'main',
        ]);
    }

    public function test_stream_status_endpoint(): void
    {
        $headers = $this->authHeader();
        $camera = $this->makeCamera();

        $response = $this->withHeaders($headers)
            ->getJson("/api/cameras/{$camera->id}/stream/status");

        $response->assertStatus(200);
        $response->assertJson([
            'camera_id' => $camera->id,
        ]);
    }

    public function test_stream_start_requires_stream_permission(): void
    {
        $role = Role::create([
            'name' => 'No Stream',
            'description' => 'no stream perm',
            'is_system' => false,
        ]);
        $role->permissions()->sync([]);

        $user = User::create([
            'name' => 'No Stream User',
            'email' => 'nostream@example.com',
            'password' => Hash::make('password123'),
            'role_id' => $role->id,
        ]);

        $token = $this->postJson('/api/auth/login', [
            'email' => 'nostream@example.com',
            'password' => 'password123',
        ])->json('token');

        $camera = $this->makeCamera();

        $response = $this->withHeader('Authorization', "Bearer $token")
            ->postJson("/api/cameras/{$camera->id}/stream/start", [
                'stream_type' => 'main',
            ]);

        $response->assertStatus(403);
    }

    public function test_active_streams_endpoint(): void
    {
        $headers = $this->authHeader();
        $this->makeCamera();

        $response = $this->withHeaders($headers)
            ->getJson('/api/streams/active');

        $response->assertStatus(200);
        $response->assertJsonStructure(['active_streams', 'total']);
    }
}
