@extends('layouts.admin')

@section('title', 'Đánh giá')
@section('heading', 'Đánh giá sản phẩm')

@section('breadcrumb')
    <x-ui.breadcrumb :items="['Tổng quan' => route('admin.dashboard'), 'Đánh giá' => null]" />
@endsection

@section('content')
    <x-ui.card flush>
        <x-slot:footer>{{ $reviews->links() }}</x-slot:footer>

        <form method="GET" class="row g-2 m-0 p-3 border-bottom" role="search" data-no-loading>
            <div class="col-md-5">
                <label for="q" class="visually-hidden">Tìm kiếm</label>
                <input id="q" name="q" type="search" class="form-control" placeholder="Nội dung, sản phẩm, người viết…" value="{{ $filters['q'] ?? '' }}">
            </div>
            <div class="col-6 col-md-3">
                <label for="status" class="visually-hidden">Trạng thái</label>
                <select id="status" name="status" class="form-select">
                    <option value="">Mọi trạng thái</option>
                    @foreach (\App\Enums\ReviewStatus::cases() as $status)
                        <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label for="rating" class="visually-hidden">Số sao</label>
                <select id="rating" name="rating" class="form-select">
                    <option value="">Mọi số sao</option>
                    @foreach (range(5, 1) as $star)
                        <option value="{{ $star }}" @selected((int) ($filters['rating'] ?? 0) === $star)>{{ $star }} sao</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-grid"><button class="btn btn-outline-secondary" type="submit">Lọc</button></div>
        </form>

        @if ($reviews->isEmpty())
            <x-ui.empty-state icon="star" title="Không có đánh giá nào" text="Đánh giá mới của khách sẽ xuất hiện tại đây để duyệt." />
        @else
            <ul class="list-group list-group-flush">
                @foreach ($reviews as $review)
                    <li class="list-group-item p-3">
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                            <x-shop.stars :value="$review->rating" />
                            <x-ui.badge :color="$review->status->color()">{{ $review->status->label() }}</x-ui.badge>
                            @if ($review->is_verified_purchase)<x-ui.badge color="success">Đã mua hàng</x-ui.badge>@endif
                            <span class="text-body-secondary small ms-auto">{{ $review->created_at->format('d/m/Y H:i') }}</span>
                        </div>
                        <div class="small mb-1">
                            <strong>{{ $review->product?->name ?? 'Sản phẩm đã xoá' }}</strong>
                            · {{ $review->user?->name }} <span class="text-body-secondary">({{ $review->user?->email }})</span>
                        </div>
                        @if ($review->title)<div class="fw-medium">{{ $review->title }}</div>@endif
                        @if ($review->body)<p class="mb-2" style="white-space: pre-line">{{ $review->body }}</p>@endif
                        <div class="d-flex flex-wrap gap-2">
                            @foreach ([[\App\Enums\ReviewStatus::Approved, 'Duyệt', 'success'], [\App\Enums\ReviewStatus::Rejected, 'Từ chối', 'warning']] as [$target, $label, $variant])
                                @if ($review->status !== $target)
                                    <form method="POST" action="{{ route('admin.reviews.moderate', $review) }}" data-no-loading>
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="status" value="{{ $target->value }}">
                                        <button type="submit" class="btn btn-sm btn-outline-{{ $variant }}">{{ $label }}</button>
                                    </form>
                                @endif
                            @endforeach
                            <button type="button" class="btn btn-sm btn-outline-danger ms-auto" data-confirm
                                    data-action="{{ route('admin.reviews.destroy', $review) }}" data-method="DELETE"
                                    data-message="Xoá đánh giá này?" data-confirm-label="Xoá">Xoá</button>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-ui.card>
@endsection
