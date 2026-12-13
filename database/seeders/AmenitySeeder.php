<?php

namespace Database\Seeders;

use App\Models\Amenity;
use Illuminate\Database\Seeder;

class AmenitySeeder extends Seeder
{
    public function run(): void
    {
        $amenities = [
            'Basic' => [
                ['name' => 'Lift', 'slug' => 'lift', 'icon' => 'bi bi-building-up'],
                ['name' => 'Parking', 'slug' => 'parking', 'icon' => 'bi bi-car-front'],
                ['name' => 'Power Backup', 'slug' => 'power-backup', 'icon' => 'bi bi-lightning'],
                ['name' => 'Water Supply', 'slug' => 'water-supply', 'icon' => 'bi bi-droplet'],
            ],

            'Security' => [
                ['name' => 'CCTV', 'slug' => 'cctv', 'icon' => 'bi bi-camera-video'],
                ['name' => '24/7 Security', 'slug' => 'security', 'icon' => 'bi bi-shield-check'],
                ['name' => 'Fire Safety', 'slug' => 'fire-safety', 'icon' => 'bi bi-fire'],
            ],

            'Recreation' => [
                ['name' => 'Gym', 'slug' => 'gym', 'icon' => 'bi bi-activity'],
                ['name' => 'Swimming Pool', 'slug' => 'swimming-pool', 'icon' => 'bi bi-water'],
                ['name' => 'Garden', 'slug' => 'garden', 'icon' => 'bi bi-flower1'],
                ['name' => 'Children Play Area', 'slug' => 'play-area', 'icon' => 'bi bi-emoji-smile'],
                ['name' => 'Club House', 'slug' => 'club-house', 'icon' => 'bi bi-house'],
            ],

            'Convenience' => [
                ['name' => 'Intercom', 'slug' => 'intercom', 'icon' => 'bi bi-telephone'],
                ['name' => 'Internet', 'slug' => 'internet', 'icon' => 'bi bi-wifi'],
                ['name' => 'Visitor Parking', 'slug' => 'visitor-parking', 'icon' => 'bi bi-car-front-fill'],
            ],
        ];

        foreach ($amenities as $group => $items) {

            foreach ($items as $item) {

                Amenity::updateOrCreate(
                    ['slug' => $item['slug']],
                    [
                        'name' => $item['name'],
                        'group' => $group,
                        'icon' => $item['icon'],
                        'is_active' => true,
                    ]
                );
            }
        }
    }
}
