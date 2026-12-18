@extends('layouts.owner')

@section('title', 'Quản lý sản phẩm')

@pushOnce('scripts')
    <script src="{{ asset('admin-products.js') }}?v={{ filemtime(public_path('admin-products.js')) }}" defer></script>
@endPushOnce

@push('scripts')
    <link rel="stylesheet" href="{{ asset('admin-records.css') }}?v={{ filemtime(public_path('admin-records.css')) }}">
@endpush

@section('content')
    @php
        $search = $search ?? '';
        $storeTotal = $storeTotal ?? $counts['all'];
        $hasActiveFilters = $search !== '';
        $canFilterLocally = ($statusFilter === 'all' && ! $products->hasPages() && ! $hasActiveFilters)
            || ($counts['all'] === 0 && ! $hasActiveFilters);
        $filterQuery = array_filter([
            'q' => $search !== '' ? $search : null,
        ], fn ($value): bool => $value !== null);
        $listState = array_filter([
            'status' => $statusFilter !== 'all' ? $statusFilter : null,
            'q' => $search !== '' ? $search : null,
            'page' => $products->currentPage() > 1 ? $products->currentPage() : null,
        ], fn ($value): bool => $value !== null);
    @endphp

    <x-admin-shell :product-count="$storeTotal">
        <section
            aria-label="Danh sách sản phẩm"
            data-products-panel
            data-can-filter-locally="{{ $canFilterLocally ? 'true' : 'false' }}"
            data-current-filter="{{ $statusFilter }}"
            data-total-count="{{ $counts['all'] }}"
        >
            <div class="admin-header products-heading">
                <h1>Sản phẩm</h1>
                <form class="admin-filters" method="GET" action="{{ route('admin.products.index') }}" role="search" data-search-form>
                    @if ($statusFilter !== 'all')
                        <input type="hidden" name="status" value="{{ $statusFilter }}" data-search-status>
                    @endif

                    <div class="search-group">
                        <label class="sr-only" for="product-search">Tìm mã hàng hoặc tên sản phẩm</label>
                        <svg class="search-icon" aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="11" cy="11" r="8"/>
                            <path d="m21 21-4.3-4.3"/>
                        </svg>
                        <input
                            id="product-search"
                            name="q"
                            type="search"
                            value="{{ $search }}"
                            placeholder="Nhập mã hoặc tên SP"
                            autocomplete="off"
                        >
                        <button class="search-submit" type="submit">Tìm</button>
                    </div>

                    @if ($hasActiveFilters)
                        <a
                            class="button button-outline button-sm filter-clear"
                            href="{{ route('admin.products.index', $statusFilter !== 'all' ? ['status' => $statusFilter] : []) }}"
                            data-clear-filters
                        >Xóa lọc</a>
                    @endif
                </form>
                <a class="button" data-editor href="{{ route('admin.products.create') }}">
                    <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 5v14"/>
                        <path d="M5 12h14"/>
                    </svg>
                    Thêm sản phẩm
                </a>
            </div>

            <div class="admin-panel admin-table-panel">
                <div class="admin-toolbar">
                    <nav class="filter-tabs" aria-label="Lọc theo trạng thái bán">
                        <a
                            class="filter-tab"
                            href="{{ route('admin.products.index', $filterQuery) }}"
                            data-filter-tab="all"
                            @if ($statusFilter === 'all') aria-current="page" @endif
                        >
                            <span>Tất cả</span>
                            <span class="filter-count">{{ number_format($counts['all'], 0, ',', '.') }}</span>
                        </a>
                        <a
                            class="filter-tab"
                            href="{{ route('admin.products.index', array_merge($filterQuery, ['status' => 'active'])) }}"
                            data-filter-tab="active"
                            @if ($statusFilter === 'active') aria-current="page" @endif
                        >
                            <span>Đang bán</span>
                            <span class="filter-count">{{ number_format($counts['active'], 0, ',', '.') }}</span>
                        </a>
                        <a
                            class="filter-tab"
                            href="{{ route('admin.products.index', array_merge($filterQuery, ['status' => 'hidden'])) }}"
                            data-filter-tab="hidden"
                            @if ($statusFilter === 'hidden') aria-current="page" @endif
                        >
                            <span>Đã ẩn</span>
                            <span class="filter-count">{{ number_format($counts['hidden'], 0, ',', '.') }}</span>
                        </a>
                    </nav>
                </div>

                @if ($products->isEmpty())
                    <div class="empty-state" data-server-empty>
                        @if ($storeTotal === 0)
                            <h2 data-empty-heading>Chưa có sản phẩm nào</h2>
                            <a class="button" data-editor href="{{ route('admin.products.create') }}">Thêm sản phẩm</a>
                        @elseif ($hasActiveFilters)
                            <h2 data-empty-heading>Không tìm thấy sản phẩm phù hợp</h2>
                            <p class="muted">Không có sản phẩm nào khớp với "{{ $search }}".</p>
                            <a class="button button-outline" href="{{ route('admin.products.index') }}" data-clear-filters>Xem tất cả</a>
                        @else
                            <h2 data-empty-heading>Không có sản phẩm phù hợp</h2>
                            <p class="muted">Chưa có sản phẩm nào ở trạng thái {{ $statusFilter === 'active' ? 'Đang bán' : 'Đã ẩn' }}.</p>
                            <a class="button button-outline" href="{{ route('admin.products.index') }}" data-filter-reset>Xem tất cả</a>
                        @endif
                    </div>
                @else
                    <div class="table-scroll" data-products-table>
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th scope="col">Mã SP</th>
                                    <th scope="col">Tên sản phẩm</th>
                                    <th scope="col" class="col-num">Đơn giá</th>
                                    <th scope="col">Trạng thái</th>
                                    <th scope="col" class="col-actions">Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($products as $product)
                                    <tr
                                        @class(['row-hidden' => ! $product->is_active])
                                        data-product-status="{{ $product->is_active ? 'active' : 'hidden' }}"
                                    >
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
                                        <td class="col-actions">
                                            <div class="row-actions">
                                                <a
                                                    class="button button-outline button-sm"
                                                    data-editor href="{{ route('admin.products.edit', array_merge(['product' => $product], $listState)) }}"
                                                    data-edit-link
                                                    data-base-href="{{ route('admin.products.edit', $product) }}"
                                                    aria-label="Sửa {{ $product->name }}"
                                                >Sửa</a>
                                                @if ($product->is_active)
                                                    <form class="inline-action" method="POST" action="{{ route('admin.products.hide', $product) }}">
                                                        @csrf
                                                        @method('PATCH')
                                                        <input type="hidden" name="status" value="{{ $statusFilter !== 'all' ? $statusFilter : '' }}" data-return-status>
                                                        @if ($search !== '')
                                                            <input type="hidden" name="q" value="{{ $search }}">
                                                        @endif
                                                        @if ($products->currentPage() > 1)
                                                            <input type="hidden" name="page" value="{{ $products->currentPage() }}">
                                                        @endif
                                                        <button class="button button-outline button-sm" type="submit" aria-label="Ẩn {{ $product->name }}">Ẩn</button>
                                                    </form>
                                                @else
                                                    <form class="inline-action" method="POST" action="{{ route('admin.products.unhide', $product) }}">
                                                        @csrf
                                                        @method('PATCH')
                                                        <input type="hidden" name="status" value="{{ $statusFilter !== 'all' ? $statusFilter : '' }}" data-return-status>
                                                        @if ($search !== '')
                                                            <input type="hidden" name="q" value="{{ $search }}">
                                                        @endif
                                                        @if ($products->currentPage() > 1)
                                                            <input type="hidden" name="page" value="{{ $products->currentPage() }}">
                                                        @endif
                                                        <button class="button button-outline button-sm" type="submit" aria-label="Bỏ ẩn {{ $product->name }}">Bỏ ẩn</button>
                                                    </form>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if ($canFilterLocally)
                        <div class="empty-state" data-filter-empty hidden>
                            <h2>Không có sản phẩm phù hợp</h2>
                            <p class="muted" data-filter-empty-message>Chưa có sản phẩm nào ở trạng thái này.</p>
                            <a class="button button-outline" href="{{ route('admin.products.index') }}" data-filter-reset>Xem tất cả</a>
                        </div>
                    @endif

                    <x-pagination :paginator="$products" label="Phân trang sản phẩm" unit="sản phẩm" />
                @endif
            </div>
        </section>
    </x-admin-shell>
@endsection
