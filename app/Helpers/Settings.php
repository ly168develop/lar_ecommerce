<?php

declare(strict_types=1);

namespace App\Helpers;

use App\Services\SettingsService;

/** Thin static accessor so Blade views can read a setting without injecting the service. */
final class Settings
{
    public static function get(string $key, mixed $default = null): mixed
    {
        return app(SettingsService::class)->get($key, $default);
    }
}
