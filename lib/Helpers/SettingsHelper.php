<?php
/**
 * Settings Helper - BIGBANG SEO
 */

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

use WHMCS\Database\Capsule;

class SettingsHelper
{
    private static array $cache = [];

    /**
     * Get a setting value
     */
    public function get(string $key, mixed $default = null): mixed
    {
        if (isset(self::$cache[$key])) {
            return self::$cache[$key];
        }

        $row = Capsule::table('seo_settings')
            ->where('setting_key', $key)
            ->first();

        $value = $row ? $row->setting_value : $default;
        self::$cache[$key] = $value;

        return $value;
    }

    /**
     * Set a setting value
     */
    public function set(string $key, mixed $value): void
    {
        Capsule::table('seo_settings')->updateOrInsert(
            ['setting_key' => $key],
            ['setting_value' => $value, 'updated_at' => date('Y-m-d H:i:s')]
        );
        self::$cache[$key] = $value;
    }

    /**
     * Get all settings as key => value array
     */
    public function getAll(): array
    {
        $rows   = Capsule::table('seo_settings')->get();
        $result = [];
        foreach ($rows as $row) {
            $result[$row->setting_key] = $row->setting_value;
        }
        return $result;
    }

    /**
     * Get multiple settings at once
     */
    public function getMultiple(array $keys): array
    {
        $rows   = Capsule::table('seo_settings')->whereIn('setting_key', $keys)->get();
        $result = [];
        foreach ($rows as $row) {
            $result[$row->setting_key] = $row->setting_value;
            self::$cache[$row->setting_key] = $row->setting_value;
        }
        return $result;
    }

    /**
     * Delete a setting
     */
    public function delete(string $key): void
    {
        Capsule::table('seo_settings')->where('setting_key', $key)->delete();
        unset(self::$cache[$key]);
    }

    /**
     * Clear cache
     */
    public function clearCache(): void
    {
        self::$cache = [];
    }
}
