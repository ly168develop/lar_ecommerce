@extends('layouts.admin')

@section('title', 'Nhật ký hoạt động')
@section('heading', 'Nhật ký hoạt động')

@section('breadcrumb')
    <x-ui.breadcrumb :items="['Tổng quan' => route('admin.dashboard'), 'Nhật ký hoạt động' => null]" />
@endsection

@section('content')
    <x-ui.card flush>
        <x-slot:footer>{{ $logs->links() }}</x-slot:footer>

        <form method="GET" class="row g-2 m-0 p-3 border-bottom" data-no-loading>
            <div class="col-md-4">
                <label for="action" class="visually-hidden">Hành động</label>
                <select id="action" name="action" class="form-select">
                    <option value="">Mọi hành động</option>
                    @foreach ($actions as $action)
                        <option value="{{ $action }}" @selected(($filters['action'] ?? '') === $action)>{{ $action }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-5">
                <label for="entity" class="visually-hidden">Đối tượng</label>
                <select id="entity" name="entity" class="form-select">
                    <option value="">Mọi đối tượng</option>
                    @foreach ($entities as $entity)
                        <option value="{{ $entity }}" @selected(($filters['entity'] ?? '') === $entity)>{{ class_basename($entity) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 d-grid"><button class="btn btn-outline-secondary" type="submit">Lọc</button></div>
        </form>

        @if ($logs->isEmpty())
            <x-ui.empty-state icon="clock-history" title="Chưa có hoạt động nào được ghi" />
        @else
            <x-ui.table caption="Nhật ký hoạt động">
                <x-slot:head>
                    <th scope="col">Thời gian</th><th scope="col">Người thực hiện</th><th scope="col">Hành động</th>
                    <th scope="col">Đối tượng</th><th scope="col" class="d-none d-md-table-cell">IP</th><th scope="col">Chi tiết</th>
                </x-slot:head>
                @foreach ($logs as $log)
                    <tr>
                        <td class="text-nowrap small">{{ $log->created_at->format('d/m/Y H:i:s') }}</td>
                        <td>{{ $log->user?->name ?? 'Hệ thống' }}</td>
                        <td><x-ui.badge>{{ $log->action }}</x-ui.badge></td>
                        <td>{{ class_basename($log->entity_type) }} #{{ $log->entity_id }}</td>
                        <td class="d-none d-md-table-cell small text-body-secondary">{{ $log->ip_address }}</td>
                        <td>
                            @if ($log->old_values || $log->new_values)
                                <details>
                                    <summary class="small">Xem</summary>
                                    <pre class="small mb-0 mt-2">{{ json_encode(['old' => $log->old_values, 'new' => $log->new_values], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                </details>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    </x-ui.card>
@endsection
