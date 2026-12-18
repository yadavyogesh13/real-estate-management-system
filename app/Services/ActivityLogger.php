<?php

namespace App\Services;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ActivityLogger
{
    public function log(
        string $action,
        ?Model $subject = null,
        ?string $description = null,
        array $properties = [],
        ?Request $request = null
    ): ActivityLog {
        $request ??= request();

        $ip = (string) $request->ip();
        $ipHash = null;

        if ($ip !== '') {
            $ipHash = hash_hmac(
                'sha256',
                $ip,
                (string) config('app.key')
            );
        }

        return ActivityLog::create([
            'user_id' => Auth::id(),
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'action' => $action,
            'description' => $description,
            'properties' => $properties ?: null,
            'ip_hash' => $ipHash,
            'user_agent' => $request->userAgent(),
        ]);
    }
}
