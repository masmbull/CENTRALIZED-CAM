<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', User::class);

        $users = User::with('role:id,name')
            ->orderBy('name')
            ->get()
            ->map(fn (User $user) => $this->userData($user));

        return response()->json([
            'data' => $users,
            'roles' => $this->availableRoles($request->user()),
            'meta' => ['total' => $users->count()],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', User::class);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role_id' => ['required', 'uuid', Rule::exists('roles', 'id')->whereNull('deleted_at')],
            'is_active' => ['required', 'boolean'],
        ]);

        $this->authorizeRoleAssignment($request->user(), $validated['role_id']);

        $user = User::create([
            ...$validated,
            'password' => Hash::make($validated['password']),
        ]);

        return response()->json($this->userData($user->load('role:id,name')), 201);
    }

    public function show(User $user): JsonResponse
    {
        $this->authorize('view', $user);

        return response()->json($this->userData($user->load('role:id,name')));
    }

    public function update(Request $request, User $user): JsonResponse
    {
        $this->authorize('update', $user);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:8'],
            'role_id' => ['required', 'uuid', Rule::exists('roles', 'id')->whereNull('deleted_at')],
            'is_active' => ['required', 'boolean'],
        ]);

        $this->authorizeRoleAssignment($request->user(), $validated['role_id']);

        if (filled($validated['password'] ?? null)) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        $user->update($validated);

        return response()->json($this->userData($user->load('role:id,name')));
    }

    public function destroy(User $user): JsonResponse
    {
        $this->authorize('delete', $user);

        $user->delete();

        return response()->json(['message' => 'User deleted']);
    }

    private function availableRoles(User $actor)
    {
        $query = Role::query()
            ->with('permissions:id,name')
            ->orderBy('name');

        if (! $actor->can('role.manage')) {
            $permissionNames = $actor->role?->permissions()->pluck('name')->all() ?? [];

            if ($permissionNames === []) {
                $query->whereDoesntHave('permissions');
            } else {
                $query->whereDoesntHave(
                    'permissions',
                    fn (Builder $permissions) => $permissions->whereNotIn('name', $permissionNames)
                );
            }
        }

        return $query->get(['id', 'name'])->map(
            fn (Role $role) => ['id' => $role->id, 'name' => $role->name]
        );
    }

    private function authorizeRoleAssignment(User $actor, string $roleId): void
    {
        if ($actor->can('role.manage')) {
            return;
        }

        $allowedPermissions = $actor->role?->permissions()->pluck('name') ?? collect();
        $role = Role::with('permissions')->findOrFail($roleId);

        if ($role->permissions->contains(
            fn ($permission) => ! $allowedPermissions->contains($permission->name)
        )) {
            abort(403, 'You cannot assign a role with permissions you do not have.');
        }
    }

    private function userData(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role_id' => $user->role_id,
            'role' => $user->role ? ['id' => $user->role->id, 'name' => $user->role->name] : null,
            'is_active' => $user->is_active,
            'last_login_at' => $user->last_login_at,
        ];
    }
}
