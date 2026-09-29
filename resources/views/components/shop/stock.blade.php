@props(['available', 'low' => 5])

@if ($available <= 0)
    <span class="text-danger fw-medium"><i class="bi bi-x-circle me-1" aria-hidden="true"></i>Hết hàng</span>
@elseif ($available <= $low)
    <span class="text-warning-emphasis fw-medium"><i class="bi bi-exclamation-circle me-1" aria-hidden="true"></i>Chỉ còn {{ $available }} sản phẩm</span>
@else
    <span class="text-success fw-medium"><i class="bi bi-check-circle me-1" aria-hidden="true"></i>Còn hàng</span>
@endif
