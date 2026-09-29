<?php

declare(strict_types=1);

namespace App\Http\Controllers\Client;

use App\Enums\ProductStatus;
use App\Enums\ReviewStatus;
use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Review;
use App\Repositories\CatalogRepository;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(CatalogRepository $catalog): View
    {
        // Not cached: Eloquent collections cannot round-trip through the cache (serializable_classes is off).
        return view('client.home', [
            'banners' => Banner::live()->limit(6)->get(),
            'featured' => $catalog->featured(4),
            'onSale' => $catalog->onSale(4),
            'bestSellers' => $catalog->bestSellers(5),
            'latest' => $catalog->latest(8),
            'categories' => Category::active()->whereNull('parent_id')->orderBy('sort_order')->orderBy('name')
                ->with(['children' => fn ($q) => $q->active()->orderBy('sort_order')->orderBy('name')->select('id', 'parent_id', 'name')])
                ->limit(6)->get(),
            'popularCategories' => Category::active()
                ->withCount(['products' => fn ($q) => $q->where('status', ProductStatus::Active->value)])
                ->having('products_count', '>', 0)->orderByDesc('products_count')->limit(8)->get(),
            'reviews' => Review::query()->where('status', ReviewStatus::Approved->value)
                ->with(['user:id,name', 'product:id,name,slug'])->latest('id')->limit(3)->get(),
        ]);
    }
}
