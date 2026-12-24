<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

class SystemSetting extends Model
{
    public const CACHE_KEY = 'vita.system_settings';

    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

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
            if (! Schema::hasTable('system_settings')) {
                return [];
            }

            return Cache::rememberForever(self::CACHE_KEY, static function (): array {
                return self::query()->pluck('value', 'key')->all();
            });
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * @param  array<string, ?string>  $values
     */
    public static function setMany(array $values): void
    {
        foreach ($values as $key => $value) {
            self::query()->updateOrCreate(
                ['key' => $key],
                ['value' => $value],
            );
        }

        Cache::forget(self::CACHE_KEY);
    }

    public static function hydrateVitaConfig(): void
    {
        $settings = self::allCached();

        if (isset($settings['free_vibot_daily_tokens']) && is_numeric($settings['free_vibot_daily_tokens'])) {
            config(['vita.plans.free.vibot_daily_tokens' => (int) $settings['free_vibot_daily_tokens']]);
        }

        if (isset($settings['free_voice_daily_tokens']) && is_numeric($settings['free_voice_daily_tokens'])) {
            config(['vita.plans.free.voice_daily_tokens' => (int) $settings['free_voice_daily_tokens']]);
        }

        if (array_key_exists('admin_whatsapp', $settings)) {
            config(['vita.admin_whatsapp' => (string) ($settings['admin_whatsapp'] ?? '')]);
        }
    }
}
