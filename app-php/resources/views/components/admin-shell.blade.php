@props(['productCount' => null, 'invoiceCount' => null, 'pendingCancellations' => null])

@php
    $productCount ??= \App\Models\Product::count();
    $invoiceCount ??= \App\Models\Invoice::count();
    $pendingCancellations ??= \Illuminate\Support\Facades\DB::table('order_cancellations')->where('status', 'pending')->count();

    $isProductsOpen = request()->routeIs('admin.products.*');
    $isOrdersOpen = request()->routeIs('admin.invoices.*', 'admin.cancellations', 'orders.lookup');
    $isAnalyticsOpen = request()->routeIs('admin.recommendations.*');
@endphp

<div class="wrap wrap-admin admin" data-admin-shell>
    {{-- Mobile / Tablet Sidebar Toggle Bar --}}
    <div class="adm-mobile-bar">
        <button
            type="button"
            class="adm-drawer-toggle"
            data-admin-drawer-open
            aria-expanded="false"
            aria-controls="admin-sidebar-nav"
        >
            <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M4 6h16M4 12h16M4 18h16"/>
            </svg>
            <span>Menu quản trị</span>
        </button>
        <a class="adm-mobile-store-link" href="{{ route('home') }}">Xem cửa hàng →</a>
    </div>

    <div class="adm-backdrop" data-admin-backdrop hidden></div>

    <div class="admin-shell">
        <aside id="admin-sidebar-nav" class="admin-sidebar" data-admin-drawer aria-label="Điều hướng khu vực quản trị">
            <div class="adm-sidebar-head">
                <div>
                    <p class="adm-sidebar-title">Kênh quản trị</p>
                    <p class="adm-sidebar-sub">Tiệm Thiết Yếu</p>
                </div>
                <button type="button" class="adm-drawer-close" data-admin-drawer-close aria-label="Đóng menu">
                    <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M18 6 6 18M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <nav class="sidebar-nav">
                <a class="sidebar-link" href="{{ route('admin') }}" @if (request()->routeIs('admin')) aria-current="page" @endif>
                    <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <rect width="7" height="9" x="3" y="3" rx="1"/>
                        <rect width="7" height="5" x="14" y="3" rx="1"/>
                        <rect width="7" height="9" x="14" y="12" rx="1"/>
                        <rect width="7" height="5" x="3" y="16" rx="1"/>
                    </svg>
                    <span>Tổng quan</span>
                </a>

                {{-- Menu group: Sản phẩm --}}
                <details class="adm-menu-group" @if ($isProductsOpen || request()->routeIs('admin')) open @endif>
                    <summary class="adm-menu-summary @if ($isProductsOpen) is-group-active @endif">
                        <span class="adm-menu-label">
                            <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M11 21.73a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73z"/>
                                <path d="M12 22V12"/>
                                <path d="m3.3 7 7.703 4.734a2 2 0 0 0 1.994 0L20.7 7"/>
                            </svg>
                            <span>Sản phẩm</span>
                        </span>
                        <span class="adm-menu-right">
                            @if ($productCount !== null)
                                <span class="sidebar-count">{{ number_format($productCount, 0, ',', '.') }}</span>
                            @endif
                            <svg class="adm-chevron" aria-hidden="true" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="m6 9 6 6 6-6"/>
                            </svg>
                        </span>
                    </summary>
                    <ul class="adm-submenu">
                        <li>
                            <a class="adm-sublink" href="{{ route('admin.products.index') }}" @if (request()->routeIs('admin.products.index') && ! request()->query('status')) aria-current="page" @endif>
                                Tất cả sản phẩm
                            </a>
                        </li>
                        <li>
                            <a class="adm-sublink" href="{{ route('admin.products.index', ['status' => 'active']) }}" @if (request()->routeIs('admin.products.index') && request()->query('status') === 'active') aria-current="page" @endif>
                                Đang bán
                            </a>
                        </li>
                        <li>
                            <a class="adm-sublink" href="{{ route('admin.products.index', ['status' => 'hidden']) }}" @if (request()->routeIs('admin.products.index') && request()->query('status') === 'hidden') aria-current="page" @endif>
                                Đã ẩn
                            </a>
                        </li>
                        <li>
                            <a class="adm-sublink" data-editor href="{{ route('admin.products.create') }}" @if (request()->routeIs('admin.products.create')) aria-current="page" @endif>
                                + Thêm sản phẩm
                            </a>
                        </li>
                    </ul>
                </details>

                {{-- Menu group: Đơn hàng & Hóa đơn --}}
                <details class="adm-menu-group" @if ($isOrdersOpen || request()->routeIs('admin')) open @endif>
                    <summary class="adm-menu-summary @if ($isOrdersOpen) is-group-active @endif">
                        <span class="adm-menu-label">
                            <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"/>
                                <path d="M8 7h8"/><path d="M8 11h8"/><path d="M8 15h5"/>
                            </svg>
                            <span>Đơn &amp; Hóa đơn</span>
                        </span>
                        <span class="adm-menu-right">
                            @if ($pendingCancellations > 0)
                                <span class="sidebar-count sidebar-count-warn">{{ $pendingCancellations }}</span>
                            @elseif ($invoiceCount !== null)
                                <span class="sidebar-count">{{ number_format($invoiceCount, 0, ',', '.') }}</span>
                            @endif
                            <svg class="adm-chevron" aria-hidden="true" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="m6 9 6 6 6-6"/>
                            </svg>
                        </span>
                    </summary>
                    <ul class="adm-submenu">
                        <li>
                            <a class="adm-sublink" href="{{ route('admin.invoices.index') }}" @if (request()->routeIs('admin.invoices.index', 'admin.invoices.show')) aria-current="page" @endif>
                                Danh sách hóa đơn
                            </a>
                        </li>
                        <li>
                            <a class="adm-sublink" href="{{ route('admin.invoices.import') }}" @if (request()->routeIs('admin.invoices.import')) aria-current="page" @endif>
                                Nhập hóa đơn CSV
                            </a>
                        </li>
                        <li>
                            <a class="adm-sublink" href="{{ route('admin.cancellations') }}" @if (request()->routeIs('admin.cancellations')) aria-current="page" @endif>
                                <span>Yêu cầu hủy đơn</span>
                                @if ($pendingCancellations > 0)
                                    <span class="sidebar-count sidebar-count-warn">{{ $pendingCancellations }}</span>
                                @endif
                            </a>
                        </li>
                        <li>
                            <a class="adm-sublink" href="{{ route('orders.lookup') }}" @if (request()->routeIs('orders.lookup')) aria-current="page" @endif>
                                Tra cứu đơn khách
                            </a>
                        </li>
                    </ul>
                </details>

                {{-- Menu group: Phân tích & AI --}}
                <details class="adm-menu-group" @if ($isAnalyticsOpen) open @endif>
                    <summary class="adm-menu-summary @if ($isAnalyticsOpen) is-group-active @endif">
                        <span class="adm-menu-label">
                            <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M3 3v18h18"/>
                                <path d="m19 9-5 5-4-4-3 3"/>
                            </svg>
                            <span>Phân tích &amp; AI</span>
                        </span>
                        <span class="adm-menu-right">
                            <svg class="adm-chevron" aria-hidden="true" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="m6 9 6 6 6-6"/>
                            </svg>
                        </span>
                    </summary>
                    <ul class="adm-submenu">
                        <li>
                            <a class="adm-sublink" href="{{ route('admin.recommendations.index') }}" @if (request()->routeIs('admin.recommendations.*')) aria-current="page" @endif>
                                Gợi ý mua cùng
                            </a>
                        </li>
                    </ul>
                </details>
            </nav>

            <div class="sidebar-footer">
                <a class="sidebar-link" href="{{ route('home') }}">
                    <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 9h18v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V9Z"/>
                        <path d="m3 9 2.45-4.9A2 2 0 0 1 7.24 3h9.52a2 2 0 0 1 1.8 1.1L21 9"/>
                        <path d="M12 3v6"/>
                    </svg>
                    <span>Xem cửa hàng</span>
                </a>
            </div>
        </aside>

        <div class="admin-main">
            {{ $slot }}
        </div>
    </div>
</div>
<script defer src="{{ asset('admin-shell.js') }}?v={{ filemtime(public_path('admin-shell.js')) }}"></script>
