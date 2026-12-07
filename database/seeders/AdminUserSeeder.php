<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $role = Role::where('name', 'Super Admin')->firstOrFail();
        $user = User::firstOrNew(['email' => 'admin@cctv.local']);

        if (! $user->exists) {
            $user->fill([
                'name' => 'Super Admin',
                'password' => Hash::make('admin123'),
                'role_id' => $role->id,
                'is_active' => true,
            ]);
        } else {
            $user->role_id = $role->id;
        }

        $user->save();
    }
}
