{{-- Reviews block on the product page. Needs: $product, $reviews (approved, paginated), $distribution, $myReview, $canReview --}}
<section class="mb-5" id="reviews" aria-labelledby="reviews-title">
    <h2 class="h4 mb-3" id="reviews-title">Đánh giá từ khách hàng</h2>

    <div class="row g-4">
        <div class="col-lg-4">
            @if ($product->rating_count > 0)
                <div class="d-flex align-items-baseline gap-2 mb-2">
                    <span class="display-6 fw-semibold">{{ number_format((float) $product->rating_avg, 1, ',', '.') }}</span>
                    <span class="text-body-secondary">/ 5 · {{ $product->rating_count }} đánh giá</span>
                </div>
                <x-shop.stars :value="$product->rating_avg" size="fs-5" class="d-block mb-3" />
                <ul class="list-unstyled small mb-0">
                    @foreach ($distribution as $star => $total)
                        <li class="d-flex align-items-center gap-2 mb-1">
                            <span class="text-nowrap" style="width: 2.5rem">{{ $star }} sao</span>
                            <div class="progress flex-grow-1" role="progressbar" aria-label="{{ $star }} sao" aria-valuenow="{{ $total }}" aria-valuemin="0" aria-valuemax="{{ $product->rating_count }}" style="height: .5rem">
                                <div class="progress-bar bg-warning" style="width: {{ $product->rating_count ? round($total / $product->rating_count * 100) : 0 }}%"></div>
                            </div>
                            <span class="text-body-secondary" style="width: 1.5rem">{{ $total }}</span>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="text-body-secondary">Chưa có đánh giá nào cho sản phẩm này.</p>
            @endif
        </div>

        <div class="col-lg-8">
            {{-- The customer's own review / the form --}}
            @auth
                @if ($myReview)
                    <x-ui.card class="mb-3">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <div>
                                <div class="fw-medium">Đánh giá của bạn <x-ui.badge :color="$myReview->status->color()">{{ $myReview->status->label() }}</x-ui.badge></div>
                                <x-shop.stars :value="$myReview->rating" />
                            </div>
                        </div>
                        @if ($myReview->title)<div class="fw-medium mt-2">{{ $myReview->title }}</div>@endif
                        @if ($myReview->body)<p class="mb-2">{!! nl2br(e($myReview->body)) !!}</p>@endif
                        @if ($myReview->status === \App\Enums\ReviewStatus::Pending)
                            <p class="small text-body-secondary mb-2">Đánh giá đang chờ duyệt và chưa hiển thị công khai.</p>
                        @elseif ($myReview->status === \App\Enums\ReviewStatus::Rejected)
                            <p class="small text-danger mb-2">Đánh giá không được duyệt. Bạn có thể chỉnh sửa và gửi lại.</p>
                        @endif
                        <details>
                            <summary class="small">Chỉnh sửa đánh giá</summary>
                            <form method="POST" action="{{ route('reviews.update', $myReview) }}" class="mt-3" novalidate>
                                @csrf @method('PUT')
                                @include('client.products._review-fields', ['review' => $myReview, 'prefix' => 'edit-'])
                                <x-ui.button>Lưu và gửi duyệt lại</x-ui.button>
                            </form>
                            <button type="button" class="btn btn-link text-danger p-0 mt-2 small" data-confirm
                                    data-action="{{ route('reviews.destroy', $myReview) }}" data-method="DELETE"
                                    data-message="Xoá đánh giá của bạn?" data-confirm-label="Xoá đánh giá">Xoá đánh giá</button>
                        </details>
                    </x-ui.card>
                @elseif ($canReview)
                    <x-ui.card title="Viết đánh giá" class="mb-3">
                        <form method="POST" action="{{ route('reviews.store', $product) }}" novalidate>
                            @csrf
                            @include('client.products._review-fields', ['review' => null, 'prefix' => 'new-'])
                            <x-ui.button>Gửi đánh giá</x-ui.button>
                        </form>
                    </x-ui.card>
                @else
                    <p class="small text-body-secondary">Chỉ khách hàng đã nhận sản phẩm này mới có thể viết đánh giá.</p>
                @endif
            @else
                <p class="small text-body-secondary"><a href="{{ route('login') }}">Đăng nhập</a> để viết đánh giá nếu bạn đã mua sản phẩm này.</p>
            @endauth

            @forelse ($reviews as $review)
                <article class="border-bottom py-3">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <x-shop.stars :value="$review->rating" />
                        <span class="fw-medium">{{ $review->displayName() }}</span>
                        @if ($review->is_verified_purchase)<x-ui.badge color="success"><i class="bi bi-patch-check me-1" aria-hidden="true"></i>Đã mua hàng</x-ui.badge>@endif
                        <span class="text-body-secondary small ms-auto">{{ $review->created_at->format('d/m/Y') }}</span>
                    </div>
                    @if ($review->title)<div class="fw-medium mt-1">{{ $review->title }}</div>@endif
                    @if ($review->body)<p class="mb-0 mt-1">{!! nl2br(e($review->body)) !!}</p>@endif
                </article>
            @empty
                @if ($product->rating_count === 0)<p class="text-body-secondary mt-2 mb-0">Hãy là người đầu tiên đánh giá sản phẩm này.</p>@endif
            @endforelse

            <div class="mt-3">{{ $reviews->links() }}</div>
        </div>
    </div>
</section>
