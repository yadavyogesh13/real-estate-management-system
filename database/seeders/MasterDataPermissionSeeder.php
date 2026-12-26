<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class MasterDataPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            'category.view' => ['View Categories', 'categories'],
            'category.create' => ['Create Categories', 'categories'],
            'category.update' => ['Update Categories', 'categories'],

            'location.view' => ['View Locations', 'locations'],
            'location.create' => ['Create Locations', 'locations'],
            'location.update' => ['Update Locations', 'locations'],

            'amenity.view' => ['View Amenities', 'amenities'],
            'amenity.create' => ['Create Amenities', 'amenities'],
            'amenity.update' => ['Update Amenities', 'amenities'],
        ];

        foreach ($permissions as $slug => [$name, $module]) {
            Permission::updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $name,
                    'module' => $module,
                    'description' => $name,
                    'is_active' => true,
                ]
            );
        }

        $admin = Role::where('slug', 'admin')->first();

        if ($admin) {
            $permissionIds = Permission::whereIn(
                'slug',
                array_keys($permissions)
            )->pluck('id')->all();

            $admin->permissions()->syncWithoutDetaching($permissionIds);
        }
    }
}