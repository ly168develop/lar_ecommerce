<?php

declare(strict_types=1);

namespace App\Support;

use ArrayObject;
use Closure;
use Illuminate\Support\Facades\Cache;

/**
 * Cache for read-mostly storefront data (navigation, active categories, sitemap).
 *
 * Every key embeds a version number; any write to catalog data bumps the version
 * (see AppServiceProvider), so stale entries are simply never read again and expire on their own.
 * Product pages, carts and stock checks are never cached.
 *
 * Values are also memoised for the rest of the request (a page asks for the same thing several times, and each
 * read is a round trip with the database cache store). The memo lives in the container, is dropped on every
 * bump() and at the start of every request.
 */
final class CatalogCache
{
    public const MEMO = 'catalog.memo';

    private const VERSION_KEY = 'catalog.version';

    public static function version(): int
    {
        $memo = self::memo();

        return $memo['version'] ??= (int) Cache::get(self::VERSION_KEY, 1);
    }

    public static function bump(): void
    {
        Cache::add(self::VERSION_KEY, 1);
        Cache::increment(self::VERSION_KEY);
        app()->forgetInstance(self::MEMO);
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public static function remember(string $key, int $seconds, Closure $callback): mixed
    {
        $memo = self::memo();

        return $memo['value.'.$key] ??= Cache::remember('catalog.v'.self::version().'.'.$key, $seconds, $callback);
    }

    /** @return ArrayObject<string, mixed> */
    private static function memo(): ArrayObject
    {
        return app()->bound(self::MEMO) ? app(self::MEMO) : tap(new ArrayObject, fn (ArrayObject $m) => app()->instance(self::MEMO, $m));
    }
}
