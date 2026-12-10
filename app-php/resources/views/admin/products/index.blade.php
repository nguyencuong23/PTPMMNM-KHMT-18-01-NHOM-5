@extends('layouts.owner')

@section('title', 'Quản lý sản phẩm')

@pushOnce('scripts')
    <script src="{{ asset('admin-products.js') }}?v={{ filemtime(public_path('admin-products.js')) }}" defer></script>
@endPushOnce

@section('content')
    @php
        $search = $search ?? '';
        $groupFilter = $groupFilter ?? '';
        $groups = $groups ?? [];
        $storeTotal = $storeTotal ?? $counts['all'];
        $hasActiveFilters = $search !== '' || $groupFilter !== '';
        $canFilterLocally = ($statusFilter === 'all' && ! $products->hasPages() && ! $hasActiveFilters)
            || ($counts['all'] === 0 && ! $hasActiveFilters);
        $filterQuery = array_filter([
            'group' => $groupFilter !== '' ? $groupFilter : null,
            'q' => $search !== '' ? $search : null,
        ], fn ($value): bool => $value !== null);
        $listState = array_filter([
            'status' => $statusFilter !== 'all' ? $statusFilter : null,
            'group' => $groupFilter !== '' ? $groupFilter : null,
            'q' => $search !== '' ? $search : null,
            'page' => $products->currentPage() > 1 ? $products->currentPage() : null,
        ], fn ($value): bool => $value !== null);
    @endphp

    <x-admin-shell :product-count="$storeTotal">
        <div class="admin-header">
            <h1>Sản phẩm</h1>
            <a class="button" href="{{ route('admin.products.create') }}">
                <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 5v14"/>
                    <path d="M5 12h14"/>
                </svg>
                Thêm sản phẩm
            </a>
        </div>

        <section
            class="admin-panel admin-table-panel"
            aria-label="Danh sách sản phẩm"
            data-products-panel
            data-can-filter-locally="{{ $canFilterLocally ? 'true' : 'false' }}"
            data-current-filter="{{ $statusFilter }}"
            data-total-count="{{ $counts['all'] }}"
        >
            <div class="admin-toolbar">
                <nav class="filter-tabs" aria-label="Lọc theo trạng thái bán">
                    <a
                        class="filter-tab"
                        href="{{ route('admin.products.index', $filterQuery) }}"
                        data-filter-tab="all"
                        @if ($statusFilter === 'all') aria-current="page" @endif
                    >
                        <span>Tất cả</span>
                        <span class="filter-count">{{ $counts['all'] }}</span>
                    </a>
                    <a
                        class="filter-tab"
                        href="{{ route('admin.products.index', array_merge($filterQuery, ['status' => 'active'])) }}"
                        data-filter-tab="active"
                        @if ($statusFilter === 'active') aria-current="page" @endif
                    >
                        <span>Đang bán</span>
                        <span class="filter-count">{{ $counts['active'] }}</span>
                    </a>
                    <a
                        class="filter-tab"
                        href="{{ route('admin.products.index', array_merge($filterQuery, ['status' => 'hidden'])) }}"
                        data-filter-tab="hidden"
                        @if ($statusFilter === 'hidden') aria-current="page" @endif
                    >
                        <span>Đã ẩn</span>
                        <span class="filter-count">{{ $counts['hidden'] }}</span>
                    </a>
                </nav>

                <form class="admin-filters" method="GET" action="{{ route('admin.products.index') }}" role="search" data-search-form>
                    @if ($statusFilter !== 'all')
                        <input type="hidden" name="status" value="{{ $statusFilter }}" data-search-status>
                    @endif

                    @if (! empty($groups))
                        <div class="filter-select-wrap">
                            <label class="sr-only" for="product-group">Lọc theo gian hàng</label>
                            <svg class="filter-select-icon" aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M3 6h18"/>
                                <path d="M7 12h10"/>
                                <path d="M10 18h4"/>
                            </svg>
                            <select id="product-group" name="group" class="filter-select" data-group-filter aria-label="Lọc theo gian hàng">
                                <option value="">Tất cả gian hàng</option>
                                @foreach ($groups as $groupCode => $groupCount)
                                    <option value="{{ $groupCode }}" @selected($groupFilter === (string) $groupCode)>
                                        Gian hàng {{ $groupCode }} ({{ $groupCount }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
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
                            placeholder="Tìm mã hàng hoặc tên..."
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
            </div>

            @if ($products->isEmpty())
                <div class="empty-state" data-server-empty>
                    @if ($storeTotal === 0)
                        <h2 data-empty-heading>Chưa có sản phẩm nào</h2>
                        <a class="button" href="{{ route('admin.products.create') }}">Thêm sản phẩm</a>
                    @elseif ($hasActiveFilters)
                        <h2 data-empty-heading>Không tìm thấy sản phẩm phù hợp</h2>
                        <p class="muted" data-empty-description>
                            @if ($search !== '' && $groupFilter !== '')
                                Không có sản phẩm nào khớp với "{{ $search }}" trong gian hàng {{ $groupFilter }}.
                            @elseif ($search !== '')
                                Không có sản phẩm nào khớp với "{{ $search }}".
                            @elseif ($statusFilter === 'active')
                                Chưa có sản phẩm nào đang bán trong gian hàng {{ $groupFilter }}.
                            @elseif ($statusFilter === 'hidden')
                                Chưa có sản phẩm nào đã ẩn trong gian hàng {{ $groupFilter }}.
                            @else
                                Chưa có sản phẩm nào trong gian hàng {{ $groupFilter }}.
                            @endif
                        </p>
                        <a class="button button-outline" href="{{ route('admin.products.index') }}" data-clear-filters>Xem tất cả</a>
                    @else
                        <h2 data-empty-heading>Không có sản phẩm phù hợp</h2>
                        <p class="muted" data-empty-description>Chưa có sản phẩm nào ở trạng thái {{ $statusFilter === 'active' ? 'Đang bán' : 'Đã ẩn' }}.</p>
                        <a class="button button-outline" href="{{ route('admin.products.index') }}" data-filter-reset>Xem tất cả</a>
                    @endif
                </div>
            @else
                <div class="table-scroll" data-products-table>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th scope="col">Mã hàng</th>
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
                                    <td class="col-num" data-unit-price="{{ $product->unit_price }}">{{ $product->formattedUnitPrice() }}</td>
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
                                                href="{{ route('admin.products.edit', array_merge(['product' => $product], $listState)) }}"
                                                data-edit-link
                                                data-base-href="{{ route('admin.products.edit', $product) }}"
                                                aria-label="Sửa {{ $product->name }}"
                                            >Sửa</a>
                                            @if ($product->is_active)
                                                <form class="inline-action" method="POST" action="{{ route('admin.products.hide', $product) }}" data-status-form>
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="status" value="{{ $statusFilter !== 'all' ? $statusFilter : '' }}" data-return-status>
                                                    @if ($groupFilter !== '')
                                                        <input type="hidden" name="group" value="{{ $groupFilter }}">
                                                    @endif
                                                    @if ($search !== '')
                                                        <input type="hidden" name="q" value="{{ $search }}">
                                                    @endif
                                                    @if ($products->currentPage() > 1)
                                                        <input type="hidden" name="page" value="{{ $products->currentPage() }}">
                                                    @endif
                                                    <button class="button button-outline button-sm" type="submit" aria-label="Ẩn {{ $product->name }}">Ẩn</button>
                                                </form>
                                            @else
                                                <form class="inline-action" method="POST" action="{{ route('admin.products.unhide', $product) }}" data-status-form>
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="status" value="{{ $statusFilter !== 'all' ? $statusFilter : '' }}" data-return-status>
                                                    @if ($groupFilter !== '')
                                                        <input type="hidden" name="group" value="{{ $groupFilter }}">
                                                    @endif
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

                @if ($products->hasPages())
                    <nav class="table-pagination" aria-label="Phân trang sản phẩm">
                        <p class="muted pagination-summary">
                            Hiển thị {{ $products->firstItem() }}–{{ $products->lastItem() }} / {{ $products->total() }} sản phẩm
                        </p>
                        <div class="pagination-controls">
                            @if ($products->onFirstPage())
                                <span class="button button-outline button-sm button-disabled" aria-disabled="true">Trang trước</span>
                            @else
                                <a class="button button-outline button-sm" href="{{ $products->previousPageUrl() }}" rel="prev" data-pagination-link>Trang trước</a>
                            @endif

                            <span class="pagination-page">Trang {{ $products->currentPage() }} / {{ $products->lastPage() }}</span>

                            @if ($products->hasMorePages())
                                <a class="button button-outline button-sm" href="{{ $products->nextPageUrl() }}" rel="next" data-pagination-link>Trang sau</a>
                            @else
                                <span class="button button-outline button-sm button-disabled" aria-disabled="true">Trang sau</span>
                            @endif
                        </div>
                    </nav>
                @endif
            @endif
        </section>
    </x-admin-shell>
@endsection
