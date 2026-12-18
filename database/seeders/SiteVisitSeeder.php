<?php

namespace Database\Seeders;

use App\Models\Lead;
use App\Models\Property;
use App\Models\SiteVisit;
use App\Models\User;
use Illuminate\Database\Seeder;

class SiteVisitSeeder extends Seeder
{
    public function run(): void
    {
        $lead = Lead::first();

        $user = User::first();

        if (!$lead || !$user) {
            $this->command->warn(
                'Site visit skipped: create a lead and user first.'
            );

            return;
        }

        // Prefer a property already linked to this lead.
        $property = $lead->properties()->first()
            ?? Property::first();

        if (!$property) {
            $this->command->warn(
                'Site visit skipped: no property found.'
            );

            return;
        }

        $scheduledAt = now()->addDay()->setTime(11, 0);

        SiteVisit::firstOrCreate(
            [
                'lead_id' => $lead->id,
                'property_id' => $property->id,
                'scheduled_at' => $scheduledAt,
            ],
            [
                'assigned_to' => $user->id,
                'created_by' => $user->id,
                'status' => 'scheduled',
                'meeting_point' => $property->address
                    ?? 'At the property location',
                'customer_notes' => 'Interested in viewing this property.',
                'internal_notes' => 'Demo site visit created by seeder.',
            ]
        );

        $this->command->info('Demo site visit seeded successfully.');
    }
}
