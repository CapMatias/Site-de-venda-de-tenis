<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

/**
 * Commercial rules editable in the admin panel without deploy.
 * Reads the `settings` table (cached) and falls back to config/store.php.
 */
class Settings
{
    private const CACHE_KEY = 'store.settings';

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->all()[$key] ?? config("store.{$key}", $default);
    }

    public function int(string $key): int
    {
        return (int) $this->get($key);
    }

    public function set(string $key, mixed $value): void
    {
        Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        Cache::forget(self::CACHE_KEY);
    }

    /** @return array<string, mixed> */
    private function all(): array
    {
        return Cache::rememberForever(
            self::CACHE_KEY,
            fn () => Setting::query()->pluck('value', 'key')->all(),
        );
    }
}
