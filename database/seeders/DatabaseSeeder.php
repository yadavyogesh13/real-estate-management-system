<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        $this->call([
            RoleSeeder::class,
            ApiPermissionSeeder::class,
            SiteVisitPermissionSeeder::class,
            ContactOwnerPermissionSeeder::class,
            DashboardPermissionSeeder::class,
            MasterDataPermissionSeeder::class,
            CmsPermissionSeeder::class,
            PropertyAnalyticsPermissionSeeder::class,
            AdminPermissionSeeder::class,
            AdminAccountSeeder::class,
            CategorySeeder::class,
            LocationSeeder::class,
            AmenitySeeder::class,
            PropertySeeder::class,
            LeadSeeder::class,
            SiteVisitSeeder::class,
            ContactAndOwnerSubmissionSeeder::class,
            BlogCategorySeeder::class,
            BlogSeeder::class,
            PageSeeder::class,
        ]);
    }
}
