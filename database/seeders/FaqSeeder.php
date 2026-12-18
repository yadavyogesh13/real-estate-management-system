<?php

namespace Database\Seeders;

use App\Models\Faq;
use Illuminate\Database\Seeder;

class FaqSeeder extends Seeder
{
    public function run(): void
    {
        $faqs = [
            [
                'category' => 'Buying',
                'question' => 'What documents should I check before buying a property?',
                'answer' => 'You should verify the title documents, ownership records, approved building plans, applicable certificates and other relevant legal documents with a qualified property lawyer.',
                'sort_order' => 1,
            ],
            [
                'category' => 'Buying',
                'question' => 'Can I schedule a property visit?',
                'answer' => 'Yes. You can contact our team or submit an enquiry to request a property visit.',
                'sort_order' => 2,
            ],
            [
                'category' => 'Selling',
                'question' => 'How can I list my property on your website?',
                'answer' => 'Submit your property details through the property owner submission form. Our team will review the information and contact you.',
                'sort_order' => 3,
            ],
            [
                'category' => 'Renting',
                'question' => 'Can I enquire about rental properties?',
                'answer' => 'Yes. You can contact our agency with your preferred location, budget and property requirements.',
                'sort_order' => 4,
            ],
            [
                'category' => 'General',
                'question' => 'How can I contact your agency?',
                'answer' => 'You can contact us through the Contact Us page, phone number or email address displayed on our website.',
                'sort_order' => 5,
            ],
        ];

        foreach ($faqs as $faq) {
            Faq::updateOrCreate(
                ['question' => $faq['question']],
                [
                    ...$faq,
                    'is_active' => true,
                ]
            );
        }
    }
}