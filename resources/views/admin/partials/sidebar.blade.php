<a href="{{ route('admin.dashboard') }}" class="brand text-white d-block mb-4 px-2">{{ \App\Helpers\Settings::get('store.name') }}</a>
<nav aria-label="Menu quản trị">
    <ul class="nav flex-column gap-1">
        @foreach (config('admin.menu') as $item)
            @can($item['permission'])
                @if (! empty($item['group']))
                    <li class="admin-sidebar-group" aria-hidden="true">{{ $item['group'] }}</li>
                @endif
                @php($active = request()->routeIs($item['active']))
                <li class="nav-item">
                    <a href="{{ route($item['route']) }}" class="nav-link {{ $active ? 'active' : '' }}"
                       @if ($active) aria-current="page" @endif>
                        <i class="bi bi-{{ $item['icon'] }}" aria-hidden="true"></i>{{ $item['label'] }}
                    </a>
                </li>
            @endcan
        @endforeach
    </ul>
</nav>
