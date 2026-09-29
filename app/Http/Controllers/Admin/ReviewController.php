<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\ReviewStatus;
use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Services\ReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReviewController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::enum(ReviewStatus::class)],
            'rating' => ['nullable', 'integer', 'between:1,5'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $reviews = Review::query()
            ->with(['product' => fn ($q) => $q->withTrashed()->select('id', 'name', 'slug', 'deleted_at'), 'user:id,name,email'])
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($filters['rating'] ?? null, fn ($q, $r) => $q->where('rating', $r))
            ->when($filters['q'] ?? null, function ($q, string $term) {
                $like = '%'.addcslashes($term, '%_\\').'%';
                $q->where(fn ($w) => $w->where('title', 'like', $like)->orWhere('body', 'like', $like)
                    ->orWhereHas('product', fn ($p) => $p->withTrashed()->where('name', 'like', $like))
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $like)->orWhere('email', 'like', $like)));
            })
            // Pending first: that is the moderation queue.
            ->orderByRaw("status = 'pending' desc")
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.reviews.index', ['reviews' => $reviews, 'filters' => $filters]);
    }

    public function moderate(Request $request, Review $review, ReviewService $reviews): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::enum(ReviewStatus::class)]]);

        $reviews->moderate($review, ReviewStatus::from($data['status']), $request->user());

        return back()->with('status', 'Đã cập nhật trạng thái đánh giá.');
    }

    public function destroy(Review $review, ReviewService $reviews): RedirectResponse
    {
        $reviews->delete($review);

        return back()->with('status', 'Đã xoá đánh giá.');
    }
}
