<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Category;
use App\Models\Location;
use App\Models\Amenity;
use App\Models\Property;
use Illuminate\Database\Seeder;

class PropertySeeder extends Seeder
{
    public function run(): void
    {
        // Use an existing user as the property creator.
        $user = User::query()->first();

        if (!$user) {
            $this->command->warn(
                'PropertySeeder skipped: create a user first.'
            );

            return;
        }

        // Fetch existing master data.
        $category = Category::where('slug', 'apartment')->first();

        $location = Location::where('slug', 'kalyan-east')->first();

        if (!$category || !$location) {
            $this->command->warn(
                'PropertySeeder skipped: required category or location missing.'
            );

            return;
        }

        // Create sample property.
        $property = Property::updateOrCreate(
            ['property_code' => 'PROP-0001'],
            [
                'user_id' => $user->id,
                'category_id' => $category->id,
                'location_id' => $location->id,

                'title' => '2 BHK Apartment in Kalyan East',
                'slug' => '2-bhk-apartment-kalyan-east',
                'description' => 'A spacious 2 BHK apartment with modern amenities and convenient access to local facilities.',

                'listing_type' => 'sale',
                'transaction_type' => 'resale',
                'property_condition' => 'ready_to_move',

                'price' => 6500000,
                'price_negotiable' => true,

                'maintenance_charge' => 2500,
                'security_deposit' => null,

                'area' => 850,
                'area_unit' => 'sqft',

                'bedrooms' => 2,
                'bathrooms' => 2,
                'balconies' => 1,

                'floor_number' => 5,
                'total_floors' => 12,

                'furnishing_status' => 'semi_furnished',
                'parking_spaces' => 1,
                'facing' => 'east',

                'possession_date' => null,

                'address' => 'Kalyan East, Maharashtra, India',

                'latitude' => null,
                'longitude' => null,

                'status' => 'published',
                'is_featured' => true,
                'published_at' => now(),
            ]
        );

        // Attach amenities without creating duplicate pivot records.
        $amenityIds = Amenity::whereIn('slug', [
            'lift',
            'parking',
            'cctv',
            'gym',
            'power-backup',
        ])->pluck('id')->all();

        $property->amenities()->sync($amenityIds);

        // Create or update SEO information.
        $property->seo()->updateOrCreate(
            ['property_id' => $property->id],
            [
                'meta_title' => '2 BHK Apartment for Sale in Kalyan East',
                'meta_description' => 'Explore this 2 BHK apartment for sale in Kalyan East. View property details, price and amenities.',
                'meta_keywords' => '2 BHK flat Kalyan East, apartment for sale Kalyan',
                'canonical_url' => null,
                'og_image' => null,
                'robots' => 'index,follow',
            ]
        );

        $this->command->info(
            'Sample property created or updated successfully.'
        );
    }
}
