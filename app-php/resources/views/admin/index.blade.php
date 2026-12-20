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
        $hiddenPct = $counts['all'] > 0 ? 100 - $activePct : 0;
        $groups = ['Đang bán' => $counts['active'], 'Đã ẩn' => $counts['hidden']];
        $palette = ['primary', 'accent'];
        $topSales = $chartData['topProductValues'];
        $groupTotal = array_sum($groups);
        $stops = [];
        $offset = 0;
        foreach (array_values($groups) as $i => $count) {
            $end = $offset + $count / max(1, $groupTotal) * 100;
            $color = $palette[$i % count($palette)];
            $stops[] = "var(--color-$color) {$offset}% {$end}%";
            $offset = $end;
        }
    @endphp

    <x-admin-shell :product-count="$counts['all']" :invoice-count="$invoiceCount" :pending-cancellations="$pendingCancellations">
        <header class="adm-dash-head">
            <div>
                <h1>Tổng quan kinh doanh</h1>
                <time class="adm-today" datetime="{{ now('Asia/Ho_Chi_Minh')->toDateString() }}">{{ now('Asia/Ho_Chi_Minh')->locale('vi')->translatedFormat('l, d/m/Y') }}</time>
            </div>
            <div class="adm-head-actions">
                <a class="button button-outline" href="{{ route('admin.invoices.import') }}">
                    <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" fill="none" stroke-linecap="round" stroke-linejoin="round"><path d="M3 15v5h18v-5M12 15V3m-5 5 5-5 5 5"/></svg>
                    Nhập hóa đơn
                </a>
                <a class="button" data-editor href="{{ route('admin.products.create') }}">
                    <svg aria-hidden="true" width="16" height="16" viewBox="0 0 18 18" stroke="currentColor" stroke-width="2.2">
                        <path d="M9 2v14M2 9h14"/>
                    </svg>
                    Thêm sản phẩm
                </a>
            </div>
        </header>

        <section class="adm-kpi-grid" aria-label="Chỉ số tổng quan">
            <a class="adm-kpi-card" href="{{ route('admin.sales.index', ['status' => 'completed']) }}">
                <span>Doanh thu</span>
                <svg class="adm-wallet" width="114" height="90" viewBox="0 0 124 98" aria-hidden="true" fill="none" stroke-linejoin="round">
                    <g transform="rotate(-13 71 55)">
                        <rect x="25" y="26" width="84" height="58" rx="11" fill="var(--color-ink)"/>
                        <path d="M31 28 93 9q8-2 8 7v30H31Z" fill="var(--color-tint-border)"/>
                        <path d="m40 30 52-15v18" stroke="var(--color-primary)" stroke-width="2"/>
                        <rect x="25" y="32" width="86" height="56" rx="11" fill="var(--color-focus)" stroke="var(--color-tint-border)" stroke-width="2"/>
                        <path d="M35 40h65M35 80h65" stroke="var(--color-tint-border)" stroke-dasharray="3 4"/>
                        <rect x="81" y="49" width="34" height="22" rx="9" fill="var(--color-accent-soft)" stroke="var(--color-accent)" stroke-width="2"/>
                        <circle cx="92" cy="60" r="4" fill="var(--color-accent-ink)"/>
                    </g>
                    <circle cx="28" cy="24" r="17" fill="var(--color-accent)" stroke="var(--color-accent-soft)" stroke-width="2"/>
                    <path d="M22 20h12m-4-5v16m0-8q-9-3-9 4t9 2" stroke="var(--color-accent-ink)" stroke-width="2.5" stroke-linecap="round"/>
                </svg>
                <strong>{{ $totalRevenueFormatted }}</strong>
                <small>Đơn đã hoàn tất và thanh toán</small>
            </a>
            <a class="adm-kpi-card" href="{{ route('admin.products.index') }}">
                <span>
                    <svg aria-hidden="true" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7l9-5 9 5v10l-9 5-9-5z M3 7l9 5 9-5M12 12v10M8 4.5l9 5"/></svg>
                    Tổng sản phẩm
                </span>
                <strong>{{ number_format($counts['all'], 0, ',', '.') }}</strong>
                <small>{{ number_format($counts['active'], 0, ',', '.') }} đang bán</small>
            </a>
            <a class="adm-kpi-card" href="{{ route('admin.invoices.index') }}">
                <span>
                    <svg aria-hidden="true" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 3h14v18l-3-2-4 2-4-2-3 2zM9 8h6m-6 4h4"/></svg>
                    Hóa đơn
                </span>
                <strong>{{ number_format($invoiceCount, 0, ',', '.') }}</strong>
                <small>Xem danh sách</small>
            </a>
            <a class="adm-kpi-card" href="{{ route('admin.sales.index') }}">
                <span>
                    <svg aria-hidden="true" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 8h16l1 13H3z M8 10V7a4 4 0 1 1 8 0v3M9 15l2 2 4-4"/></svg>
                    Đơn hàng
                </span>
                <strong>{{ number_format($orderCount, 0, ',', '.') }}</strong>
                <small @class(['adm-pending' => $pendingCancellations > 0])>{{ $pendingCancellations ? $pendingCancellations.' yêu cầu hủy đang chờ' : 'Không có yêu cầu hủy' }}</small>
            </a>
            <div class="adm-kpi-card">
                <span>Tổng tài khoản</span>
                <strong>{{ number_format($userCount, 0, ',', '.') }}</strong>
            </div>
        </section>

        <nav class="adm-tasks" aria-label="Việc cần kiểm tra">
            <a href="{{ route('admin.sales.index',['status'=>'pending']) }}">Đơn chờ xác nhận</a>
            <a href="{{ route('admin.skus.index',['status'=>'low']) }}">Sắp hết hàng</a>
            <a href="{{ route('admin.skus.index',['status'=>'out']) }}">Đã hết hàng</a>
        </nav>

        <section class="adm-insights" aria-label="Phân tích bán hàng">
            <article class="adm-card adm-bestsellers">
                <div class="adm-card-head">
                    <h2>Sản phẩm bán chạy</h2>
                    <a class="adm-card-link" href="{{ route('admin.recommendations.index') }}">Gợi ý mua cùng →</a>
                </div>
                @if ($topSales)
                    <ol class="adm-ranking">
                        @foreach ($chartData['topProductLabels'] as $i => $name)
                            <li>
                                <span class="adm-rank">{{ sprintf('%02d', $i + 1) }}</span>
                                <span class="adm-rank-name">{{ $name }}</span>
                                <meter min="0" max="{{ max($topSales) }}" value="{{ $topSales[$i] }}" aria-label="{{ $name }}"></meter>
                                <strong>{{ number_format($topSales[$i], 0, ',', '.') }}</strong>
                            </li>
                        @endforeach
                    </ol>
                    <p class="adm-caption">Số lượng bán theo hóa đơn</p>
                @else
                    <p class="adm-chart-empty">Chưa có dữ liệu bán hàng.</p>
                @endif
            </article>
            <article class="adm-card">
                <div class="adm-card-head">
                    <h2>Trạng thái sản phẩm</h2>
                </div>
                @if ($groupTotal)
                    <div class="adm-distribution">
                        <div class="adm-ring" style="background: conic-gradient({{ implode(', ', $stops) }})" aria-hidden="true">
                            <b>{{ number_format($groupTotal, 0, ',', '.') }}<small>sản phẩm</small></b>
                        </div>
                        <ul>
                            @foreach ($groups as $label => $count)
                                <li style="--group-color: var(--color-{{ $palette[$loop->index] }})">
                                    <span>{{ $label }}</span>
                                    <strong>{{ number_format($count, 0, ',', '.') }}</strong>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @else
                    <p class="adm-chart-empty">Chưa có sản phẩm.</p>
                @endif
            </article>
        </section>

        <section class="adm-ops-grid" aria-labelledby="recent">
            <article class="adm-card">
                <div class="adm-card-head">
                    <h2 id="recent">Sản phẩm mới cập nhật</h2>
                    <a class="adm-card-link" href="{{ route('admin.products.index') }}">Xem tất cả →</a>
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
                                        <th scope="row">
                                            <a class="adm-item" data-editor href="{{ route('admin.products.edit', $product) }}">
                                                <x-catalog-photo :product="$product" />
                                                <span>{{ $product->name }}</span>
                                            </a>
                                        </th>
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
        </section>

        <details class="adm-reports">
            <summary>Doanh thu, số đơn theo tháng và phân bổ giá</summary>
            <section class="adm-charts-primary" aria-label="Doanh thu và phân bổ giá">
                <article class="adm-card">
                    <div class="adm-card-head">
                        <h2>Doanh thu &amp; Số đơn hàng</h2>
                        <a class="adm-card-link" href="{{ route('admin.sales.index', ['status' => 'completed']) }}">Chi tiết →</a>
                    </div>
                    <p class="adm-caption">6 tháng có đơn gần nhất. Đếm mọi đơn đặt, chỉ tính doanh thu từ đơn hoàn tất đã thu tiền.</p>
                    <div class="adm-chart-box">
                        @if (count($chartData['revenueLabels']) > 0)
                            <canvas id="chart-order-revenue" aria-label="Doanh thu và số đơn hàng theo tháng đặt"></canvas>
                        @else
                            <div class="adm-chart-empty">Chưa có đơn hàng.</div>
                        @endif
                    </div>
                </article>

                <article class="adm-card">
                    <div class="adm-card-head">
                        <h2>Giá SKU đang bán (VNĐ)</h2>
                        <span class="adm-card-badge">{{ $activePct }}% đang bán</span>
                    </div>

                    <div class="adm-status-track" title="Đang bán {{ $activePct }}% · Đã ẩn {{ $hiddenPct }}%" aria-label="Tỷ lệ đang bán {{ $activePct }} phần trăm">
                        <span class="adm-status-fill-active" style="width: {{ $activePct }}%"></span>
                        <span class="adm-status-fill-hidden" style="width: {{ $hiddenPct }}%"></span>
                    </div>

                    <div class="adm-chart-box adm-chart-box-sm">
                        @if (array_sum($chartData['priceValues']) > 0)
                            <canvas id="chart-product-prices" aria-label="Biểu đồ phân bổ khoảng giá sản phẩm"></canvas>
                        @else
                            <div class="adm-chart-empty">Chưa có SKU đang bán.</div>
                        @endif
                    </div>
                </article>
            </section>
        </details>

        <script id="admin-dashboard-data" type="application/json">
            @json($chartData)
        </script>
    </x-admin-shell>
@endsection
