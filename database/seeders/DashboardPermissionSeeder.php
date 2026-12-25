<?php

namespace Database\Seeders;

use App\Models\Permission;
use Illuminate\Database\Seeder;

class DashboardPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            'dashboard.view' => [
                'name' => 'View dashboard',
                'module' => 'dashboard',
            ],

            'reports.view' => [
                'name' => 'View reports',
                'module' => 'reports',
            ],
        ];

        foreach ($permissions as $slug => $data) {
            Permission::updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $data['name'],
                    'module' => $data['module'],
                    'description' => $data['name'],
                    'is_active' => true,
                ]
            );
        }
    }
}