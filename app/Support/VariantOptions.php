<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Variant options are edited as text: "Size: M; Màu: Đỏ" (or one pair per line).
 */
final class VariantOptions
{
    /**
     * @return array<string, string>|null null when the text is malformed
     */
    public static function parse(?string $text): ?array
    {
        $options = [];

        foreach (preg_split('/[;\r\n]+/', (string) $text, -1, PREG_SPLIT_NO_EMPTY) as $pair) {
            [$key, $value] = array_pad(explode(':', $pair, 2), 2, '');
            $key = trim($key);
            $value = trim($value);

            if ($key === '' || $value === '' || mb_strlen($key) > 50 || mb_strlen($value) > 100) {
                return null;
            }

            $options[$key] = $value;
        }

        return $options;
    }

    /** @param  array<string, string>|null  $options */
    public static function format(?array $options): string
    {
        return collect($options ?? [])->map(fn ($value, $key) => "{$key}: {$value}")->implode('; ');
    }
}
