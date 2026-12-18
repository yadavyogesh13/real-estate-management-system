<?php

namespace Database\Seeders;

use App\Models\BlogCategory;
use Illuminate\Database\Seeder;

class BlogCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'Buying Guide',
            'Selling Guide',
            'Home Loan',
            'Real Estate News',
            'Investment',
            'Interior Design',
            'Property Tips',
            'Legal & Documentation',
        ];

        foreach ($categories as $index => $name) {
            BlogCategory::updateOrCreate(
                ['slug' => \Illuminate\Support\Str::slug($name)],
                [
                    'name' => $name,
                    'sort_order' => $index + 1,
                    'is_active' => true,
                ]
            );
        }
    }
}
