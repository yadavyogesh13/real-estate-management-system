<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class SiteVisitPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            'site_visit.view' => 'View site visits',
            'site_visit.create' => 'Schedule site visits',
            'site_visit.update' => 'Update site visit details',
            'site_visit.assign' => 'Assign site visits',
            'site_visit.confirm' => 'Confirm site visits',
            'site_visit.reschedule' => 'Reschedule site visits',
            'site_visit.complete' => 'Complete site visits',
            'site_visit.no_show' => 'Mark site visits as no-show',
            'site_visit.cancel' => 'Cancel site visits',
        ];

        foreach ($permissions as $slug => $name) {
            Permission::updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $name,
                    'module' => 'site_visits',
                    'description' => $name,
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