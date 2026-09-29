@props(['product', 'active' => false])

@guest
    <a href="{{ route('login') }}" class="btn btn-light btn-sm rounded-circle wishlist-btn" aria-label="Đăng nhập để lưu {{ $product->name }} vào yêu thích" title="Đăng nhập để lưu yêu thích">
        <i class="bi bi-heart" aria-hidden="true"></i>
    </a>
@else
    <form method="POST" action="{{ route($active ? 'wishlist.destroy' : 'wishlist.store', $product) }}" data-no-loading>
        @csrf
        @if ($active) @method('DELETE') @endif
        <button type="submit" class="btn btn-light btn-sm rounded-circle wishlist-btn {{ $active ? 'text-danger' : '' }}"
                aria-pressed="{{ $active ? 'true' : 'false' }}"
                aria-label="{{ $active ? 'Bỏ' : 'Thêm' }} {{ $product->name }} {{ $active ? 'khỏi' : 'vào' }} yêu thích">
            <i class="bi bi-heart{{ $active ? '-fill' : '' }}" aria-hidden="true"></i>
        </button>
    </form>
@endguest
