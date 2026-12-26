<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class PropertyAnalyticsPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permission = Permission::updateOrCreate(
            ['slug' => 'property_analytics.view'],
            [
                'name' => 'View Property Analytics',
                'module' => 'property_analytics',
                'description' => 'View property traffic and analytics reports.',
                'is_active' => true,
            ]
        );

        $adminRole = Role::where('slug', 'admin')->first();

        if ($adminRole) {
            $adminRole->permissions()->syncWithoutDetaching([
                $permission->id,
            ]);
        }
    }
}