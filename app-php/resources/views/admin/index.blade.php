@extends('layouts.owner')

@section('title', 'Tổng quan quản trị')

@push('scripts')
    <link rel="stylesheet" href="{{ asset('admin-dashboard.css') }}?v={{ filemtime(public_path('admin-dashboard.css')) }}">
    <script defer src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
    <script defer src="{{ asset('admin-charts.js') }}?v={{ filemtime(public_path('admin-charts.js')) }}"></script>
@endpush

@section('content')
    @php
        $activePct = $counts['all'] > 0 ? round(($counts['active'] / $counts['all']) * 100) : 0;
        $hiddenPct = 100 - $activePct;
    @endphp

    <x-admin-shell :product-count="$counts['all']" :invoice-count="$invoiceCount" :pending-cancellations="$pendingCancellations">
        <header class="adm-dash-head">
            <h1>Tổng quan</h1>
            <div class="adm-head-actions">
                <a class="button button-outline" href="{{ route('admin.invoices.import') }}">Nhập Excel</a>
                <a class="button" data-editor href="{{ route('admin.products.create') }}">
                    <svg aria-hidden="true" width="16" height="16" viewBox="0 0 18 18" stroke="currentColor" stroke-width="2.2">
                        <path d="M9 2v14M2 9h14"/>
                    </svg>
                    Thêm sản phẩm
                </a>
            </div>
        </header>

        {{-- 4 Balanced KPI Cards (1 Focal Brand Hero + 3 Clean Metric Cards) --}}
        <section class="adm-kpi-grid" aria-label="Chỉ số tổng quan">
            <a class="adm-kpi-card adm-kpi-hero" href="{{ route('admin.invoices.index') }}">
                <div class="adm-kpi-top">
                    <span class="adm-kpi-label">Doanh thu</span>
                    <span class="adm-kpi-icon" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M14.5 9.5a2.5 2.5 0 0 0-5 0c0 2.5 5 1.5 5 4a2.5 2.5 0 0 1-5 0M12 6v1m0 10v1"/></svg>
                    </span>
                </div>
                <strong class="adm-kpi-value">{{ $totalRevenueFormatted }}</strong>
                <div class="adm-kpi-foot">
                    <span class="adm-kpi-chip">{{ number_format($orderCount + $invoiceCount, 0, ',', '.') }} giao dịch</span>
                </div>
            </a>

            <a class="adm-kpi-card" href="{{ route('admin.products.index') }}">
                <div class="adm-kpi-top">
                    <span class="adm-kpi-label">Tổng sản phẩm</span>
                    <span class="adm-kpi-icon" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5M12 22V12"/></svg>
                    </span>
                </div>
                <strong class="adm-kpi-value">{{ number_format($counts['all'], 0, ',', '.') }}</strong>
                <div class="adm-kpi-foot">
                    <span class="adm-kpi-chip is-success">{{ number_format($counts['active'], 0, ',', '.') }} bán</span>
                    <span class="adm-kpi-chip">{{ $activeCategoryCount }} danh mục</span>
                </div>
            </a>

            <a class="adm-kpi-card" href="{{ route('admin.cancellations') }}">
                <div class="adm-kpi-top">
                    <span class="adm-kpi-label">Hóa đơn &amp; Đơn</span>
                    <span class="adm-kpi-icon is-amber" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"/><path d="M8 7h8M8 11h8M8 15h5"/></svg>
                    </span>
                </div>
                <strong class="adm-kpi-value">{{ number_format($invoiceCount + $orderCount, 0, ',', '.') }}</strong>
                <div class="adm-kpi-foot">
                    @if ($pendingCancellations > 0)
                        <span class="adm-kpi-chip is-warn">{{ $pendingCancellations }} chờ hủy</span>
                    @else
                        <span class="adm-kpi-chip is-success">Không tồn đọng</span>
                    @endif
                </div>
            </a>

            <div class="adm-kpi-card">
                <div class="adm-kpi-top">
                    <span class="adm-kpi-label">Lượt tiếp cận</span>
                    <span class="adm-kpi-icon is-amber" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                    </span>
                </div>
                <strong class="adm-kpi-value">{{ number_format($estimatedReach, 0, ',', '.') }}</strong>
                <div class="adm-kpi-foot">
                    <span class="adm-kpi-chip">{{ number_format($userCount, 0, ',', '.') }} tài khoản</span>
                </div>
            </div>
        </section>

        {{-- Primary Charts Row --}}
        <section class="adm-charts-primary" aria-label="Biểu đồ doanh thu và danh mục">
            <article class="adm-card">
                <div class="adm-card-head">
                    <h2>Doanh thu &amp; Lượt tiếp cận</h2>
                    <a class="adm-card-link" href="{{ route('admin.invoices.index') }}">Chi tiết →</a>
                </div>
                <div class="adm-chart-box">
                    @if (count($chartData['revenueLabels']) > 0)
                        <canvas id="chart-revenue-reach" aria-label="Biểu đồ doanh thu và lượt tiếp cận"></canvas>
                    @else
                        <div class="adm-chart-empty">Chưa có dữ liệu hóa đơn.</div>
                    @endif
                </div>
            </article>

            <article class="adm-card">
                <div class="adm-card-head">
                    <h2>Danh mục sản phẩm</h2>
                    <span class="adm-card-badge">{{ $activeCategoryCount }} nhóm</span>
                </div>
                <div class="adm-chart-box">
                    @if (count($chartData['categoryLabels']) > 0)
                        <canvas id="chart-categories" aria-label="Biểu đồ danh mục sản phẩm"></canvas>
                    @else
                        <div class="adm-chart-empty">Chưa có dữ liệu sản phẩm.</div>
                    @endif
                </div>
            </article>
        </section>

        {{-- Secondary Charts Row --}}
        <section class="adm-charts-secondary" aria-label="Biểu đồ sản phẩm">
            <article class="adm-card">
                <div class="adm-card-head">
                    <h2>Top sản phẩm bán chạy</h2>
                    <a class="adm-card-link" href="{{ route('admin.recommendations.index') }}">Gợi ý AI →</a>
                </div>
                <div class="adm-chart-box adm-chart-box-sm">
                    @if (count($chartData['topProductLabels']) > 0)
                        <canvas id="chart-top-products" aria-label="Biểu đồ sản phẩm bán chạy"></canvas>
                    @else
                        <div class="adm-chart-empty">Chưa có dữ liệu bán hàng.</div>
                    @endif
                </div>
            </article>

            <article class="adm-card">
                <div class="adm-card-head">
                    <h2>Phân bổ giá &amp; Trạng thái</h2>
                    <span class="adm-card-badge">{{ $activePct }}% đang bán</span>
                </div>

                <div class="adm-status-track" title="Đang bán {{ $activePct }}% · Đã ẩn {{ $hiddenPct }}%" aria-label="Tỷ lệ đang bán {{ $activePct }} phần trăm">
                    <span class="adm-status-fill-active" style="width: {{ $activePct }}%"></span>
                    <span class="adm-status-fill-hidden" style="width: {{ $hiddenPct }}%"></span>
                </div>

                <div class="adm-chart-box adm-chart-box-sm">
                    @if ($counts['all'] > 0)
                        <canvas id="chart-product-prices" aria-label="Biểu đồ phân bổ khoảng giá sản phẩm"></canvas>
                    @else
                        <div class="adm-chart-empty">Chưa có dữ liệu sản phẩm.</div>
                    @endif
                </div>
            </article>
        </section>

        {{-- Operational Row: Recent Products + Quick Order Lookup --}}
        <section class="adm-ops-grid" aria-label="Sản phẩm gần đây và tra cứu đơn">
            <article class="adm-card">
                <div class="adm-card-head">
                    <h2 id="recent">Sản phẩm mới cập nhật</h2>
                    <a class="adm-card-link" href="{{ route('admin.products.index') }}">Quản lý sản phẩm →</a>
                </div>

                @if ($recentProducts->isEmpty())
                    <div class="empty-state">
                        <p>Chưa có sản phẩm nào</p>
                        <a class="button" data-editor href="{{ route('admin.products.create') }}">Thêm sản phẩm</a>
                    </div>
                @else
                    <div class="adm-table-scroll">
                        <table class="adm-recent-table">
                            <thead>
                                <tr>
                                    <th scope="col">Sản phẩm</th>
                                    <th scope="col">Mã</th>
                                    <th scope="col" class="adm-col-price">Đơn giá</th>
                                    <th scope="col">Trạng thái</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($recentProducts as $product)
                                    <tr>
                                        <th scope="row">{{ $product->name }}</th>
                                        <td><span class="adm-sku">{{ $product->stock_code }}</span></td>
                                        <td class="adm-col-price">{{ $product->formattedUnitPrice() }}</td>
                                        <td>
                                            <span @class(['adm-pill', 'is-active' => $product->is_active])>{{ $product->statusLabel() }}</span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </article>

            <article class="adm-card adm-lookup-panel">
                <div class="adm-card-head">
                    <h2>Tra cứu đơn nhanh</h2>
                </div>
                <x-order-lookup :action="route('orders.lookup')" />
            </article>
        </section>

        <script id="admin-dashboard-data" type="application/json">
            @json($chartData + ['currency' => $revenueCurrency])
        </script>
    </x-admin-shell>
@endsection
