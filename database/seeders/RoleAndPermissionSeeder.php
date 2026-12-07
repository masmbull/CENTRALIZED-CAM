<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleAndPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            // Locations
            ['name' => 'location.view', 'resource' => 'locations', 'action' => 'view', 'description' => 'View locations'],
            ['name' => 'location.create', 'resource' => 'locations', 'action' => 'create', 'description' => 'Create locations'],
            ['name' => 'location.edit', 'resource' => 'locations', 'action' => 'edit', 'description' => 'Edit locations'],
            ['name' => 'location.delete', 'resource' => 'locations', 'action' => 'delete', 'description' => 'Delete locations'],

            // Devices
            ['name' => 'device.view', 'resource' => 'devices', 'action' => 'view', 'description' => 'View devices'],
            ['name' => 'device.create', 'resource' => 'devices', 'action' => 'create', 'description' => 'Create devices'],
            ['name' => 'device.edit', 'resource' => 'devices', 'action' => 'edit', 'description' => 'Edit devices'],
            ['name' => 'device.delete', 'resource' => 'devices', 'action' => 'delete', 'description' => 'Delete devices'],
            ['name' => 'device.test_connection', 'resource' => 'devices', 'action' => 'test_connection', 'description' => 'Test device connection'],
            ['name' => 'device.discover_channels', 'resource' => 'devices', 'action' => 'discover_channels', 'description' => 'Discover device channels'],

            // Cameras
            ['name' => 'camera.view', 'resource' => 'cameras', 'action' => 'view', 'description' => 'View cameras'],
            ['name' => 'camera.create', 'resource' => 'cameras', 'action' => 'create', 'description' => 'Create cameras'],
            ['name' => 'camera.edit', 'resource' => 'cameras', 'action' => 'edit', 'description' => 'Edit cameras'],
            ['name' => 'camera.delete', 'resource' => 'cameras', 'action' => 'delete', 'description' => 'Delete cameras'],
            ['name' => 'camera.stream', 'resource' => 'cameras', 'action' => 'stream', 'description' => 'Stream camera video'],
            ['name' => 'camera.playback', 'resource' => 'cameras', 'action' => 'playback', 'description' => 'Playback camera recordings'],
            ['name' => 'camera.recording', 'resource' => 'cameras', 'action' => 'recording', 'description' => 'Search camera recordings'],

            // Users & RBAC
            ['name' => 'user.view', 'resource' => 'users', 'action' => 'view', 'description' => 'View users'],
            ['name' => 'user.create', 'resource' => 'users', 'action' => 'create', 'description' => 'Create users'],
            ['name' => 'user.edit', 'resource' => 'users', 'action' => 'edit', 'description' => 'Edit users'],
            ['name' => 'user.delete', 'resource' => 'users', 'action' => 'delete', 'description' => 'Delete users'],
            ['name' => 'role.manage', 'resource' => 'roles', 'action' => 'manage', 'description' => 'Manage roles and permissions'],

            // Events / Audit
            ['name' => 'event.view', 'resource' => 'events', 'action' => 'view', 'description' => 'View system events'],
            ['name' => 'audit.view', 'resource' => 'audit_logs', 'action' => 'view', 'description' => 'View audit logs'],

            // System
            ['name' => 'system.settings', 'resource' => 'system', 'action' => 'settings', 'description' => 'Manage system settings'],
            ['name' => 'dashboard.view', 'resource' => 'dashboard', 'action' => 'view', 'description' => 'View dashboard'],
        ];

        foreach ($permissions as $data) {
            Permission::firstOrCreate(['name' => $data['name']], $data);
        }

        $roles = [
            'Super Admin' => ['description' => 'Full system access', 'permissions' => array_column($permissions, 'name'), 'is_system' => true],
            'Administrator' => ['description' => 'Manage devices, cameras, users, locations', 'permissions' => [
                'location.view','location.create','location.edit','location.delete',
                'device.view','device.create','device.edit','device.delete','device.test_connection','device.discover_channels',
                'camera.view','camera.create','camera.edit','camera.delete','camera.stream','camera.playback','camera.recording',
                'user.view','user.create','user.edit','user.delete',
                'event.view','audit.view','dashboard.view',
            ], 'is_system' => true],
            'Operator' => ['description' => 'View and stream cameras, manage own scope', 'permissions' => [
                'location.view','device.view','camera.view','camera.stream','camera.playback','camera.recording','event.view','dashboard.view',
            ], 'is_system' => false],
            'Viewer' => ['description' => 'View only authorized cameras', 'permissions' => [
                'location.view','device.view','camera.view','camera.stream','dashboard.view',
            ], 'is_system' => false],
        ];

        foreach ($roles as $name => $data) {
            $role = Role::firstOrCreate(['name' => $name], [
                'description' => $data['description'],
                'is_system' => $data['is_system'],
            ]);

            $permissionIds = Permission::whereIn('name', $data['permissions'])->pluck('id');
            $role->permissions()->sync($permissionIds);
        }
    }
}
