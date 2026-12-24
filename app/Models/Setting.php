<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

class Setting extends Model
{
    public const CACHE_KEY = 'vita.settings';

    protected $fillable = [
        'key',
        'value',
    ];

    /**
     * @return array<string, ?string>
     */
    public static function allCached(): array
    {
        try {
            if (! Schema::hasTable('settings')) {
                return [];
            }

            return self::query()->pluck('value', 'key')->all();
        } catch (Throwable) {
            return [];
        }
    }

    public static function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $settings = self::allCached();

        if (! array_key_exists($key, $settings) || $settings[$key] === null) {
            return $default;
        }

        return $settings[$key];
    }

    public static function set(string $key, mixed $value): void
    {
        self::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $value !== null ? (string) $value : null],
        );

        self::clearCache();
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public static function setMany(array $values): void
    {
        foreach ($values as $key => $value) {
            self::query()->updateOrCreate(
                ['key' => $key],
                ['value' => $value !== null ? (string) $value : null],
            );
        }

        self::clearCache();
    }

    public static function hydrateVitaConfig(): void
    {
        $settings = self::allCached();

        if (isset($settings['free_ai_daily_tokens']) && is_numeric($settings['free_ai_daily_tokens'])) {
            config(['vita.plans.free.ai_daily_tokens' => (int) $settings['free_ai_daily_tokens']]);
        }

        if (array_key_exists('admin_whatsapp', $settings)) {
            config(['vita.admin_whatsapp' => (string) ($settings['admin_whatsapp'] ?? '')]);
        }
    }
}
