<?php

namespace App\Policies;

use App\Models\Camera;
use App\Models\User;

class CameraPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('camera.view');
    }

    public function view(User $user, Camera $camera): bool
    {
        return $user->can('camera.view') || $user->hasCameraPermission($camera);
    }

    public function create(User $user): bool
    {
        return $user->can('camera.create');
    }

    public function update(User $user, Camera $camera): bool
    {
        return $user->can('camera.edit') || $user->hasCameraPermission($camera);
    }

    public function delete(User $user, Camera $camera): bool
    {
        return $user->can('camera.delete');
    }

    public function manage(User $user): bool
    {
        return $user->can('camera.create') || $user->can('camera.edit') || $user->can('camera.delete');
    }
}
