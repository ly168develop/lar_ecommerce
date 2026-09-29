@extends('layouts.admin')

@section('title', 'Báo cáo '.$titles[$report])
@section('heading', 'Báo cáo')

@section('breadcrumb')
    <x-ui.breadcrumb :items="['Tổng quan' => route('admin.dashboard'), 'Báo cáo' => route('admin.reports.show'), $titles[$report] => null]" />
@endsection

@section('content')
    @php($query = ['from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d')])
    @php($money = fn (int $v) => \App\Helpers\Money::format($v))

    <x-ui.tabs :items="collect($titles)->map(fn ($label, $key) => ['label' => $label, 'href' => route('admin.reports.show', ['report' => $key] + ($key === 'inventory' ? [] : $query)), 'active' => $key === $report])->values()->all()" />

    <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
        @if ($report !== 'inventory')
            <form method="GET" action="{{ route('admin.reports.show', $report) }}" class="d-flex flex-wrap align-items-end gap-2" data-no-loading>
                <div>
                    <label for="from" class="form-label small mb-1">Từ ngày</label>
                    <input id="from" name="from" type="date" class="form-control" value="{{ $query['from'] }}" max="{{ now()->format('Y-m-d') }}">
                </div>
                <div>
                    <label for="to" class="form-label small mb-1">Đến ngày</label>
                    <input id="to" name="to" type="date" class="form-control" value="{{ $query['to'] }}" max="{{ now()->format('Y-m-d') }}">
                </div>
                <button class="btn btn-outline-secondary" type="submit">Xem</button>
                <div class="btn-group" role="group" aria-label="Khoảng nhanh">
                    @foreach ([7 => '7 ngày', 30 => '30 ngày', 90 => '90 ngày'] as $days => $label)
                        <a class="btn btn-outline-secondary" href="{{ route('admin.reports.show', ['report' => $report, 'from' => now()->subDays($days - 1)->format('Y-m-d'), 'to' => now()->format('Y-m-d')]) }}">{{ $label }}</a>
                    @endforeach
                </div>
            </form>
        @else
            <p class="text-body-secondary mb-0">Tình hình tồn kho hiện tại (không phụ thuộc khoảng ngày).</p>
        @endif
        <a class="btn btn-outline-primary" href="{{ route('admin.reports.export', ['report' => $report] + ($report === 'inventory' ? [] : $query)) }}">
            <i class="bi bi-download me-1" aria-hidden="true"></i>Xuất CSV
        </a>
    </div>
    @if ($report !== 'inventory')
        <p class="small text-body-secondary">Kỳ báo cáo: {{ $from->format('d/m/Y') }} – {{ $to->format('d/m/Y') }}. Doanh thu chỉ tính đơn đã thanh toán, chưa huỷ/hoàn, theo ngày đặt hàng.</p>
    @endif

    @include('admin.reports._'.$report)
@endsection
