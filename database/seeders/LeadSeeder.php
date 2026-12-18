<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Lead;
use App\Models\Property;
use App\Models\LeadActivity;
use Illuminate\Database\Seeder;

class LeadSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::query()->first();

        if (!$user) {
            $this->command->warn(
                'LeadSeeder skipped: create a user first.'
            );

            return;
        }

        // Find a property if one exists.
        $property = Property::query()->first();

        // Create or update sample lead.
        $lead = Lead::updateOrCreate(
            ['email' => 'rahul.sharma@example.com'],
            [
                'assigned_to' => $user->id,
                'created_by' => $user->id,

                'name' => 'Rahul Sharma',
                'phone' => '9876543210',
                'alternate_phone' => null,

                'source' => 'website',
                'source_reference' => 'website-contact-form-001',

                'message' => 'Looking for a 2 BHK apartment in Kalyan East.',

                'status' => 'new',
                'priority' => 'high',

                'budget_min' => 5000000,
                'budget_max' => 7500000,

                'preferred_listing_type' => 'sale',

                'preferred_category_id' => $property?->category_id,
                'preferred_location_id' => $property?->location_id,

                'preferred_bedrooms' => 2,

                'preferred_area_min' => 700,
                'preferred_area_max' => 1000,

                'last_contacted_at' => null,
                'next_follow_up_at' => now()->addDay(),

                'converted_at' => null,
                'lost_at' => null,
                'lost_reason' => null,
            ]
        );

        // Connect lead to an existing property.
        if ($property) {
            $lead->properties()->syncWithoutDetaching([
                $property->id => [
                    'is_primary' => true,
                    'interest_status' => 'interested',
                    'notes' => 'Customer is interested in this property.',
                ],
            ]);
        }

        // Record initial enquiry activity.
        LeadActivity::firstOrCreate(
            [
                'lead_id' => $lead->id,
                'subject' => 'Initial website enquiry',
            ],
            [
                'performed_by' => $user->id,
                'activity_type' => 'note',
                'description' => 'Customer submitted an enquiry through the website.',
                'outcome' => 'new_enquiry',
                'activity_at' => now(),
                'metadata' => [
                    'source' => 'website',
                    'reference' => 'website-contact-form-001',
                ],
            ]
        );

        $this->command->info(
            'Sample lead created or updated successfully.'
        );
    }
}
