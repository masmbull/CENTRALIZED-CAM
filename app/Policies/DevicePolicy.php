<?php

namespace App\Policies;

use App\Models\Device;
use App\Models\User;

class DevicePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('device.view');
    }

    public function view(User $user, Device $device): bool
    {
        return $user->can('device.view')
            || optional($device->location)?->id && $user->hasLocationPermission($device->location);
    }

    public function create(User $user): bool
    {
        return $user->can('device.create');
    }

    public function update(User $user, Device $device): bool
    {
        return $user->can('device.edit')
            || optional($device->location)?->id && $user->hasLocationPermission($device->location);
    }

    public function delete(User $user, Device $device): bool
    {
        return $user->can('device.delete');
    }

    public function manageCredentials(User $user, Device $device): bool
    {
        return $user->can('device.edit')
            || optional($device->location)?->id && $user->hasLocationPermission($device->location);
    }

    public function testConnection(User $user, Device $device): bool
    {
        return $user->can('device.test_connection');
    }

    public function discoverChannels(User $user, Device $device): bool
    {
        return $user->can('device.discover_channels')
            || optional($device->location)?->id && $user->hasLocationPermission($device->location);
    }

    public function manage(User $user): bool
    {
        return $user->can('device.create') || $user->can('device.edit') || $user->can('device.delete');
    }
}
