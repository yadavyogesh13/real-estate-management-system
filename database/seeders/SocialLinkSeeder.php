<?php

namespace Database\Seeders;

use App\Models\SocialLink;
use Illuminate\Database\Seeder;

class SocialLinkSeeder extends Seeder
{
    public function run(): void
    {
        $links = [
            [
                'platform' => 'facebook',
                'label' => 'Facebook',
                'url' => 'https://www.facebook.com/',
                'icon' => 'facebook',
                'sort_order' => 1,
            ],
            [
                'platform' => 'instagram',
                'label' => 'Instagram',
                'url' => 'https://www.instagram.com/',
                'icon' => 'instagram',
                'sort_order' => 2,
            ],
            [
                'platform' => 'youtube',
                'label' => 'YouTube',
                'url' => 'https://www.youtube.com/',
                'icon' => 'youtube',
                'sort_order' => 3,
            ],
            [
                'platform' => 'linkedin',
                'label' => 'LinkedIn',
                'url' => 'https://www.linkedin.com/',
                'icon' => 'linkedin',
                'sort_order' => 4,
            ],
            [
                'platform' => 'x',
                'label' => 'X',
                'url' => 'https://x.com/',
                'icon' => 'x',
                'sort_order' => 5,
            ],
        ];

        foreach ($links as $link) {
            SocialLink::updateOrCreate(
                ['platform' => $link['platform']],
                [
                    ...$link,
                    'is_active' => false,
                ]
            );
        }
    }
}