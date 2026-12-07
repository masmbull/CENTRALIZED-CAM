<?php

use App\Models\Location;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class LocationTest extends \Tests\TestCase
{
    private function seedPermissionsAndRole(): Role
    {
        $permissions = [
            ['name' => 'location.view', 'resource' => 'locations', 'action' => 'view'],
            ['name' => 'location.create', 'resource' => 'locations', 'action' => 'create'],
            ['name' => 'location.edit', 'resource' => 'locations', 'action' => 'edit'],
            ['name' => 'location.delete', 'resource' => 'locations', 'action' => 'delete'],
        ];

        foreach ($permissions as $data) {
            Permission::firstOrCreate(['name' => $data['name']], $data);
        }

        $role = Role::create([
            'name' => 'Test Admin',
            'description' => 'test',
            'is_system' => false,
        ]);
        $role->permissions()->sync(Permission::pluck('id'));

        return $role;
    }

    public function test_can_list_locations(): void
    {
        $role = $this->seedPermissionsAndRole();
        $user = User::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('password123'),
            'role_id' => $role->id,
        ]);

        Location::create(['name' => 'HQ', 'type' => 'company']);
        Location::create(['name' => 'Building A', 'type' => 'building']);

        $token = $this->postJson('/api/auth/login', [
            'email' => 'admin@example.com',
            'password' => 'password123',
        ])->json('token');

        $response = $this->withHeader('Authorization', "Bearer $token")
            ->getJson('/api/locations');

        $response->assertStatus(200);
        $response->assertJsonCount(2);
    }

    public function test_can_create_a_location(): void
    {
        $role = $this->seedPermissionsAndRole();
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
            ->postJson('/api/locations', [
                'name' => 'Branch Office',
                'type' => 'building',
                'address' => '123 Main St',
            ]);

        $response->assertStatus(201);
        $response->assertJson(['name' => 'Branch Office', 'type' => 'building']);
        $this->assertDatabaseHas('locations', ['name' => 'Branch Office']);
    }

    public function test_rejects_unauthenticated_access(): void
    {
        $response = $this->getJson('/api/locations');
        $response->assertStatus(401);
    }

    public function test_rejects_location_creation_without_create_permission(): void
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
            ->postJson('/api/locations', [
                'name' => 'Nope',
                'type' => 'building',
            ]);

        $response->assertStatus(403);
    }
}

