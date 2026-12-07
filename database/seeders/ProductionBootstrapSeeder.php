<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class ProductionBootstrapSeeder extends Seeder
{
    public function run(): void
    {
        if (User::withTrashed()->exists()) {
            return;
        }

        $this->call([
            RoleAndPermissionSeeder::class,
            AdminUserSeeder::class,
        ]);
    }
}
