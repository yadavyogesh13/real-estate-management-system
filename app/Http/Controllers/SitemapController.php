<?php

namespace App\Http\Controllers;

use App\Models\Blog;
use App\Models\Page;
use App\Models\Property;

class SitemapController extends Controller
{
    public function index()
    {
        $properties = Property::query()
            ->where('status', 'published')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->select(['slug', 'updated_at', 'published_at'])
            ->get();

        $blogs = Blog::query()
            ->where('status', 'published')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->select(['slug', 'updated_at', 'published_at'])
            ->get();

        $pages = Page::query()
            ->where('status', 'published')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->select(['slug', 'updated_at', 'published_at'])
            ->get();

        return response()
            ->view('seo.sitemap', compact(
                'properties',
                'blogs',
                'pages'
            ))
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}