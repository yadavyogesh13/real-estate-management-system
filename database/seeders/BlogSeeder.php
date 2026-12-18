<?php

namespace Database\Seeders;

use App\Models\Blog;
use App\Models\BlogCategory;
use App\Models\BlogSeo;
use App\Models\User;
use Illuminate\Database\Seeder;

class BlogSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::first();

        if (!$user) {
            $this->command->warn('Create a user first.');
            return;
        }

        $category = BlogCategory::where(
            'slug',
            'buying-guide'
        )->first();

        $blog = Blog::updateOrCreate(
            ['slug' => 'how-to-buy-a-property-in-kalyan'],
            [
                'author_id' => $user->id,
                'title' => 'How to Buy a Property in Kalyan',
                'excerpt' => 'A practical guide to buying residential property in Kalyan.',
                'content' => '<h2>Introduction</h2><p>Understand your budget, shortlist properties, verify documents and review the purchase agreement before buying.</p>',
                'status' => 'published',
                'is_featured' => true,
                'published_at' => now(),
            ]
        );

        if ($category) {
            $blog->categories()->syncWithoutDetaching([
                $category->id,
            ]);
        }

        BlogSeo::updateOrCreate(
            ['blog_id' => $blog->id],
            [
                'meta_title' => 'How to Buy a Property in Kalyan',
                'meta_description' => 'Learn important steps to buy a property in Kalyan.',
                'meta_keywords' => 'Kalyan property, buying property, real estate',
                'robots' => 'index,follow',
            ]
        );
    }
}
