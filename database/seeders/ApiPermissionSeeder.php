<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class ApiPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            [
                'name' => 'View Dashboard',
                'slug' => 'dashboard.view',
                'module' => 'dashboard',
            ],
            [
                'name' => 'View Properties',
                'slug' => 'property.view',
                'module' => 'properties',
            ],
            [
                'name' => 'Create Property',
                'slug' => 'property.create',
                'module' => 'properties',
            ],
            [
                'name' => 'Update Property',
                'slug' => 'property.update',
                'module' => 'properties',
            ],
            [
                'name' => 'Delete Property',
                'slug' => 'property.delete',
                'module' => 'properties',
            ],
            [
                'name' => 'View Leads',
                'slug' => 'lead.view',
                'module' => 'leads',
            ],
            [
                'name' => 'Create Lead',
                'slug' => 'lead.create',
                'module' => 'leads',
            ],
            [
                'name' => 'Update Lead',
                'slug' => 'lead.update',
                'module' => 'leads',
            ],
            [
                'name' => 'Manage Users',
                'slug' => 'user.manage',
                'module' => 'users',
            ],
        ];

        foreach ($permissions as $permission) {
            Permission::updateOrCreate(
                ['slug' => $permission['slug']],
                [
                    ...$permission,
                    'is_active' => true,
                ]
            );
        }

        // Assign every seeded permission to the admin role.
        $adminRole = Role::where('slug', 'admin')->first();

        if ($adminRole) {
            $adminRole->permissions()->syncWithoutDetaching(
                Permission::whereIn(
                    'slug',
                    array_column($permissions, 'slug')
                )->pluck('id')->all()
            );
        }
    }
}
