<?php

declare(strict_types=1);

namespace App\Helpers;

use Illuminate\Support\Facades\Storage;

final class Media
{
    public static function url(?string $path, bool $thumb = false): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }

        return Storage::disk(config('shop.image_disk'))->url($thumb ? self::thumbPath($path) : $path);
    }

    public static function thumbPath(string $path): string
    {
        $dir = dirname($path);

        return ($dir === '.' ? '' : $dir.'/').'thumb_'.basename($path);
    }
}
