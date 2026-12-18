<?php

namespace Database\Seeders;

use App\Models\Testimonial;
use Illuminate\Database\Seeder;

class TestimonialSeeder extends Seeder
{
    public function run(): void
    {
        $testimonials = [
            [
                'customer_name' => 'Rahul Sharma',
                'designation' => 'Property Buyer',
                'location' => 'Kalyan East',
                'content' => 'The team helped me understand the property buying process and shortlist suitable options.',
                'rating' => 5,
                'is_featured' => true,
                'sort_order' => 1,
            ],
            [
                'customer_name' => 'Priya Patil',
                'designation' => 'Home Buyer',
                'location' => 'Dombivli',
                'content' => 'The property search and communication experience was helpful and convenient.',
                'rating' => 5,
                'is_featured' => true,
                'sort_order' => 2,
            ],
        ];

        foreach ($testimonials as $testimonial) {
            Testimonial::updateOrCreate(
                [
                    'customer_name' => $testimonial['customer_name'],
                    'location' => $testimonial['location'],
                ],
                [
                    ...$testimonial,
                    'is_active' => false,
                ]
            );
        }
    }
}