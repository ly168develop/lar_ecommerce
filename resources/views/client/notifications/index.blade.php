@extends('layouts.account')

@section('title', 'Thông báo')
@section('robots', 'noindex,nofollow')

@section('account-content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h3 mb-0">Thông báo</h1>
        @if ($notifications->contains(fn ($n) => $n->read_at === null))
            <form method="POST" action="{{ route('notifications.read-all') }}" data-no-loading>
                @csrf
                <button type="submit" class="btn btn-sm btn-outline-secondary">Đánh dấu tất cả đã đọc</button>
            </form>
        @endif
    </div>

    @if ($notifications->isEmpty())
        <x-ui.empty-state icon="bell" title="Chưa có thông báo nào" text="Cập nhật về đơn hàng sẽ xuất hiện tại đây." />
    @else
        <ul class="list-group mb-3">
            @foreach ($notifications as $notification)
                <li class="list-group-item d-flex justify-content-between align-items-start gap-3 {{ $notification->read_at ? '' : 'bg-primary-subtle' }}">
                    <div>
                        <div class="{{ $notification->read_at ? '' : 'fw-semibold' }}">{{ $notification->data['message'] ?? 'Thông báo' }}</div>
                        @if (! empty($notification->data['note']))<div class="small">{{ $notification->data['note'] }}</div>@endif
                        <div class="small text-body-secondary">{{ $notification->created_at->diffForHumans() }}</div>
                    </div>
                    @if (! empty($notification->data['order_code']))
                        <form method="POST" action="{{ route('notifications.read', $notification->id) }}" data-no-loading>
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-secondary text-nowrap">Xem đơn</button>
                        </form>
                    @endif
                </li>
            @endforeach
        </ul>
        {{ $notifications->links() }}
    @endif
@endsection
