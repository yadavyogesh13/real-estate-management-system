<?php

namespace App\Services;

use App\Models\Property;
use App\Models\PropertyView;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class PropertyViewService
{
    /**
     * Record a property view.
     *
     * Repeat views from the same visitor for the same property
     * are ignored for 30 minutes.
     */
    public function record(Property $property, Request $request): ?PropertyView
    {
        // Only count publicly published properties.
        if ($property->status !== 'published') {
            return null;
        }

        $secret = (string) config('app.key');

        $ip = (string) $request->ip();
        $userAgent = (string) $request->userAgent();

        $visitorHash = null;
        $ipHash = null;

        if ($ip !== '') {
            $visitorHash = hash_hmac(
                'sha256',
                $ip . '|' . $userAgent,
                $secret
            );

            $ipHash = hash_hmac(
                'sha256',
                $ip,
                $secret
            );
        }

        // If a visitor identifier is available, prevent duplicate
        // counts for this property within 30 minutes.
        if ($visitorHash !== null) {
            $cacheKey = "property-view:{$property->id}:{$visitorHash}";

            $isNewView = Cache::add(
                $cacheKey,
                true,
                now()->addMinutes(30)
            );

            if (!$isNewView) {
                return null;
            }
        }

        return DB::transaction(function () use (
            $property,
            $request,
            $visitorHash,
            $ipHash,
            $userAgent
        ) {
            $view = PropertyView::create([
                'property_id' => $property->id,
                'user_id' => $request->user()?->id,
                'visitor_hash' => $visitorHash,
                'ip_hash' => $ipHash,
                'user_agent' => $userAgent ?: null,
                'referrer' => $request->headers->get('referer'),
                'viewed_at' => now(),
            ]);

            $property->increment('views_count');

            return $view;
        });
    }
}
