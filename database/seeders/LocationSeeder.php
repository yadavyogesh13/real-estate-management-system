<?php

namespace Database\Seeders;

use App\Models\Location;
use Illuminate\Database\Seeder;

class LocationSeeder extends Seeder
{
    public function run(): void
    {
        // Country
        $india = Location::updateOrCreate(
            ['parent_id' => null, 'slug' => 'india'],
            [
                'name' => 'India',
                'location_type' => 'country',
                'code' => 'IN',
                'is_active' => true,
            ]
        );

        // State
        $maharashtra = $this->createLocation(
            $india->id,
            'Maharashtra',
            'maharashtra',
            'state'
        );

        // District
        $thane = $this->createLocation(
            $maharashtra->id,
            'Thane',
            'thane',
            'district'
        );

        // City
        $kalyan = $this->createLocation(
            $thane->id,
            'Kalyan',
            'kalyan',
            'city'
        );

        // Localities
        $kalyanEast = $this->createLocation(
            $kalyan->id,
            'Kalyan East',
            'kalyan-east',
            'locality'
        );

        $kalyanWest = $this->createLocation(
            $kalyan->id,
            'Kalyan West',
            'kalyan-west',
            'locality'
        );

        // Areas under Kalyan East
        $this->createLocation(
            $kalyanEast->id,
            'Khadegolavali',
            'khadegolavali',
            'area',
            '421306'
        );

        $this->createLocation(
            $kalyanEast->id,
            'Kolsewadi',
            'kolsewadi',
            'area'
        );

        // Areas under Kalyan West
        $this->createLocation(
            $kalyanWest->id,
            'Khadakpada',
            'khadakpada',
            'area'
        );

        $this->createLocation(
            $kalyanWest->id,
            'Wayle Nagar',
            'wayle-nagar',
            'area'
        );
    }

    private function createLocation(
        int $parentId,
        string $name,
        string $slug,
        string $type,
        ?string $pincode = null
    ): Location {

        return Location::updateOrCreate(
            [
                'parent_id' => $parentId,
                'slug' => $slug,
            ],
            [
                'name' => $name,
                'location_type' => $type,
                'pincode' => $pincode,
                'is_active' => true,
            ]
        );
    }
}
