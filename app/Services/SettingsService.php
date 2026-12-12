<?php

namespace App\Services;

use App\Models\CompanySetting;
use Illuminate\Support\Facades\Cache;

class SettingsService
{
    /**
     * Single cache key holding every setting as key => value.
     *
     * The old implementation cached one entry per key, and the Blade views read
     * company name + logos on nearly every render, so a cold cache meant several
     * queries per page. One lookup covers all of them.
     */
    private const CACHE_KEY = 'company_settings_all';

    private const CACHE_TTL_SECONDS = 3600;

    /**
     * All settings, loaded in one query and cached.
     *
     * @return array<string, string>
     */
    private static function all(): array
    {
        try {
            return Cache::remember(
                self::CACHE_KEY,
                self::CACHE_TTL_SECONDS,
                fn () => CompanySetting::pluck('value', 'key')->all()
            );
        } catch (\Exception $e) {
            // A cache/DB failure must not take the page down; fall back to a
            // direct read, and to empty settings if that fails too.
            try {
                return CompanySetting::pluck('value', 'key')->all();
            } catch (\Exception $inner) {
                return [];
            }
        }
    }

    /**
     * Get a setting value by key
     */
    public static function get(string $key, $default = null)
    {
        return self::all()[$key] ?? $default;
    }

    /**
     * Set a setting value
     */
    public static function set(string $key, $value): void
    {
        CompanySetting::updateOrCreate(
            ['key' => $key],
            ['value' => $value]
        );

        self::clearCache();
    }

    /**
     * Clear all settings cache
     */
    public static function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Get company name
     */
    public static function getCompanyName(): string
    {
        return (string) self::get('company_name', 'SIPD');
    }

    /**
     * Get logo path for light mode
     */
    public static function getLogoLight(): ?string
    {
        $logo = self::get('logo_light');

        return $logo ? asset('storage/'.$logo) : null;
    }

    /**
     * Get logo path for dark mode
     */
    public static function getLogoDark(): ?string
    {
        $logo = self::get('logo_dark');

        return $logo ? asset('storage/'.$logo) : null;
    }

    /**
     * Get favicon path
     */
    public static function getFavicon(): ?string
    {
        $favicon = self::get('favicon');

        return $favicon ? asset('storage/'.$favicon) : null;
    }

    /**
     * Get primary color as hex
     */
    public static function getPrimaryColor(): string
    {
        return (string) self::get('primary_color', '#3b82f6');
    }
}
