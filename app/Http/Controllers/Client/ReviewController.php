<?php

declare(strict_types=1);

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Http\Requests\Client\ReviewRequest;
use App\Models\Product;
use App\Models\Review;
use App\Repositories\CatalogRepository;
use App\Services\ReviewService;
use Illuminate\Http\RedirectResponse;

class ReviewController extends Controller
{
    public function store(ReviewRequest $request, Product $product, CatalogRepository $catalog, ReviewService $reviews): RedirectResponse
    {
        abort_unless($catalog->visible()->whereKey($product->getKey())->exists(), 404);

        $reviews->create($request->user(), $product, $request->validated());

        return redirect()->to(route('products.show', $product).'#reviews')
            ->with('status', 'Cảm ơn bạn! Đánh giá sẽ hiển thị sau khi được duyệt.');
    }

    public function update(ReviewRequest $request, Review $review, ReviewService $reviews): RedirectResponse
    {
        $this->authorize('update', $review);
        $reviews->update($review, $request->validated());

        return redirect()->to(route('products.show', $review->product).'#reviews')
            ->with('status', 'Đã cập nhật đánh giá. Đánh giá sẽ được duyệt lại.');
    }

    public function destroy(Review $review, ReviewService $reviews): RedirectResponse
    {
        $this->authorize('delete', $review);
        $product = $review->product;
        $reviews->delete($review);

        return redirect()->to(route('products.show', $product).'#reviews')->with('status', 'Đã xoá đánh giá của bạn.');
    }
}
