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
        $codeFilter = $codeFilter ?? '';
        $nameFilter = $nameFilter ?? '';
        $priceMin = $priceMin ?? null;
        $priceMax = $priceMax ?? null;
        $sortCol = $sortCol ?? null;
        $sortDir = $sortDir ?? null;
        $maxUnitPrice = $maxUnitPrice ?? 0;
        $storeTotal = $storeTotal ?? $counts['all'];
        $hasColumnFilters = $codeFilter !== '' || $nameFilter !== '' || $priceMin !== null || $priceMax !== null;
        $hasActiveFilters = $search !== '' || $hasColumnFilters;
        $canFilterLocally = ($statusFilter === 'all' && ! $products->hasPages() && ! $hasActiveFilters && $sortCol === null)
            || ($counts['all'] === 0 && ! $hasActiveFilters);
        $filterQuery = array_filter([
            'q' => $search !== '' ? $search : null,
            'code' => $codeFilter !== '' ? $codeFilter : null,
            'name' => $nameFilter !== '' ? $nameFilter : null,
            'price_min' => $priceMin,
            'price_max' => $priceMax,
            'sort' => $sortCol,
            'dir' => $sortCol !== null ? $sortDir : null,
        ], fn ($value): bool => $value !== null);
        $listState = array_filter([
            'status' => $statusFilter !== 'all' ? $statusFilter : null,
            'q' => $search !== '' ? $search : null,
            'code' => $codeFilter !== '' ? $codeFilter : null,
            'name' => $nameFilter !== '' ? $nameFilter : null,
            'price_min' => $priceMin,
            'price_max' => $priceMax,
            'sort' => $sortCol,
            'dir' => $sortCol !== null ? $sortDir : null,
            'page' => $products->currentPage() > 1 ? $products->currentPage() : null,
        ], fn ($value): bool => $value !== null);
        $exportParams = array_filter([
            'status' => $statusFilter !== 'all' ? $statusFilter : null,
            'q' => $search !== '' ? $search : null,
            'code' => $codeFilter !== '' ? $codeFilter : null,
            'name' => $nameFilter !== '' ? $nameFilter : null,
            'price_min' => $priceMin,
            'price_max' => $priceMax,
            'sort' => $sortCol,
            'dir' => $sortCol !== null ? $sortDir : null,
        ], fn ($value): bool => $value !== null);
        $statusOptions = [
            ['value' => '', 'label' => 'Tất cả trạng thái'],
            ['value' => 'active', 'label' => 'Đang bán'],
            ['value' => 'hidden', 'label' => 'Đã ẩn'],
        ];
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
                <a class="button" data-editor href="{{ route('admin.products.create') }}">
                    <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 5v14"/>
                        <path d="M5 12h14"/>
                    </svg>
                    Thêm sản phẩm
                </a>
            </div>

            <x-admin-data-table
                id="products-table"
                :search-action="route('admin.products.index')"
                :search-value="$search"
                search-placeholder="Tìm mã hoặc tên SP..."
                search-input-id="product-search"
                search-label="Tìm mã hàng hoặc tên sản phẩm"
                :reset-url="route('admin.products.index')"
                :has-server-filters="$hasActiveFilters || $statusFilter !== 'all' || $sortCol !== null"
                :export-url="route('admin.products.export', $exportParams)"
                :empty="$products->isEmpty()"
                data-products-table
            >
                <x-slot:tabs>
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
                </x-slot:tabs>

                <x-slot:searchHidden>
                    @if ($statusFilter !== 'all')
                        <input type="hidden" name="status" value="{{ $statusFilter }}" data-search-status>
                    @endif
                    @if ($codeFilter !== '')
                        <input type="hidden" name="code" value="{{ $codeFilter }}">
                    @endif
                    @if ($nameFilter !== '')
                        <input type="hidden" name="name" value="{{ $nameFilter }}">
                    @endif
                    @if ($priceMin !== null)
                        <input type="hidden" name="price_min" value="{{ $priceMin }}">
                    @endif
                    @if ($priceMax !== null)
                        <input type="hidden" name="price_max" value="{{ $priceMax }}">
                    @endif
                    @if ($sortCol !== null)
                        <input type="hidden" name="sort" value="{{ $sortCol }}">
                        <input type="hidden" name="dir" value="{{ $sortDir }}">
                    @endif
                </x-slot:searchHidden>

                <x-slot:emptyState>
                    <div class="empty-state" data-server-empty>
                        @if ($storeTotal === 0)
                            <h2 data-empty-heading>Chưa có sản phẩm nào</h2>
                            <a class="button" data-editor href="{{ route('admin.products.create') }}">Thêm sản phẩm</a>
                        @elseif ($hasActiveFilters)
                            <h2 data-empty-heading>Không tìm thấy sản phẩm phù hợp</h2>
                            @if ($search !== '')
                                <p class="muted">Không có sản phẩm nào khớp với "{{ $search }}".</p>
                            @else
                                <p class="muted">Không có sản phẩm nào khớp với bộ lọc hiện tại.</p>
                            @endif
                            <a class="button button-outline" href="{{ route('admin.products.index') }}" data-clear-filters>Xem tất cả</a>
                        @else
                            <h2 data-empty-heading>Không có sản phẩm phù hợp</h2>
                            <p class="muted">Chưa có sản phẩm nào ở trạng thái {{ $statusFilter === 'active' ? 'Đang bán' : 'Đã ẩn' }}.</p>
                            <a class="button button-outline" href="{{ route('admin.products.index') }}" data-filter-reset>Xem tất cả</a>
                        @endif
                    </div>
                </x-slot:emptyState>

                <x-slot:head>
                    @php
                        $productColumns = [
                            ['idx' => 0, 'label' => 'Mã SP', 'type' => 'text', 'class' => '', 'placeholder' => 'Lọc theo mã SP...', 'server' => 'code', 'value' => $codeFilter],
                            ['idx' => 1, 'label' => 'Tên sản phẩm', 'type' => 'text', 'class' => '', 'placeholder' => 'Lọc theo tên sản phẩm...', 'server' => 'name', 'value' => $nameFilter],
                            ['idx' => 2, 'label' => 'Đơn giá', 'type' => 'number', 'class' => 'col-num', 'range' => ['min' => 0, 'max' => $maxUnitPrice, 'current_min' => $priceMin ?? 0, 'current_max' => $priceMax ?? $maxUnitPrice], 'server_range' => 'price'],
                            ['idx' => 3, 'label' => 'Trạng thái', 'type' => 'text', 'class' => '', 'select' => true, 'server' => 'status'],
                        ];
                    @endphp
                    @foreach ($productColumns as $col)
                        @php
                            $serverSortKey = $col['server'] ?? $col['server_range'];
                            $ariaSort = $sortCol === $serverSortKey ? ($sortDir === 'asc' ? 'ascending' : 'descending') : 'none';
                        @endphp
                        <th scope="col" class="{{ $col['class'] }}" data-sort-col="{{ $col['idx'] }}" data-sort-type="{{ $col['type'] }}" data-server-sort="{{ $serverSortKey }}" aria-sort="{{ $ariaSort }}">
                            <div class="adt-th-inner">
                                <button type="button" class="adt-sort-btn" data-sort-trigger>
                                    <span>{{ $col['label'] }}</span>
                                    <span class="adt-sort-icon" aria-hidden="true">
                                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m7 15 5 5 5-5"/><path d="m7 9 5-5 5 5"/></svg>
                                    </span>
                                </button>
                                <button
                                    type="button"
                                    class="adt-col-filter-btn"
                                    data-col-filter-trigger="{{ $col['idx'] }}"
                                    aria-expanded="false"
                                    title="Lọc cột {{ $col['label'] }}"
                                    aria-label="Lọc cột {{ $col['label'] }}"
                                >
                                    <svg aria-hidden="true" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                                        <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>
                                    </svg>
                                </button>
                            </div>
                            <div class="adt-col-popover" data-col-popover="{{ $col['idx'] }}" hidden>
                                <span class="adt-col-popover-label">Lọc theo {{ $col['label'] }}</span>
                                @if (! empty($col['select']))
                                    <x-select-dropdown
                                        :value="$statusFilter === 'all' ? '' : $statusFilter"
                                        :options="$statusOptions"
                                        list-label="Lọc theo trạng thái"
                                        :input-attrs="[
                                            'data-col-filter' => (string) $col['idx'],
                                            'data-server-col' => $col['server'],
                                            'data-filter-mode' => 'exact',
                                        ]"
                                    />
                                @elseif (! empty($col['range']))
                                    @php
                                        $rangeMin = (int) ($col['range']['min'] ?? 0);
                                        $rangeMax = max($rangeMin, (int) ($col['range']['max'] ?? 0));
                                        $currentMin = max($rangeMin, min($rangeMax, (int) ($col['range']['current_min'] ?? $rangeMin)));
                                        $currentMax = max($currentMin, min($rangeMax, (int) ($col['range']['current_max'] ?? $rangeMax)));
                                    @endphp
                                    <div class="adt-range-filter" data-col-range="{{ $col['idx'] }}" data-server-range="{{ $col['server_range'] }}" data-range-min="{{ $rangeMin }}" data-range-max="{{ $rangeMax }}">
                                        <div class="adt-range-readout">
                                            <span data-range-min-label>{{ number_format($currentMin, 0, ',', '.') }} đ</span>
                                            <span class="adt-range-sep">–</span>
                                            <span data-range-max-label>{{ number_format($currentMax, 0, ',', '.') }} đ</span>
                                        </div>
                                        <div class="adt-range-track">
                                            <div class="adt-range-fill" data-range-fill></div>
                                            <input
                                                type="range"
                                                class="adt-range-input"
                                                data-range-bound="min"
                                                min="{{ $rangeMin }}"
                                                max="{{ $rangeMax }}"
                                                step="1"
                                                value="{{ $currentMin }}"
                                                aria-label="Đơn giá tối thiểu"
                                                @disabled($rangeMax <= $rangeMin)
                                            >
                                            <input
                                                type="range"
                                                class="adt-range-input"
                                                data-range-bound="max"
                                                min="{{ $rangeMin }}"
                                                max="{{ $rangeMax }}"
                                                step="1"
                                                value="{{ $currentMax }}"
                                                aria-label="Đơn giá tối đa"
                                                @disabled($rangeMax <= $rangeMin)
                                            >
                                        </div>
                                    </div>
                                @else
                                    <input class="adt-col-filter" type="text" data-col-filter="{{ $col['idx'] }}" data-server-col="{{ $col['server'] }}" value="{{ $col['value'] ?? '' }}" placeholder="{{ $col['placeholder'] }}" aria-label="Lọc theo {{ $col['label'] }}">
                                @endif
                                <div class="adt-col-popover-actions">
                                    <button type="button" class="adt-pop-btn adt-pop-btn-clear" data-col-popover-clear>Xóa</button>
                                    <button type="button" class="adt-pop-btn" data-col-popover-close>Đóng</button>
                                </div>
                            </div>
                        </th>
                    @endforeach
                    <th scope="col" class="col-actions">Thao tác</th>
                </x-slot:head>

                <x-slot:body>
                    @foreach ($products as $product)
                        <tr
                            @class(['row-hidden' => ! $product->is_active])
                            data-product-status="{{ $product->is_active ? 'active' : 'hidden' }}"
                        >
                            <td class="col-code" data-sort-value="{{ $product->stock_code }}">
                                <span class="stock-code">{{ $product->stock_code }}</span>
                            </td>
                            <td class="col-name" data-sort-value="{{ $product->name }}">
                                <div class="adm-product-cell">
                                    <x-catalog-photo :product="$product" />
                                    <strong>{{ $product->name }}</strong>
                                </div>
                            </td>
                            <td class="col-num" data-sort-value="{{ (float) $product->unit_price }}" data-filter-value="{{ (float) $product->unit_price }}">{{ $product->formattedUnitPrice() }}</td>
                            <td class="col-status" data-sort-value="{{ $product->statusLabel() }}" data-filter-value="{{ $product->is_active ? 'active' : 'hidden' }}">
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
                                        class="adt-row-icon-btn adt-row-edit"
                                        data-editor href="{{ route('admin.products.edit', array_merge(['product' => $product], $listState)) }}"
                                        data-edit-link
                                        data-base-href="{{ route('admin.products.edit', $product) }}"
                                        title="Sửa {{ $product->name }}"
                                        aria-label="Sửa {{ $product->name }}"
                                    >
                                        <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M12 20h9"/>
                                            <path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/>
                                        </svg>
                                        <span class="sr-only">Sửa</span>
                                    </a>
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
                                            <button class="adt-row-icon-btn adt-row-hide" type="submit" title="Ẩn {{ $product->name }}" aria-label="Ẩn {{ $product->name }}">
                                                <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/>
                                                    <path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/>
                                                    <path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/>
                                                    <line x1="2" x2="22" y1="2" y2="22"/>
                                                </svg>
                                                <span class="sr-only">Ẩn</span>
                                            </button>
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
                                            <button class="adt-row-icon-btn adt-row-unhide" type="submit" title="Bỏ ẩn {{ $product->name }}" aria-label="Bỏ ẩn {{ $product->name }}">
                                                <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/>
                                                    <circle cx="12" cy="12" r="3"/>
                                                </svg>
                                                <span class="sr-only">Bỏ ẩn</span>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </x-slot:body>

                <x-slot:footer>
                    @if ($canFilterLocally)
                        <div class="empty-state" data-filter-empty hidden>
                            <h2>Không có sản phẩm phù hợp</h2>
                            <p class="muted" data-filter-empty-message>Chưa có sản phẩm nào ở trạng thái này.</p>
                            <a class="button button-outline" href="{{ route('admin.products.index') }}" data-filter-reset>Xem tất cả</a>
                        </div>
                    @endif

                    <x-pagination :paginator="$products" label="Phân trang sản phẩm" unit="sản phẩm" />
                </x-slot:footer>
            </x-admin-data-table>
        </section>
    </x-admin-shell>
@endsection
