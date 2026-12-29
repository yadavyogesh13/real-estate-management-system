<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\View\View;

class ManagementPageController extends Controller
{
    private const CMS_MODULES = [
        'blog-categories' => [
            'title' => 'Blog Categories',
            'permission' => 'blog_category',
        ],
        'blogs' => [
            'title' => 'Blogs',
            'permission' => 'blog',
        ],
        'pages' => [
            'title' => 'Website Pages',
            'permission' => 'page',
        ],
        'faqs' => [
            'title' => 'FAQs',
            'permission' => 'faq',
        ],
        'testimonials' => [
            'title' => 'Testimonials',
            'permission' => 'testimonial',
        ],
        'social-links' => [
            'title' => 'Social Links',
            'permission' => 'social_link',
        ],
        'settings' => [
            'title' => 'Website Settings',
            'permission' => 'setting',
        ],
    ];

    public function cms(string $module): View
    {
        abort_unless(isset(self::CMS_MODULES[$module]), 404);

        $configuration = self::CMS_MODULES[$module];
        $configuration['module'] = $module;
        $configuration['permissions'] = $this->permissions(
            $configuration['permission']
        );
        $configuration['canViewBlogCategories'] = $this->can('blog_category.view');

        return view('admin.management.index', [
            'configuration' => $configuration,
        ]);
    }

    public function ownerSubmissions(): View
    {
        return view('admin.owner-submissions.index', [
            'permissions' => [
                'assign' => $this->can('owner_submission.assign'),
                'approve' => $this->can('owner_submission.approve'),
                'reject' => $this->can('owner_submission.reject'),
                'convert' => $this->can('owner_submission.convert'),
            ],
            'reviewers' => User::query()
                ->where('status', 'active')
                ->orderBy('name')
                ->get(['id', 'name']),
        ]);
    }

    public function analytics(): View
    {
        return view('admin.analytics.index');
    }

    public function reports(): View
    {
        return view('admin.reports.index');
    }

    private function permissions(string $prefix): array
    {
        return [
            'create' => $this->can("{$prefix}.create"),
            'update' => $this->can("{$prefix}.update"),
            'delete' => $this->can("{$prefix}.delete"),
            'publish' => $this->can("{$prefix}.publish"),
        ];
    }

    private function can(string $permission): bool
    {
        $user = auth()->user();
        $role = $user?->role;
        $role?->loadMissing('permissions');

        if ($role?->slug === 'admin') {
            return true;
        }

        return (bool) ($role?->is_active
            && $role->permissions
                ->contains(fn ($item) => $item->slug === $permission && $item->is_active));
    }
}
