<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            [
                'group' => 'general',
                'key' => 'site_name',
                'value' => 'Real Estate Agency',
                'type' => 'string',
                'label' => 'Website Name',
                'is_public' => true,
            ],
            [
                'group' => 'general',
                'key' => 'site_tagline',
                'value' => 'Find Your Dream Property',
                'type' => 'string',
                'label' => 'Website Tagline',
                'is_public' => true,
            ],
            [
                'group' => 'general',
                'key' => 'site_logo',
                'value' => null,
                'type' => 'image',
                'label' => 'Website Logo',
                'is_public' => true,
            ],
            [
                'group' => 'general',
                'key' => 'site_favicon',
                'value' => null,
                'type' => 'image',
                'label' => 'Website Favicon',
                'is_public' => true,
            ],
            [
                'group' => 'contact',
                'key' => 'contact_email',
                'value' => 'info@example.com',
                'type' => 'string',
                'label' => 'Contact Email',
                'is_public' => true,
            ],
            [
                'group' => 'contact',
                'key' => 'contact_phone',
                'value' => '+919000000000',
                'type' => 'string',
                'label' => 'Contact Phone',
                'is_public' => true,
            ],
            [
                'group' => 'contact',
                'key' => 'office_address',
                'value' => 'Kalyan, Maharashtra, India',
                'type' => 'text',
                'label' => 'Office Address',
                'is_public' => true,
            ],
            [
                'group' => 'business',
                'key' => 'currency',
                'value' => 'INR',
                'type' => 'string',
                'label' => 'Currency',
                'is_public' => true,
            ],
            [
                'group' => 'business',
                'key' => 'area_unit',
                'value' => 'sqft',
                'type' => 'string',
                'label' => 'Default Area Unit',
                'is_public' => true,
            ],
        ];

        foreach ($settings as $setting) {
            Setting::updateOrCreate(
                [
                    'group' => $setting['group'],
                    'key' => $setting['key'],
                ],
                $setting
            );
        }
    }
}