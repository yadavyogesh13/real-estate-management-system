<?php

namespace Database\Seeders;

use App\Models\Permission;
use Illuminate\Database\Seeder;

class ContactOwnerPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            // Contact messages
            'contact_message.view' => 'View contact messages',
            'contact_message.assign' => 'Assign contact messages',
            'contact_message.reply' => 'Reply to contact messages',
            'contact_message.close' => 'Close contact messages',

            // Owner submissions
            'owner_submission.view' => 'View owner submissions',
            'owner_submission.assign' => 'Assign owner submission reviewers',
            'owner_submission.approve' => 'Approve owner submissions',
            'owner_submission.reject' => 'Reject owner submissions',
            'owner_submission.convert' => 'Convert owner submissions into properties',
        ];

        foreach ($permissions as $slug => $name) {
            Permission::updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $name,
                    'module' => str_starts_with($slug, 'contact_message.')
                        ? 'contact_messages'
                        : 'owner_submissions',
                    'description' => $name,
                    'is_active' => true,
                ]
            );
        }
    }
}