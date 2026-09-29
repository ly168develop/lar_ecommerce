<?php

declare(strict_types=1);

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\Cache;

/**
 * Cache for read-mostly storefront data (navigation, home page blocks, sitemap).
 *
 * Every key embeds a version number; any write to catalog data bumps the version
 * (see AppServiceProvider), so stale entries are simply never read again and expire on their own.
 * Product pages, carts and stock checks are never cached.
 */
final class CatalogCache
{
    private const VERSION_KEY = 'catalog.version';

    public static function version(): int
    {
        return (int) Cache::get(self::VERSION_KEY, 1);
    }

    public static function bump(): void
    {
        Cache::add(self::VERSION_KEY, 1);
        Cache::increment(self::VERSION_KEY);
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public static function remember(string $key, int $seconds, Closure $callback): mixed
    {
        return Cache::remember('catalog.v'.self::version().'.'.$key, $seconds, $callback);
    }
}
