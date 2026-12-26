<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class CmsPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            // Blog categories
            'blog_category.view' => ['View Blog Categories', 'blog_categories'],
            'blog_category.create' => ['Create Blog Categories', 'blog_categories'],
            'blog_category.update' => ['Update Blog Categories', 'blog_categories'],
            'blog_category.delete' => ['Delete Blog Categories', 'blog_categories'],

            // Blogs
            'blog.view' => ['View Blogs', 'blogs'],
            'blog.create' => ['Create Blogs', 'blogs'],
            'blog.update' => ['Update Blogs', 'blogs'],
            'blog.delete' => ['Delete Blogs', 'blogs'],
            'blog.publish' => ['Publish Blogs', 'blogs'],

            // Pages
            'page.view' => ['View Pages', 'pages'],
            'page.create' => ['Create Pages', 'pages'],
            'page.update' => ['Update Pages', 'pages'],
            'page.delete' => ['Delete Pages', 'pages'],
            'page.publish' => ['Publish Pages', 'pages'],

            // FAQs
            'faq.view' => ['View FAQs', 'faqs'],
            'faq.create' => ['Create FAQs', 'faqs'],
            'faq.update' => ['Update FAQs', 'faqs'],
            'faq.delete' => ['Delete FAQs', 'faqs'],

            // Testimonials
            'testimonial.view' => ['View Testimonials', 'testimonials'],
            'testimonial.create' => ['Create Testimonials', 'testimonials'],
            'testimonial.update' => ['Update Testimonials', 'testimonials'],
            'testimonial.delete' => ['Delete Testimonials', 'testimonials'],

            // Social links
            'social_link.view' => ['View Social Links', 'social_links'],
            'social_link.create' => ['Create Social Links', 'social_links'],
            'social_link.update' => ['Update Social Links', 'social_links'],
            'social_link.delete' => ['Delete Social Links', 'social_links'],

            // Settings
            'setting.view' => ['View Settings', 'settings'],
            'setting.update' => ['Update Settings', 'settings'],
        ];

        foreach ($permissions as $slug => [$name, $module]) {
            Permission::updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $name,
                    'module' => $module,
                    'description' => $name,
                    'is_active' => true,
                ]
            );
        }

        $admin = Role::where('slug', 'admin')->first();

        if ($admin) {
            $ids = Permission::whereIn('slug', array_keys($permissions))
                ->pluck('id')
                ->all();

            $admin->permissions()->syncWithoutDetaching($ids);
        }
    }
}