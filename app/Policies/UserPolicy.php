<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('user.view');
    }

    public function view(User $user, User $managedUser): bool
    {
        return $user->can('user.view');
    }

    public function create(User $user): bool
    {
        return $user->can('user.create');
    }

    public function update(User $user, User $managedUser): bool
    {
        return $user->can('user.edit');
    }

    public function delete(User $user, User $managedUser): bool
    {
        return $user->can('user.delete') && $user->id !== $managedUser->id;
    }

    public function manage(User $user): bool
    {
        return $user->can('role.manage');
    }
}
