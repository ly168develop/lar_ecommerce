<?php

declare(strict_types=1);

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Repositories\CatalogRepository;
use App\Support\CatalogCache;
use Illuminate\Http\Response;

class SeoController extends Controller
{
    /** Search engines index storefront content only when the app is the production site. */
    public function robots(): Response
    {
        $lines = ['User-agent: *'];

        if (app()->isProduction()) {
            foreach (['/admin', '/cart', '/checkout', '/account', '/orders', '/wishlist', '/notifications', '/login', '/register', '/forgot-password', '/reset-password', '/verify-email', '/payments', '/webhooks'] as $path) {
                $lines[] = "Disallow: {$path}";
            }
            $lines[] = '';
            $lines[] = 'Sitemap: '.route('sitemap');
        } else {
            $lines[] = 'Disallow: /'; // staging / local: never indexed
        }

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function sitemap(CatalogRepository $catalog): Response
    {
        $xml = CatalogCache::remember('sitemap', 3600, function () use ($catalog): string {
            $urls = [['loc' => route('home'), 'lastmod' => null], ['loc' => route('categories.index'), 'lastmod' => null], ['loc' => route('products.index'), 'lastmod' => null]];

            foreach (Category::active()->orderBy('id')->get(['slug', 'updated_at']) as $category) {
                $urls[] = ['loc' => route('categories.show', $category), 'lastmod' => $category->updated_at];
            }

            // The protocol allows 50,000 URLs per file; beyond that a sitemap index is needed (see docs/SEO.md).
            foreach ($catalog->visible()->orderBy('products.id')->limit(50000 - count($urls))->get(['products.slug', 'products.updated_at']) as $product) {
                $urls[] = ['loc' => route('products.show', $product), 'lastmod' => $product->updated_at];
            }

            return view('seo.sitemap', ['urls' => $urls])->render();
        });

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
