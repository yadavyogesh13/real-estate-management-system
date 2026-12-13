<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'Residential' => [
                'slug' => 'residential',
                'children' => [
                    ['name' => 'Apartment', 'slug' => 'apartment'],
                    ['name' => 'Flat', 'slug' => 'flat'],
                    ['name' => 'Villa', 'slug' => 'villa'],
                    ['name' => 'Independent House', 'slug' => 'independent-house'],
                    ['name' => 'Plot', 'slug' => 'plot'],
                    ['name' => 'Penthouse', 'slug' => 'penthouse'],
                ],
            ],

            'Commercial' => [
                'slug' => 'commercial',
                'children' => [
                    ['name' => 'Office Space', 'slug' => 'office-space'],
                    ['name' => 'Shop', 'slug' => 'shop'],
                    ['name' => 'Warehouse', 'slug' => 'warehouse'],
                    ['name' => 'Commercial Plot', 'slug' => 'commercial-plot'],
                    ['name' => 'Showroom', 'slug' => 'showroom'],
                ],
            ],

            'Industrial' => [
                'slug' => 'industrial',
                'children' => [
                    ['name' => 'Industrial Land', 'slug' => 'industrial-land'],
                    ['name' => 'Factory', 'slug' => 'factory'],
                    ['name' => 'Industrial Shed', 'slug' => 'industrial-shed'],
                ],
            ],
        ];

        foreach ($categories as $name => $data) {

            $parent = Category::updateOrCreate(
                ['slug' => $data['slug']],
                [
                    'parent_id' => null,
                    'name' => $name,
                    'is_active' => true,
                ]
            );

            foreach ($data['children'] as $child) {

                Category::updateOrCreate(
                    ['slug' => $child['slug']],
                    [
                        'parent_id' => $parent->id,
                        'name' => $child['name'],
                        'is_active' => true,
                    ]
                );
            }
        }
    }
}
