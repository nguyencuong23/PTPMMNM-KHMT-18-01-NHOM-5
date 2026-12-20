@props(['productCount' => null, 'invoiceCount' => null, 'pendingCancellations' => null])

@php
    $productCount ??= \App\Models\Product::count();
    $invoiceCount ??= \App\Models\Invoice::count();
    $pendingCancellations ??= \Illuminate\Support\Facades\DB::table('order_cancellations')->where('status', 'pending')->count();

    $isProductsOpen = request()->routeIs('admin.products.*');
    $isOrdersOpen = request()->routeIs('admin.cancellations');
    $isInvoicesOpen = request()->routeIs('admin.invoices.*');
    $isAnalyticsOpen = request()->routeIs('admin.recommendations.*');

    $adminUser = auth()->user();
    $adminName = $adminUser?->name ?? 'Quản trị viên';
    $adminInitial = mb_strtoupper(mb_substr(trim($adminName), 0, 1)) ?: 'A';
    $nowVn = now('Asia/Ho_Chi_Minh');
    $weekdays = ['Chủ Nhật', 'Thứ Hai', 'Thứ Ba', 'Thứ Tư', 'Thứ Năm', 'Thứ Sáu', 'Thứ Bảy'];
    $initialClock = $weekdays[$nowVn->dayOfWeek].', '.$nowVn->format('d/m/Y · H:i:s');
@endphp

<div class="adm-app" data-admin-shell>
    <div class="adm-backdrop" data-admin-backdrop hidden></div>

    {{-- Full-height Left Sidebar (top to bottom) --}}
    <aside id="admin-sidebar-nav" class="adm-sidebar" data-admin-drawer aria-label="Điều hướng khu vực quản trị">
        <div class="adm-sidebar-brand">
            <a class="adm-brand-link" href="{{ route('admin') }}">
                <svg width="34" height="34" viewBox="0 0 40 40" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true">
                    <path d="M6 16h28v19H6z" fill="var(--color-tint-strong)"/>
                    <path d="M12 35V23h9v12m4-12h5v6h-5z" fill="var(--color-surface)"/>
                    <path d="M3 15 8 5h24l5 10v2a4.25 4.25 0 0 1-8.5 0 4.25 4.25 0 0 1-8.5 0 4.25 4.25 0 0 1-8.5 0A4.25 4.25 0 0 1 3 17z" fill="var(--color-accent-soft)"/>
                    <path d="M11.5 17 14 5h6v12a4.25 4.25 0 0 1-8.5 0Zm17 0L26 5h6l5 10v2a4.25 4.25 0 0 1-8.5 0Z" fill="var(--color-primary)"/>
                </svg>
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

        <nav class="adm-sidebar-scroll sidebar-nav">
            <a class="sidebar-link" href="{{ route('admin') }}" @if (request()->routeIs('admin')) aria-current="page" @endif>
                <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <rect width="7" height="9" x="3" y="3" rx="1"/>
                    <rect width="7" height="5" x="14" y="3" rx="1"/>
                    <rect width="7" height="9" x="14" y="12" rx="1"/>
                    <rect width="7" height="5" x="3" y="16" rx="1"/>
                </svg>
                <span>Tổng quan</span>
            </a>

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
                </ul>
            </details>

            <details class="adm-menu-group" @if ($isOrdersOpen || request()->routeIs('admin')) open @endif>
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
                        <a class="adm-sublink" href="{{ route('admin.cancellations') }}" @if (request()->routeIs('admin.cancellations')) aria-current="page" @endif>
                            <span>Yêu cầu hủy đơn</span>
                            @if ($pendingCancellations > 0)
                                <span class="sidebar-count sidebar-count-warn">{{ $pendingCancellations }}</span>
                            @endif
                        </a>
                    </li>
                </ul>
            </details>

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

    {{-- Right Workspace: Topbar (Clock + Profile) + Main Content --}}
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

                <div class="adm-clock-wrap" aria-label="Ngày và giờ hiện tại">
                    <svg aria-hidden="true" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="9"/>
                        <path d="M12 7v5l3 2"/>
                    </svg>
                    <time class="adm-clock" data-admin-clock>{{ $initialClock }}</time>
                </div>
            </div>

            <div class="adm-topbar-right">
                <div class="adm-profile">
                    <span class="adm-avatar" aria-hidden="true">{{ $adminInitial }}</span>
                    <div class="adm-profile-info">
                        <p class="nav-account">{{ $adminName }}</p>
                        <span class="adm-profile-role">Quản trị viên</span>
                    </div>
                </div>
                <form method="POST" action="{{ route('logout') }}" class="adm-logout-form">
                    @csrf
                    <button class="adm-logout-btn" type="submit" title="Đăng xuất">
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
