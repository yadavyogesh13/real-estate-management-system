<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\ContactMessage;
use App\Models\Location;
use App\Models\PropertyOwnerSubmission;
use App\Models\User;
use Illuminate\Database\Seeder;

class ContactAndOwnerSubmissionSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::first();

        if (!$user) {
            $this->command->warn('Create an admin user first.');
            return;
        }

        ContactMessage::firstOrCreate(
            [
                'email' => 'demo.visitor@example.com',
                'subject' => 'Property enquiry demo',
            ],
            [
                'name' => 'Demo Visitor',
                'phone' => '9000000001',
                'message' => 'I would like to know more about your available properties.',
                'source' => 'website',
                'assigned_to' => $user->id,
                'status' => 'new',
            ]
        );

        $category = Category::where('slug', 'apartment')->first();
        $location = Location::where('slug', 'kalyan-east')->first();

        if (!$category || !$location) {
            $this->command->warn(
                'Owner submission skipped: apartment category or Kalyan East location not found.'
            );

            return;
        }

        PropertyOwnerSubmission::firstOrCreate(
            [
                'owner_email' => 'demo.owner@example.com',
                'property_title' => 'Demo Owner 2BHK Apartment',
            ],
            [
                'owner_name' => 'Demo Property Owner',
                'owner_phone' => '9000000002',
                'category_id' => $category->id,
                'location_id' => $location->id,
                'listing_type' => 'sale',
                'expected_price' => 6500000,
                'price_negotiable' => true,
                'area' => 850,
                'area_unit' => 'sqft',
                'bedrooms' => 2,
                'bathrooms' => 2,
                'address' => 'Demo address, Kalyan East',
                'description' => 'Sample property owner submission for testing.',
                'status' => 'pending',
            ]
        );

        $this->command->info(
            'Contact message and owner submission seeded successfully.'
        );
    }
}
