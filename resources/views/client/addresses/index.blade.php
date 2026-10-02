@extends('layouts.account')

@section('title', 'Sổ địa chỉ')
@section('robots', 'noindex,nofollow')

@section('account-content')
    <nav aria-label="Đường dẫn">
        <ol class="breadcrumb mb-3">
            <li class="breadcrumb-item"><a href="{{ route('account') }}">Tài khoản</a></li>
            <li class="breadcrumb-item active" aria-current="page">Sổ địa chỉ</li>
        </ol>
    </nav>
    <h1 class="h3 mb-3">Sổ địa chỉ</h1>

    <div class="row g-4">
        <div class="col-lg-7">
            @if ($addresses->isEmpty())
                <x-ui.empty-state icon="geo-alt" title="Chưa có địa chỉ nào" text="Thêm địa chỉ để đặt hàng nhanh hơn." />
            @else
                <ul class="list-unstyled vstack gap-3">
                    @foreach ($addresses as $address)
                        <li class="card card-body">
                            <div class="fw-medium">{{ $address->recipient_name }} · {{ $address->phone }}
                                @if ($address->is_default)<x-ui.badge color="primary">Mặc định</x-ui.badge>@endif
                                @if ($address->label)<x-ui.badge>{{ $address->label }}</x-ui.badge>@endif
                            </div>
                            <div class="text-body-secondary">{{ collect([$address->line1, $address->line2, $address->ward, $address->district, $address->city, $address->province])->filter()->implode(', ') }}</div>
                            <div class="d-flex flex-wrap gap-2 mt-2">
                                <a href="{{ route('addresses.edit', $address) }}" class="btn btn-sm btn-outline-secondary">Sửa</a>
                                @unless ($address->is_default)
                                    <form method="POST" action="{{ route('addresses.default', $address) }}" data-no-loading>@csrf @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-outline-secondary">Đặt mặc định</button>
                                    </form>
                                @endunless
                                <button type="button" class="btn btn-sm btn-outline-danger ms-auto" data-confirm
                                        data-action="{{ route('addresses.destroy', $address) }}" data-method="DELETE"
                                        data-message="Xoá địa chỉ này?" data-confirm-label="Xoá">Xoá</button>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
        <div class="col-lg-5">
            @if ($addresses->count() < $max)
                <x-ui.card title="Thêm địa chỉ mới">
                    <form method="POST" action="{{ route('addresses.store') }}" novalidate>
                        @csrf
                        @include('client.addresses._form')
                        <x-ui.button>Lưu địa chỉ</x-ui.button>
                    </form>
                </x-ui.card>
            @else
                <x-ui.alert type="info">Bạn đã lưu tối đa {{ $max }} địa chỉ. Hãy xoá bớt để thêm địa chỉ mới.</x-ui.alert>
            @endif
        </div>
    </div>
@endsection
