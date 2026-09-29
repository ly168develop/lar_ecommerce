<?php

declare(strict_types=1);

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\Category;
use App\Repositories\CatalogRepository;
use App\Support\CatalogCache;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(CatalogRepository $catalog): View
    {
        // Same for every visitor and only changes when the catalog does, so cache it (versioned, see CatalogCache).
        return view('client.home', CatalogCache::remember('home', 120, fn () => [
            'banners' => Banner::live()->limit(6)->get(),
            'featured' => $catalog->featured(),
            'latest' => $catalog->latest(8),
            'onSale' => $catalog->onSale(4),
            'categories' => Category::active()->whereNull('parent_id')->orderBy('sort_order')->orderBy('name')->limit(6)->get(),
        ]));
    }
}
