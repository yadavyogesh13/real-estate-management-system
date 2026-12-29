<?php

namespace App\Services;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Repositories\AgentRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AgentService
{
    public function __construct(
        protected AgentRepository $repository
    ) {}

    public function create(array $data): User
    {
        return DB::transaction(function () use ($data) {
            $permissionIds = $this->resolvePermissionIds($data['permission_ids']);

            $agent = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'password' => Hash::make($data['password']),
                'status' => 'active',
            ]);

            $role = $this->personalRole($agent);
            $role->permissions()->sync($permissionIds);
            $agent->role()->associate($role);
            $agent->save();

            return $this->repository->find($agent->id);
        });
    }

    public function update(User $agent, array $data): User
    {
        return DB::transaction(function () use ($agent, $data) {
            $permissionIds = $this->resolvePermissionIds($data['permission_ids']);

            $agent->name = $data['name'];
            $agent->email = $data['email'];
            $agent->phone = $data['phone'] ?? null;

            if (!empty($data['password'])) {
                $agent->password = Hash::make($data['password']);
            }

            $agent->save();

            $role = $this->personalRole($agent);
            $role->permissions()->sync($permissionIds);
            $agent->role()->associate($role);
            $agent->save();

            return $this->repository->find($agent->id);
        });
    }

    public function setStatus(User $agent, string $status): User
    {
        $agent->update(['status' => $status]);

        if ($status === 'inactive') {
            $agent->tokens()->delete();
        }

        return $this->repository->find($agent->id);
    }

    private function personalRole(User $agent): Role
    {
        $role = Role::firstOrCreate(
            ['slug' => "agent-user-{$agent->id}"],
            [
                'name' => Str::limit("Agent: {$agent->name}", 100, ''),
                'description' => "Individual permissions for {$agent->email}.",
                'is_active' => true,
            ]
        );

        $role->update([
            'name' => Str::limit("Agent: {$agent->name}", 100, ''),
            'description' => "Individual permissions for {$agent->email}.",
            'is_active' => true,
        ]);

        return $role;
    }

    private function resolvePermissionIds(array $permissionIds): array
    {
        $requestedIds = array_values(array_unique(array_map('intval', $permissionIds)));

        if (!$requestedIds) {
            return [];
        }

        $permissions = Permission::active()
            ->where('slug', '!=', 'user.manage')
            ->whereIn('id', $requestedIds)
            ->get(['id', 'module', 'slug']);

        if ($permissions->count() !== count($requestedIds)) {
            throw ValidationException::withMessages([
                'permission_ids' => [
                    'One or more selected permissions are unavailable.',
                ],
            ]);
        }

        $viewPermissionIds = Permission::active()
            ->whereIn('module', $permissions->pluck('module')->unique())
            ->where('slug', 'like', '%.view')
            ->pluck('id')
            ->all();

        return array_values(array_unique([
            ...$requestedIds,
            ...$viewPermissionIds,
        ]));
    }
}
