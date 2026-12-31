@props(['productCount' => null, 'categoryCount' => null, 'invoiceCount' => null, 'pendingCancellations' => null, 'voucherCount' => null])

@php
    $productCount ??= \App\Models\Product::count();
    $categoryCount ??= \App\Services\AdminCounts::categories();
    $invoiceCount ??= \App\Models\Invoice::count();
    $voucherCount ??= \App\Services\AdminCounts::vouchers();
    $pendingCancellations ??= \Illuminate\Support\Facades\DB::table('order_cancellations')->where('status', 'pending')->count();

    $isProductsOpen = request()->routeIs('admin.products.*', 'admin.categories.*', 'admin.skus.*');
    $isOrdersOpen = request()->routeIs('admin.cancellations', 'admin.sales.*', 'admin.shipping.*', 'orders.lookup');
    $isInvoicesOpen = request()->routeIs('admin.invoices.*');
    $isAnalyticsOpen = request()->routeIs('admin.recommendations.*');

    $adminUser = auth()->user();
    $adminName = $adminUser?->name ?? 'Quản trị viên';
    $adminInitial = mb_strtoupper(mb_substr(trim($adminName), 0, 1)) ?: 'A';
    $nowVn = now('Asia/Ho_Chi_Minh');
    $weekdays = ['Chủ Nhật', 'Thứ Hai', 'Thứ Ba', 'Thứ Tư', 'Thứ Năm', 'Thứ Sáu', 'Thứ Bảy'];
    $today = $weekdays[$nowVn->dayOfWeek].', '.$nowVn->format('d/m/Y');
@endphp

<div class="adm-app" data-admin-shell>
    <div class="adm-backdrop" data-admin-backdrop hidden></div>

    {{-- Full-height Left Sidebar (top to bottom) --}}
    <aside id="admin-sidebar-nav" class="adm-sidebar" data-admin-drawer aria-label="Điều hướng khu vực quản trị">
        <div class="adm-sidebar-brand">
            <a class="adm-brand-link" href="{{ route('admin') }}">
                <x-brand-mark size="34" />
                <span class="adm-brand-copy">
                    <strong>Tiệm Thiết Yếu</strong>
                    <small>Kênh quản trị</small>
                </span>
            </a>

            <button type="button" class="adm-drawer-close" data-admin-drawer-close aria-label="Đóng menu">
                <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M18 6 6 18M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <nav class="adm-sidebar-scroll">
            <p class="adm-nav-caption">Quản lý</p>
            <a class="sidebar-link" href="{{ route('admin') }}" @if (request()->routeIs('admin')) aria-current="page" @endif>
                <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <rect width="7" height="9" x="3" y="3" rx="1"/>
                    <rect width="7" height="5" x="14" y="3" rx="1"/>
                    <rect width="7" height="9" x="14" y="12" rx="1"/>
                    <rect width="7" height="5" x="3" y="16" rx="1"/>
                </svg>
                <span>Tổng quan</span>
            </a>

            <details class="adm-menu-group" @if ($isProductsOpen) open @endif>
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
                        <a class="adm-sublink" href="{{ route('admin.products.index') }}" @if (request()->routeIs('admin.products.*')) aria-current="page" @endif>
                            Tất cả sản phẩm
                        </a>
                    </li>
                    <li>
                        <a class="adm-sublink" href="{{ route('admin.categories.index') }}" @if (request()->routeIs('admin.categories.*')) aria-current="page" @endif>
                            <span>Danh mục</span>
                            <span class="sidebar-count">{{ number_format($categoryCount, 0, ',', '.') }}</span>
                        </a>
                    </li>
                    <li>
                        <a class="adm-sublink" href="{{ route('admin.skus.index') }}" @if (request()->routeIs('admin.skus.*')) aria-current="page" @endif>SKU và tồn kho</a>
                    </li>
                </ul>
            </details>

            <details class="adm-menu-group" @if ($isOrdersOpen) open @endif>
                <summary class="adm-menu-summary @if ($isOrdersOpen) is-group-active @endif">
                    <span class="adm-menu-label">
                        <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4 7h16l1 14H3L4 7Z"/><path d="M8 9V6a4 4 0 0 1 8 0v3"/>
                        </svg>
                        <span>Đơn hàng</span>
                    </span>
                    <span class="adm-menu-right">
                        @if ($pendingCancellations > 0)
                            <span class="sidebar-count sidebar-count-warn">{{ $pendingCancellations }}</span>
                        @endif
                        <svg class="adm-chevron" aria-hidden="true" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="m6 9 6 6 6-6"/>
                        </svg>
                    </span>
                </summary>
                <ul class="adm-submenu">
                    <li>
                        <a class="adm-sublink" href="{{ route('admin.sales.index') }}" @if (request()->routeIs('admin.sales.*')) aria-current="page" @endif>Danh sách đơn hàng</a>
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
                        <a class="adm-sublink" href="{{ route('admin.shipping.index') }}" @if (request()->routeIs('admin.shipping.*')) aria-current="page" @endif>Phương thức giao hàng</a>
                    </li>
                </ul>
            </details>

            <a class="sidebar-link" href="{{ route('admin.vouchers.index') }}" @if (request()->routeIs('admin.vouchers.*')) aria-current="page" @endif>
                <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M2 9a3 3 0 0 1 0 6v2a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-2a3 3 0 0 1 0-6V7a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2Z"/>
                    <path d="M13 5v2"/><path d="M13 17v2"/><path d="M13 11v2"/>
                </svg>
                <span>Mã giảm giá</span>
                <span class="sidebar-count">{{ number_format($voucherCount, 0, ',', '.') }}</span>
            </a>

            <details class="adm-menu-group" @if ($isInvoicesOpen || request()->routeIs('admin')) open @endif>
                <summary class="adm-menu-summary @if ($isInvoicesOpen) is-group-active @endif">
                    <span class="adm-menu-label">
                        <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"/>
                            <path d="M8 7h8"/><path d="M8 11h8"/><path d="M8 15h5"/>
                        </svg>
                        <span>Hóa đơn</span>
                    </span>
                    <span class="adm-menu-right">
                        <span class="sidebar-count">{{ number_format($invoiceCount, 0, ',', '.') }}</span>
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
                </ul>
            </details>

            <p class="adm-nav-caption">Công cụ</p>
            <details class="adm-menu-group" @if ($isAnalyticsOpen) open @endif>
                <summary class="adm-menu-summary @if ($isAnalyticsOpen) is-group-active @endif">
                    <span class="adm-menu-label">
                        <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3 3v18h18"/>
                            <path d="m19 9-5 5-4-4-3 3"/>
                        </svg>
                        <span>Gợi ý mua cùng</span>
                    </span>
                    <span class="adm-menu-right">
                        <svg class="adm-chevron" aria-hidden="true" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="m6 9 6 6 6-6"/>
                        </svg>
                    </span>
                </summary>
                <ul class="adm-submenu">
                    <li>
                        <a class="adm-sublink" href="{{ route('admin.recommendations.index') }}" @if (request()->routeIs('admin.recommendations.index', 'admin.recommendations.show')) aria-current="page" @endif>
                            Trong hóa đơn
                        </a>
                    </li>
                    <li>
                        <a class="adm-sublink" href="{{ route('admin.recommendations.embeddings') }}" @if (request()->routeIs('admin.recommendations.embeddings')) aria-current="page" @endif>
                            Ngoài hóa đơn
                        </a>
                    </li>
                </ul>
            </details>
        </nav>

        {{-- Pinned Bottom Back-to-Home Button --}}
        <div class="adm-sidebar-footer">
            <a class="adm-home-btn" href="{{ route('home') }}">
                <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M19 12H5m6-6-6 6 6 6"/>
                </svg>
                <span>Quay lại trang chủ</span>
            </a>
        </div>
    </aside>

    {{-- Right Workspace: Topbar + Main Content --}}
    <div class="adm-workspace">
        <header class="adm-topbar">
            <div class="adm-topbar-left">
                <button
                    type="button"
                    class="adm-drawer-toggle"
                    data-admin-drawer-open
                    aria-expanded="false"
                    aria-controls="admin-sidebar-nav"
                    aria-label="Mở menu quản trị"
                >
                    <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>

                @if (request()->routeIs('admin'))
                    <div class="adm-lookup-panel">
                        <x-order-lookup :compact="true" :action="route('orders.lookup')" />
                    </div>
                @else
                    <time class="adm-date" datetime="{{ $nowVn->toDateString() }}">{{ $today }}</time>
                @endif
            </div>

            <div class="adm-topbar-right">
                <a class="adm-requests" href="{{ route('admin.cancellations') }}" aria-label="Yêu cầu hủy đơn đang chờ ({{ $pendingCancellations }})" title="Yêu cầu hủy đơn">
                    <svg aria-hidden="true" width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" stroke-linecap="round">
                        <path d="M5 10a7 7 0 1 1 14 0c0 5 2 5 2 7H3c0-2 2-2 2-7M10 20a2.3 2.3 0 0 0 4 0"/>
                    </svg>
                    @if ($pendingCancellations > 0)
                        <span>{{ $pendingCancellations }}</span>
                    @endif
                </a>
                <div class="adm-profile">
                    <span class="adm-avatar" aria-hidden="true">{{ $adminInitial }}</span>
                    <div class="adm-profile-info">
                        <p class="nav-account">{{ $adminName }}</p>
                        <span class="adm-profile-role">Quản trị viên</span>
                    </div>
                </div>
                <form method="POST" action="{{ route('logout') }}" class="adm-logout-form">
                    @csrf
                    <button class="adm-logout-btn" type="submit" aria-label="Đăng xuất" title="Đăng xuất">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M10 4H5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h5M9 12h12m-5-5 5 5-5 5"/>
                        </svg>
                        <span class="adm-logout-text">Đăng xuất</span>
                    </button>
                </form>
            </div>
        </header>

        <div class="adm-content admin-main">
            {{ $slot }}
        </div>
    </div>
</div>
<script defer src="{{ asset('admin-shell.js') }}?v={{ filemtime(public_path('admin-shell.js')) }}"></script>
