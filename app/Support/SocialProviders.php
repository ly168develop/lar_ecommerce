<?php

declare(strict_types=1);

namespace App\Support;

/** Which OAuth providers may be used: only those with credentials configured. */
final class SocialProviders
{
    public const LABELS = ['google' => 'Google', 'facebook' => 'Facebook'];

    public static function enabled(string $provider): bool
    {
        return array_key_exists($provider, self::LABELS)
            && config("services.{$provider}.enabled", true)
            && filled(config("services.{$provider}.client_id"))
            && filled(config("services.{$provider}.client_secret"));
    }

    /** @return array<string, string> provider => label, configured ones only */
    public static function available(): array
    {
        return array_filter(self::LABELS, fn (string $label, string $provider) => self::enabled($provider), ARRAY_FILTER_USE_BOTH);
    }
}
