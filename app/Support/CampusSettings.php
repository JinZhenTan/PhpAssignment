<?php

/*
 * System settings (shared by all members).
 * Author: Ng Shao Kang (Member A)
 */

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/**
 * Reads system settings: defaults from config/campus.php, overridden by the
 * values the admin saved in storage/app/campus-settings.json.
 */
class CampusSettings
{
    private const FILE = 'campus-settings.json';

    private static ?array $cache = null;

    public static function all(): array
    {
        if (self::$cache === null) {
            $saved = Storage::disk('local')->exists(self::FILE)
                ? (json_decode(Storage::disk('local')->get(self::FILE), true) ?: [])
                : [];
            $merged = array_replace_recursive(config('campus'), $saved);
            // Lists are replaced whole, so an entry removed in System settings stays removed.
            foreach (['facility_types', 'equipment_categories'] as $list) {
                if (isset($saved[$list])) {
                    $merged[$list] = $saved[$list];
                }
            }
            self::$cache = $merged;
        }

        return self::$cache;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return data_get(self::all(), $key, $default);
    }

    public static function rule(string $name): mixed
    {
        return self::get("rules.$name");
    }

    /** Save only the editable sections; secrets stay in .env. */
    public static function save(array $values): void
    {
        $allowed = array_intersect_key($values, array_flip(['venues', 'facility_types', 'equipment_categories', 'equipment_counter', 'rules']));
        Storage::disk('local')->put(self::FILE, json_encode($allowed, JSON_PRETTY_PRINT));
        self::$cache = null;
    }
}
