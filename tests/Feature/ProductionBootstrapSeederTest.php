<?php

use Database\Seeders\ProductionBootstrapSeeder;

class ProductionBootstrapSeederTest extends \Tests\TestCase
{
    public function test_it_creates_roles_and_an_initial_admin_without_demo_devices(): void
    {
        $this->seed(ProductionBootstrapSeeder::class);

        $this->assertDatabaseHas('roles', ['name' => 'Super Admin']);
        $this->assertDatabaseHas('users', ['email' => 'admin@cctv.local']);
        $this->assertDatabaseCount('devices', 0);
        $this->assertDatabaseCount('cameras', 0);
    }

    public function test_it_does_not_seed_a_default_admin_if_an_account_already_exists(): void
    {
        $this->seed(\Database\Seeders\RoleAndPermissionSeeder::class);
        $role = \App\Models\Role::where('name', 'Administrator')->firstOrFail();
        \App\Models\User::create([
            'name' => 'Existing Administrator',
            'email' => 'owner@example.com',
            'password' => \Illuminate\Support\Facades\Hash::make('password123'),
            'role_id' => $role->id,
            'is_active' => true,
        ]);

        $this->seed(ProductionBootstrapSeeder::class);

        $this->assertDatabaseMissing('users', ['email' => 'admin@cctv.local']);
        $this->assertDatabaseHas('users', ['email' => 'owner@example.com']);
    }
}
