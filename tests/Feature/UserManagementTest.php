<?php

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Support\Facades\Hash;

class UserManagementTest extends \Tests\TestCase
{
    private function authenticatedUser(string $roleName): array
    {
        $this->seed(RoleAndPermissionSeeder::class);
        $role = Role::where('name', $roleName)->firstOrFail();
        $user = User::create([
            'name' => 'Manager',
            'email' => 'manager@example.com',
            'password' => Hash::make('password123'),
            'role_id' => $role->id,
        ]);
        $token = $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'password123',
        ])->assertOk()->json('token');

        return [$user, $token];
    }

    public function test_administrator_can_create_update_list_and_delete_users(): void
    {
        [, $token] = $this->authenticatedUser('Administrator');
        $operatorRole = Role::where('name', 'Operator')->firstOrFail();

        $created = $this->withHeader('Authorization', "Bearer $token")
            ->postJson('/api/users', [
                'name' => 'Camera Operator',
                'email' => 'operator@example.com',
                'password' => 'password123',
                'role_id' => $operatorRole->id,
                'is_active' => true,
            ])
            ->assertCreated()
            ->assertJsonPath('name', 'Camera Operator')
            ->assertJsonMissingPath('password');

        $userId = $created->json('id');

        $this->withHeader('Authorization', "Bearer $token")
            ->getJson('/api/users')
            ->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonFragment(['name' => 'Camera Operator']);

        $this->withHeader('Authorization', "Bearer $token")
            ->putJson("/api/users/{$userId}", [
                'name' => 'Updated Operator',
                'email' => 'operator@example.com',
                'role_id' => $operatorRole->id,
                'is_active' => false,
                'password' => '',
            ])
            ->assertOk()
            ->assertJsonPath('name', 'Updated Operator')
            ->assertJsonPath('is_active', false);

        $this->withHeader('Authorization', "Bearer $token")
            ->deleteJson("/api/users/{$userId}")
            ->assertOk();

        $this->assertSoftDeleted('users', ['id' => $userId]);
    }

    public function test_administrator_cannot_assign_a_role_with_permissions_they_lack(): void
    {
        [, $token] = $this->authenticatedUser('Administrator');
        $superAdminRole = Role::where('name', 'Super Admin')->firstOrFail();

        $this->withHeader('Authorization', "Bearer $token")
            ->postJson('/api/users', [
                'name' => 'Escalated User',
                'email' => 'escalated@example.com',
                'password' => 'password123',
                'role_id' => $superAdminRole->id,
                'is_active' => true,
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'escalated@example.com']);
    }

    public function test_viewer_cannot_access_user_management(): void
    {
        [, $token] = $this->authenticatedUser('Viewer');

        $this->withHeader('Authorization', "Bearer $token")
            ->getJson('/api/users')
            ->assertForbidden();
    }
}
