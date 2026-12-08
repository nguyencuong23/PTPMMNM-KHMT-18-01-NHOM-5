@extends('layouts.owner')

@section('title', 'Quản trị cửa hàng')

@pushOnce('scripts')
    <script src="{{ asset('admin-products.js') }}?v={{ filemtime(public_path('admin-products.js')) }}" defer></script>
@endPushOnce

@section('content')
    @php
        $createUrl = \Illuminate\Support\Facades\Route::has('admin.products.create')
            ? route('admin.products.create')
            : url('/admin/products/create');
    @endphp

    <x-admin-shell :product-count="$counts['all']">
        <div class="admin-header">
            <div>
                <p class="admin-eyebrow">Tổng quan gian hàng</p>
                <h1>Quản trị cửa hàng</h1>
                <p class="muted">Xin chào, {{ auth()->user()->name }}. Theo dõi danh mục mặt hàng và trạng thái hoạt động tại đây.</p>
            </div>
            <div class="admin-header-actions">
                <a class="button button-outline" href="{{ route('admin.products.index') }}">Quản lý sản phẩm</a>
                <a class="button" href="{{ $createUrl }}" data-open-create>
                    <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 5v14"/>
                        <path d="M5 12h14"/>
                    </svg>
                    Thêm sản phẩm
                </a>
            </div>
        </div>

        <section class="kpi-grid" aria-label="Thống kê nhanh sản phẩm">
            <a class="kpi-card" href="{{ route('admin.products.index') }}">
                <div class="kpi-head">
                    <span class="kpi-label">Tổng sản phẩm</span>
                    <span class="kpi-icon kpi-icon-primary" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M11 21.73a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73z"/>
                            <path d="M12 22V12"/>
                            <path d="m3.3 7 7.703 4.734a2 2 0 0 0 1.994 0L20.7 7"/>
                        </svg>
                    </span>
                </div>
                <p class="kpi-value">{{ $counts['all'] }}</p>
                <p class="kpi-meta">Tất cả mặt hàng đang lưu</p>
            </a>

            <a class="kpi-card" href="{{ route('admin.products.index', ['status' => 'active']) }}">
                <div class="kpi-head">
                    <span class="kpi-label">Đang bán</span>
                    <span class="kpi-icon kpi-icon-active" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20 6 9 17l-5-5"/>
                        </svg>
                    </span>
                </div>
                <p class="kpi-value">{{ $counts['active'] }}</p>
                <p class="kpi-meta">Hiển thị trên gian hàng khách</p>
            </a>

            <a class="kpi-card" href="{{ route('admin.products.index', ['status' => 'hidden']) }}">
                <div class="kpi-head">
                    <span class="kpi-label">Đã ẩn</span>
                    <span class="kpi-icon kpi-icon-hidden" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/>
                            <path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/>
                            <path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/>
                            <line x1="2" x2="22" y1="2" y2="22"/>
                        </svg>
                    </span>
                </div>
                <p class="kpi-value">{{ $counts['hidden'] }}</p>
                <p class="kpi-meta">Vẫn giữ lại cho hóa đơn cũ</p>
            </a>
        </section>

        <div class="dashboard-grid">
            <section class="admin-panel dashboard-card" aria-label="Sản phẩm mới cập nhật">
                <div class="panel-head">
                    <div>
                        <h2>Sản phẩm mới cập nhật</h2>
                        <p class="muted">Các mặt hàng vừa được thêm hoặc chỉnh sửa gần đây.</p>
                    </div>
                    <a class="panel-link" href="{{ route('admin.products.index') }}">Xem tất cả</a>
                </div>

                @if ($recentProducts->isEmpty())
                    <div class="empty-state empty-state-compact">
                        <p class="empty-title">Chưa có sản phẩm nào trong gian hàng</p>
                        <p class="muted">Thêm sản phẩm đầu tiên để bắt đầu bán và theo dõi thống kê.</p>
                        <a class="button" href="{{ $createUrl }}" data-open-create>Thêm sản phẩm</a>
                    </div>
                @else
                    <div class="table-scroll">
                        <table class="data-table data-table-compact">
                            <thead>
                                <tr>
                                    <th scope="col">Mã hàng</th>
                                    <th scope="col">Tên sản phẩm</th>
                                    <th scope="col" class="col-num">Đơn giá</th>
                                    <th scope="col">Trạng thái</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($recentProducts as $product)
                                    <tr @class(['row-hidden' => ! $product->is_active])>
                                        <td class="col-code">
                                            <span class="stock-code">{{ $product->stock_code }}</span>
                                        </td>
                                        <td class="col-name">
                                            <strong>{{ $product->name }}</strong>
                                        </td>
                                        <td class="col-num">{{ $product->formattedUnitPrice() }}</td>
                                        <td class="col-status">
                                            <span @class([
                                                'status-badge',
                                                'status-active' => $product->is_active,
                                                'status-hidden' => ! $product->is_active,
                                            ])>
                                                <span class="status-dot" aria-hidden="true"></span>
                                                {{ $product->statusLabel() }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            <section class="admin-panel dashboard-card" aria-label="Khu vực quản lý">
                <div class="panel-head">
                    <div>
                        <h2>Khu vực quản lý</h2>
                        <p class="muted">Lối vào nhanh các phân hệ của cửa hàng.</p>
                    </div>
                </div>

                <div class="module-list">
                    <a class="module-item module-item-interactive" href="{{ route('admin.products.index') }}">
                        <div class="module-body">
                            <div class="module-title-row">
                                <strong>Sản phẩm</strong>
                                <span class="status-badge status-active">Đang mở</span>
                            </div>
                            <p class="muted">Danh mục, mã hàng, đơn giá và trạng thái hiển thị.</p>
                        </div>
                        <svg class="module-arrow" aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="m9 18 6-6-6-6"/>
                        </svg>
                    </a>

                    <div class="module-item module-item-upcoming" aria-disabled="true">
                        <div class="module-body">
                            <div class="module-title-row">
                                <strong>Hóa đơn</strong>
                                <span class="status-badge status-hidden">Sắp mở</span>
                            </div>
                            <p class="muted">Nhập lịch sử bán CSV, theo dõi đơn hàng và chi tiết hóa đơn.</p>
                        </div>
                    </div>

                    <div class="module-item module-item-upcoming" aria-disabled="true">
                        <div class="module-body">
                            <div class="module-title-row">
                                <strong>Gợi ý mua cùng</strong>
                                <span class="status-badge status-hidden">Sắp mở</span>
                            </div>
                            <p class="muted">Đối chiếu các cặp mặt hàng và danh sách hóa đơn căn cứ.</p>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        @include('admin.products._drawer', [
            'drawerMode' => $drawerMode ?? null,
            'drawerProduct' => null,
            'stallGroups' => $stallGroups ?? \App\Models\Product::stallGroupsFromDatabase(),
        ])
    </x-admin-shell>
@endsection
