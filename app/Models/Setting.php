<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Site-wide switches an admin flips in Admin → Site settings, stored as key/value rows.
 */
class Setting extends Model
{
    /** Whether the mobile apps are live in the stores (otherwise the site says "coming soon"). */
    public const APPS_AVAILABLE = 'apps_available';

    /** Whether new visitors can create an account (free-trial signup, /register and the app's register endpoint). */
    public const SIGNUPS_OPEN = 'signups_open';

    protected $fillable = ['key', 'value'];

    public static function valueOf(string $key, mixed $default = null): mixed
    {
        $value = static::query()->where('key', $key)->value('value');

        return $value === null ? $default : $value;
    }

    public static function put(string $key, mixed $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
    }

    public static function appsAvailable(): bool
    {
        return (bool) static::valueOf(self::APPS_AVAILABLE, false);
    }

    /**
     * Open unless an admin has switched sign-ups off, so a fresh install accepts new members.
     */
    public static function signupsOpen(): bool
    {
        return (bool) static::valueOf(self::SIGNUPS_OPEN, true);
    }
}
