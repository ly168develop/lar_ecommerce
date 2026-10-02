@extends('layouts.client')

@section('title', 'Giỏ hàng')
@section('robots', 'noindex,nofollow')

@section('content')
    <h1 class="h3 mb-3">Giỏ hàng</h1>

    @if ($summary === null || $summary->isEmpty())
        <x-ui.empty-state icon="bag" title="Giỏ hàng của bạn đang trống" text="Hãy chọn vài sản phẩm bạn thích.">
            <x-ui.button :href="route('products.index')">Tiếp tục mua sắm</x-ui.button>
        </x-ui.empty-state>
    @else
        @if ($summary->hasBlockingIssues())
            <x-ui.alert type="warning">Một số sản phẩm cần được điều chỉnh (hết hàng hoặc không còn bán) trước khi thanh toán.</x-ui.alert>
        @endif
        @if ($summary->hasPriceChanges())
            <x-ui.alert type="info">Giá của một số sản phẩm đã thay đổi kể từ khi bạn thêm vào giỏ. Giá dưới đây là giá hiện tại.</x-ui.alert>
        @endif

        <div class="row g-4">
            <div class="col-lg-8">
                <ul class="list-group">
                    @foreach ($summary->lines as $line)
                        <li class="list-group-item p-3">
                            <div class="d-flex gap-3">
                                @if ($line->product)
                                    <a href="{{ route('products.show', $line->product) }}" class="cart-thumb" tabindex="-1" aria-hidden="true">
                                        <x-shop.image :path="$line->product->primaryImage?->path" :alt="$line->name()" />
                                    </a>
                                @endif
                                <div class="flex-grow-1">
                                    <div class="d-flex justify-content-between gap-2">
                                        <div>
                                            @if ($line->product && $line->purchasable)
                                                <a href="{{ route('products.show', $line->product) }}" class="fw-medium text-reset">{{ $line->name() }}</a>
                                            @else
                                                <span class="fw-medium">{{ $line->name() }}</span>
                                            @endif
                                            @if ($line->label())<div class="small text-body-secondary">{{ $line->label() }}</div>@endif
                                        </div>
                                        <div class="text-end text-nowrap fw-medium">{{ \App\Helpers\Money::format($line->lineTotal()) }}</div>
                                    </div>

                                    @if ($line->purchasable)
                                        <div class="small text-body-secondary">
                                            <x-shop.price :current="$line->unitPrice" :original="$line->listPrice > $line->unitPrice ? $line->listPrice : null" /> / sản phẩm
                                        </div>
                                    @endif
                                    @if ($line->issue())
                                        <div class="small text-danger mt-1" role="alert"><i class="bi bi-exclamation-circle me-1" aria-hidden="true"></i>{{ $line->issue() }}</div>
                                    @endif

                                    <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                                        @if ($line->purchasable)
                                            <form method="POST" action="{{ route('cart.update', $line->item) }}" class="d-flex align-items-center gap-2" data-no-loading>
                                                @csrf @method('PATCH')
                                                <label for="qty-{{ $line->item->id }}" class="visually-hidden">Số lượng {{ $line->name() }}</label>
                                                <input id="qty-{{ $line->item->id }}" name="quantity" type="number" min="1" max="{{ min($maxPerLine, max(1, $line->available)) }}"
                                                       value="{{ $line->quantity }}" inputmode="numeric" class="form-control form-control-sm qty-input">
                                                <button type="submit" class="btn btn-sm btn-outline-secondary">Cập nhật</button>
                                            </form>
                                        @endif
                                        <form method="POST" action="{{ route('cart.destroy', $line->item) }}" data-no-loading>
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-link text-danger">Xoá</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
                <button type="button" class="btn btn-link text-body-secondary p-0 small mt-2" data-confirm data-action="{{ route('cart.clear') }}" data-method="DELETE"
                        data-message="Xoá tất cả sản phẩm khỏi giỏ hàng?" data-confirm-label="Xoá toàn bộ">Xoá toàn bộ giỏ hàng</button>
            </div>

            <div class="col-lg-4">
                <x-ui.card title="Tóm tắt đơn hàng" class="sticky-panel">
                    @if ($summary->coupon)
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span><i class="bi bi-ticket-perforated me-1" aria-hidden="true"></i><code>{{ $summary->coupon->code }}</code></span>
                            <form method="POST" action="{{ route('cart.coupon.remove') }}" data-no-loading>
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-link text-danger p-0">Bỏ mã</button>
                            </form>
                        </div>
                    @else
                        <form method="POST" action="{{ route('cart.coupon.apply') }}" class="mb-3" novalidate>
                            @csrf
                            <label for="coupon" class="form-label">Mã giảm giá</label>
                            <div class="input-group">
                                <input id="coupon" name="coupon" type="text" class="form-control @error('coupon') is-invalid @enderror" value="{{ old('coupon') }}" maxlength="50"
                                       autocomplete="off" @error('coupon') aria-invalid="true" aria-describedby="coupon-error" @enderror>
                                <button class="btn btn-outline-secondary" type="submit">Áp dụng</button>
                                @error('coupon')<div id="coupon-error" class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </form>
                    @endif
                    @if ($summary->couponError)
                        <div class="small text-danger mb-3" role="alert">Mã giảm giá đã bị bỏ qua: {{ $summary->couponError }}</div>
                    @endif

                    <dl class="mb-0">
                        <div class="d-flex justify-content-between"><dt class="fw-normal">Tạm tính</dt><dd>{{ \App\Helpers\Money::format($summary->subtotal) }}</dd></div>
                        @if ($summary->discount > 0)
                            <div class="d-flex justify-content-between text-success"><dt class="fw-normal">Giảm giá</dt><dd>−{{ \App\Helpers\Money::format($summary->discount) }}</dd></div>
                        @endif
                        <div class="d-flex justify-content-between"><dt class="fw-normal">Phí vận chuyển</dt><dd>{{ $summary->shipping > 0 ? \App\Helpers\Money::format($summary->shipping) : 'Miễn phí' }}</dd></div>
                        <hr>
                        <div class="d-flex justify-content-between fs-5 fw-semibold"><dt>Tổng cộng</dt><dd class="mb-0">{{ \App\Helpers\Money::format($summary->total) }}</dd></div>
                        <div class="small text-body-secondary text-end">Đã gồm VAT {{ \App\Helpers\Money::format($summary->tax) }}</div>
                    </dl>

                    @php($threshold = (int) \App\Helpers\Settings::get('shipping.free_threshold'))
                    @if ($summary->freeShippingRemaining() > 0 && $threshold > 0)
                        @php($percent = max(0, min(100, (int) round(($threshold - $summary->freeShippingRemaining()) / $threshold * 100))))
                        <p class="small text-body-secondary mt-3 mb-1">Mua thêm <strong>{{ \App\Helpers\Money::format($summary->freeShippingRemaining()) }}</strong> để được miễn phí vận chuyển.</p>
                        <progress class="ship-progress w-100" max="100" value="{{ $percent }}" aria-label="Tiến độ đến mức miễn phí vận chuyển">{{ $percent }}%</progress>
                    @elseif ($summary->shipping === 0 && $threshold > 0)
                        <p class="small text-success mt-3 mb-0"><i class="bi bi-check-circle me-1" aria-hidden="true"></i>Đơn hàng được miễn phí vận chuyển.</p>
                    @endif

                    <div class="d-grid mt-3">
                        @if ($summary->hasBlockingIssues())
                            <button class="btn btn-primary btn-lg" type="button" disabled>Thanh toán</button>
                        @else
                            <x-ui.button :href="route('checkout.create')" class="btn-lg">Thanh toán</x-ui.button>
                        @endif
                    </div>
                </x-ui.card>
            </div>
        </div>
    @endif
@endsection
