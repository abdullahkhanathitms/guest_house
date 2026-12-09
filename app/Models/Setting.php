<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $fillable = [
        'key',
        'value',
        'group',
        'type',
    ];

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $all = self::getAllCached();

        return $all[$key] ?? $default;
    }

    public static function setValue(string $key, mixed $value, string $group = 'general', string $type = 'string'): void
    {
        $stored = is_array($value) ? json_encode($value) : (string) $value;

        self::updateOrCreate(
            ['key' => $key],
            [
                'value' => $stored,
                'group' => $group,
                'type' => $type,
            ]
        );

        Cache::forget('app_settings_map');
    }

    /**
     * @return array<string, mixed>
     */
    public static function getAllCached(): array
    {
        return Cache::rememberForever('app_settings_map', function (): array {
            return self::query()->pluck('value', 'key')->toArray();
        });
    }

    public static function clearCache(): void
    {
        Cache::forget('app_settings_map');
    }
}
