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
            ['name' => 'Delete Lead', 'slug' => 'lead.delete', 'module' => 'leads'],
            ['name' => 'Assign Lead', 'slug' => 'lead.assign', 'module' => 'leads'],
            ['name' => 'Update Lead Status', 'slug' => 'lead.status.update', 'module' => 'leads'],
            ['name' => 'View Lead Activities', 'slug' => 'lead.activity.view', 'module' => 'leads'],
            ['name' => 'Create Lead Activity', 'slug' => 'lead.activity.create', 'module' => 'leads'],
            ['name' => 'Manage Lead Properties', 'slug' => 'lead.property.manage', 'module' => 'leads'],
            ['name' => 'Update Lead Follow-up', 'slug' => 'lead.follow_up.update', 'module' => 'leads'],
            ['name' => 'Convert Lead', 'slug' => 'lead.convert', 'module' => 'leads'],
            ['name' => 'Mark Lead Lost', 'slug' => 'lead.mark_lost', 'module' => 'leads'],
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
