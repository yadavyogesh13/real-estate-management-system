<?php

namespace App\Repositories;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class AgentRepository
{
    public function paginate(array $filters = []): LengthAwarePaginator
    {
        return User::query()
            ->with(['role.permissions'])
            ->whereDoesntHave('role', fn ($query) => $query->where('slug', 'admin'))
            ->when(
                isset($filters['status']),
                fn ($query) => $query->where('status', $filters['status'])
            )
            ->when(isset($filters['search']), function ($query) use ($filters) {
                $search = trim($filters['search']);

                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate(min(max((int) ($filters['per_page'] ?? 15), 1), 100));
    }

    public function find(int $id): User
    {
        return User::query()
            ->with(['role.permissions'])
            ->whereDoesntHave('role', fn ($query) => $query->where('slug', 'admin'))
            ->findOrFail($id);
    }
}
