@props(['productCount' => null, 'invoiceCount' => null])

@php
    $productCount ??= \App\Models\Product::count();
    $invoiceCount ??= \App\Models\Invoice::count();
@endphp

<div class="wrap wrap-admin admin">
    <div class="admin-shell">
        <aside class="admin-sidebar" aria-label="Điều hướng khu vực quản trị">
            <p class="sidebar-label">Quản trị</p>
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
                <a class="sidebar-link" href="{{ route('admin.cancellations') }}" @if(request()->routeIs('admin.cancellations')) aria-current="page" @endif>
                    <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="m9 9 6 6m0-6-6 6"/></svg>
                    <span>Yêu cầu hủy đơn</span>
                </a>

                <a class="sidebar-link" href="{{ route('admin.products.index') }}" @if (request()->routeIs('admin.products.*')) aria-current="page" @endif>
                    <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M11 21.73a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73z"/>
                        <path d="M12 22V12"/>
                        <path d="m3.3 7 7.703 4.734a2 2 0 0 0 1.994 0L20.7 7"/>
                    </svg>
                    <span>Sản phẩm</span>
                    @if ($productCount !== null)
                        <span class="sidebar-count">{{ number_format($productCount, 0, ',', '.') }}</span>
                    @endif
                </a>

                <a class="sidebar-link" href="{{ route('admin.invoices.index') }}" @if (request()->routeIs('admin.invoices.*')) aria-current="page" @endif>
                    <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"/>
                        <path d="M8 7h8"/>
                        <path d="M8 11h8"/>
                        <path d="M8 15h5"/>
                    </svg>
                    <span>Hóa đơn</span>
                    @if ($invoiceCount !== null)
                        <span class="sidebar-count">{{ number_format($invoiceCount, 0, ',', '.') }}</span>
                    @endif
                </a>

                <a class="sidebar-link" href="{{ route('admin.recommendations.index') }}" @if (request()->routeIs('admin.recommendations.*')) aria-current="page" @endif>
                    <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m12 3-1.912 5.813a2 2 0 0 1-1.275 1.275L3 12l5.813 1.912a2 2 0 0 1 1.275 1.275L12 21l1.912-5.813a2 2 0 0 1 1.275-1.275L21 12l-5.813-1.912a2 2 0 0 1-1.275-1.275L12 3Z"/>
                    </svg>
                    <span>Gợi ý mua cùng</span>
                </a>
            </nav>

            <div class="sidebar-footer">
                <a class="sidebar-link" href="{{ route('home') }}">
                    <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 9h18v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V9Z"/>
                        <path d="m3 9 2.45-4.9A2 2 0 0 1 7.24 3h9.52a2 2 0 0 1 1.8 1.1L21 9"/>
                        <path d="M12 3v6"/>
                    </svg>
                    <span>Xem trang sản phẩm</span>
                </a>
            </div>
        </aside>

        <div class="admin-main">
            {{ $slot }}
        </div>
    </div>
</div>
