<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = [
        'group',
        'key',
        'value',
        'type',
        'label',
        'description',
        'is_public',
    ];

    protected function casts(): array
    {
        return [
            'is_public' => 'boolean',
        ];
    }

    public function scopePublic(Builder $query): Builder
    {
        return $query->where('is_public', true);
    }

    public function scopeOfGroup(
        Builder $query,
        string $group
    ): Builder {
        return $query->where('group', $group);
    }

    /**
     * Retrieve a setting by group and key.
     */
    public static function getValue(
        string $key,
        mixed $default = null,
        string $group = 'general'
    ): mixed {
        $setting = static::where('group', $group)
            ->where('key', $key)
            ->first();

        if (!$setting) {
            return $default;
        }

        return match ($setting->type) {
            'boolean' => filter_var(
                $setting->value,
                FILTER_VALIDATE_BOOLEAN
            ),
            'integer' => (int) $setting->value,
            'json' => json_decode(
                $setting->value ?? 'null',
                true
            ),
            default => $setting->value,
        };
    }
}