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
            <div>
                <h1>Tổng quan cửa hàng</h1>
                <p>Theo dõi doanh thu, danh mục sản phẩm, đơn hàng và mức độ tiếp cận theo thời gian thực.</p>
            </div>
            <div class="adm-head-actions">
                <a class="button button-outline" href="{{ route('admin.invoices.import') }}">Nhập hóa đơn CSV</a>
                <a class="button" data-editor href="{{ route('admin.products.create') }}">
                    <svg aria-hidden="true" width="16" height="16" viewBox="0 0 18 18" stroke="currentColor" stroke-width="2.2">
                        <path d="M9 2v14M2 9h14"/>
                    </svg>
                    Thêm sản phẩm
                </a>
            </div>
        </header>

        {{-- 5 E-commerce KPI Cards --}}
        <section class="adm-kpi-grid" aria-label="Chỉ số tổng quan">
            <a class="adm-kpi-card" href="{{ route('admin.invoices.index') }}">
                <div class="adm-kpi-top">
                    <span class="adm-kpi-label">Doanh thu</span>
                    <span class="adm-kpi-icon" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M14.5 9.5a2.5 2.5 0 0 0-5 0c0 2.5 5 1.5 5 4a2.5 2.5 0 0 1-5 0M12 6v1m0 10v1"/></svg>
                    </span>
                </div>
                <strong class="adm-kpi-value">{{ $totalRevenueFormatted }}</strong>
                <span class="adm-kpi-sub">Từ <strong>{{ number_format($orderCount, 0, ',', '.') }}</strong> đơn web &amp; <strong>{{ number_format($invoiceCount, 0, ',', '.') }}</strong> hóa đơn</span>
            </a>

            <a class="adm-kpi-card" href="{{ route('admin.products.index') }}">
                <div class="adm-kpi-top">
                    <span class="adm-kpi-label">Tổng sản phẩm</span>
                    <span class="adm-kpi-icon" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5M12 22V12"/></svg>
                    </span>
                </div>
                <strong class="adm-kpi-value">{{ number_format($counts['all'], 0, ',', '.') }}</strong>
                <span class="adm-kpi-sub">Đang bán <strong>{{ number_format($counts['active'], 0, ',', '.') }}</strong> · Đã ẩn <strong>{{ number_format($counts['hidden'], 0, ',', '.') }}</strong></span>
            </a>

            <a class="adm-kpi-card" href="{{ route('admin.products.index') }}">
                <div class="adm-kpi-top">
                    <span class="adm-kpi-label">Danh mục SP</span>
                    <span class="adm-kpi-icon is-amber" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
                    </span>
                </div>
                <strong class="adm-kpi-value">{{ $activeCategoryCount }} nhóm</strong>
                <span class="adm-kpi-sub">Phân nhóm tự động theo tên hàng</span>
            </a>

            <a class="adm-kpi-card" href="{{ route('admin.cancellations') }}">
                <div class="adm-kpi-top">
                    <span class="adm-kpi-label">Hóa đơn &amp; Đơn</span>
                    <span class="adm-kpi-icon" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"/><path d="M8 7h8M8 11h8M8 15h5"/></svg>
                    </span>
                </div>
                <strong class="adm-kpi-value">{{ number_format($invoiceCount + $orderCount, 0, ',', '.') }}</strong>
                <span class="adm-kpi-sub">
                    @if ($pendingCancellations > 0)
                        <span class="adm-kpi-warn">{{ $pendingCancellations }} yêu cầu hủy chờ duyệt</span>
                    @else
                        Không có yêu cầu hủy tồn đọng
                    @endif
                </span>
            </a>

            <div class="adm-kpi-card">
                <div class="adm-kpi-top">
                    <span class="adm-kpi-label">Lượt tiếp cận</span>
                    <span class="adm-kpi-icon is-amber" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                    </span>
                </div>
                <strong class="adm-kpi-value">{{ number_format($estimatedReach, 0, ',', '.') }}</strong>
                <span class="adm-kpi-sub"><strong>{{ number_format($userCount, 0, ',', '.') }}</strong> tài khoản · ước tính phiên xem</span>
            </div>
        </section>

        {{-- Primary Charts Row: Revenue + Reach & Category Breakdown --}}
        <section class="adm-charts-primary" aria-label="Biểu đồ doanh thu và danh mục">
            <article class="adm-card">
                <div class="adm-card-head">
                    <div>
                        <h2>Biểu đồ doanh thu &amp; lượt tiếp cận</h2>
                        <p>Xu hướng 6 kỳ gần nhất (cột: doanh thu · đường: lượt tiếp cận)</p>
                    </div>
                    <a class="adm-card-link" href="{{ route('admin.invoices.index') }}">Chi tiết hóa đơn →</a>
                </div>
                <div class="adm-chart-box">
                    @if (count($chartData['revenueLabels']) > 0)
                        <canvas id="chart-revenue-reach" aria-label="Biểu đồ doanh thu và lượt tiếp cận"></canvas>
                    @else
                        <div class="adm-chart-empty">Chưa có dữ liệu hóa đơn hoặc đơn hàng để vẽ biểu đồ doanh thu.</div>
                    @endif
                </div>
            </article>

            <article class="adm-card">
                <div class="adm-card-head">
                    <div>
                        <h2>Cơ cấu danh mục sản phẩm</h2>
                        <p>Phân bổ {{ number_format($counts['all'], 0, ',', '.') }} sản phẩm theo nhóm hàng</p>
                    </div>
                    <a class="adm-card-link" href="{{ route('admin.products.index') }}">Xem danh mục →</a>
                </div>
                <div class="adm-chart-box">
                    @if (count($chartData['categoryLabels']) > 0)
                        <canvas id="chart-categories" aria-label="Biểu đồ danh mục sản phẩm"></canvas>
                    @else
                        <div class="adm-chart-empty">Chưa có sản phẩm nào để phân nhóm danh mục.</div>
                    @endif
                </div>
            </article>
        </section>

        {{-- Secondary Charts Row: Top Selling Products & Product Price/Status --}}
        <section class="adm-charts-secondary" aria-label="Biểu đồ sản phẩm">
            <article class="adm-card">
                <div class="adm-card-head">
                    <div>
                        <h2>Top sản phẩm bán chạy</h2>
                        <p>6 mã hàng có tổng số lượng bán cao nhất từ hóa đơn</p>
                    </div>
                    <a class="adm-card-link" href="{{ route('admin.recommendations.index') }}">Gợi ý mua cùng →</a>
                </div>
                <div class="adm-chart-box adm-chart-box-sm">
                    @if (count($chartData['topProductLabels']) > 0)
                        <canvas id="chart-top-products" aria-label="Biểu đồ sản phẩm bán chạy"></canvas>
                    @else
                        <div class="adm-chart-empty">Chưa có dữ liệu bán hàng từ hóa đơn.</div>
                    @endif
                </div>
            </article>

            <article class="adm-card">
                <div class="adm-card-head">
                    <div>
                        <h2>Phân bổ sản phẩm &amp; trạng thái bán</h2>
                        <p>Thống kê theo khoảng giá và tỷ lệ đang bán / đã ẩn</p>
                    </div>
                    <a class="adm-card-link" href="{{ route('admin.products.index', ['status' => 'active']) }}">Đang bán →</a>
                </div>

                <div class="adm-status-bar-wrap">
                    <div class="adm-status-meta">
                        <span>Đang bán: <strong>{{ number_format($counts['active'], 0, ',', '.') }}</strong> ({{ $activePct }}%)</span>
                        <span>Đã ẩn: <strong>{{ number_format($counts['hidden'], 0, ',', '.') }}</strong> ({{ $hiddenPct }}%)</span>
                    </div>
                    <div class="adm-status-track" aria-hidden="true">
                        <span class="adm-status-fill-active" style="width: {{ $activePct }}%"></span>
                        <span class="adm-status-fill-hidden" style="width: {{ $hiddenPct }}%"></span>
                    </div>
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
        <section class="adm-ops-grid" aria-label="Tác vụ nhanh">
            <article class="adm-card">
                <div class="adm-card-head">
                    <div>
                        <h2 id="recent">Sản phẩm mới cập nhật</h2>
                        <p>Các mặt hàng vừa được thêm hoặc chỉnh sửa gần đây</p>
                    </div>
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
                                    <th scope="col">Tên sản phẩm</th>
                                    <th scope="col">Mã hàng</th>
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
                    <div>
                        <h2>Tra cứu đơn hàng nhanh</h2>
                        <p>Nhập mã đơn để kiểm tra chi tiết hoặc xử lý hủy</p>
                    </div>
                </div>

                <x-order-lookup :action="route('orders.lookup')" />

                <div class="adm-quick-links">
                    <a class="adm-quick-link" href="{{ route('admin.cancellations') }}">
                        <span>Duyệt yêu cầu hủy đơn</span>
                        <span>→</span>
                    </a>
                    <a class="adm-quick-link" href="{{ route('admin.recommendations.index') }}">
                        <span>Cập nhật mô hình gợi ý mua cùng</span>
                        <span>→</span>
                    </a>
                    <a class="adm-quick-link" href="{{ route('admin.invoices.import') }}">
                        <span>Nhập dữ liệu hóa đơn mới (CSV)</span>
                        <span>→</span>
                    </a>
                </div>
            </article>
        </section>

        <script id="admin-dashboard-data" type="application/json">
            @json($chartData + ['currency' => $revenueCurrency])
        </script>
    </x-admin-shell>
@endsection
