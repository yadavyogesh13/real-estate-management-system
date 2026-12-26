<?php

namespace App\Services;

use App\Models\Property;
use App\Models\PropertyView;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class PropertyViewService
{
    public function track(Property $property, Request $request): array
    {
        if ($property->status !== 'published') {
            abort(404, 'Property not found.');
        }

        $userAgent = (string) $request->userAgent();

        // Use a keyed hash. Never save the raw IP address.
        $visitorHash = hash_hmac(
            'sha256',
            ($request->ip() ?? 'unknown') . '|' . $userAgent,
            (string) config('app.key')
        );

        $recentView = PropertyView::query()
            ->where('property_id', $property->id)
            ->where('visitor_hash', $visitorHash)
            ->where('viewed_at', '>=', now()->subMinutes(30))
            ->exists();

        if (!$recentView) {
            PropertyView::create([
                'property_id' => $property->id,
                'user_id' => $request->user()?->id,
                'visitor_hash' => $visitorHash,
                'source' => $request->input('source', 'direct'),
                'referrer' => $this->safeReferrer($request),
                'device_type' => $this->detectDevice($userAgent),
                'viewed_at' => now(),
            ]);
        }

        return [
            'tracked' => !$recentView,
            'property_id' => $property->id,
        ];
    }

    private function safeReferrer(Request $request): ?string
    {
        $referrer = $request->headers->get('referer');

        if (!$referrer) {
            return null;
        }

        // Avoid storing an excessively long value.
        return mb_substr($referrer, 0, 2000);
    }

    private function detectDevice(string $userAgent): string
    {
        if (preg_match('/ipad|tablet/i', $userAgent)) {
            return 'tablet';
        }

        if (preg_match('/mobile|android|iphone|ipod/i', $userAgent)) {
            return 'mobile';
        }

        if ($userAgent === '') {
            return 'unknown';
        }

        return 'desktop';
    }
}