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
        $exportParams = array_filter([
            'status' => $statusFilter !== 'all' ? $statusFilter : null,
            'q' => $search !== '' ? $search : null,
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
                :has-server-filters="$hasActiveFilters || $statusFilter !== 'all'"
                :template-url="route('admin.products.template')"
                :import-inline-action="route('admin.products.import')"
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
                </x-slot:searchHidden>

                <x-slot:emptyState>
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
                </x-slot:emptyState>

                <x-slot:head>
                    <th scope="col" data-sort-col="0" data-sort-type="text" aria-sort="none">
                        <button type="button" class="adt-sort-btn" data-sort-trigger>
                            <span>Mã SP</span>
                            <span class="adt-sort-icon" aria-hidden="true">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m7 15 5 5 5-5"/><path d="m7 9 5-5 5 5"/></svg>
                            </span>
                        </button>
                    </th>
                    <th scope="col" data-sort-col="1" data-sort-type="text" aria-sort="none">
                        <button type="button" class="adt-sort-btn" data-sort-trigger>
                            <span>Tên sản phẩm</span>
                            <span class="adt-sort-icon" aria-hidden="true">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m7 15 5 5 5-5"/><path d="m7 9 5-5 5 5"/></svg>
                            </span>
                        </button>
                    </th>
                    <th scope="col" class="col-num" data-sort-col="2" data-sort-type="number" aria-sort="none">
                        <button type="button" class="adt-sort-btn" data-sort-trigger>
                            <span>Đơn giá</span>
                            <span class="adt-sort-icon" aria-hidden="true">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m7 15 5 5 5-5"/><path d="m7 9 5-5 5 5"/></svg>
                            </span>
                        </button>
                    </th>
                    <th scope="col" data-sort-col="3" data-sort-type="text" aria-sort="none">
                        <button type="button" class="adt-sort-btn" data-sort-trigger>
                            <span>Trạng thái</span>
                            <span class="adt-sort-icon" aria-hidden="true">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m7 15 5 5 5-5"/><path d="m7 9 5-5 5 5"/></svg>
                            </span>
                        </button>
                    </th>
                    <th scope="col" class="col-actions">Thao tác</th>
                </x-slot:head>

                <x-slot:filters>
                    <th>
                        <input class="adt-col-filter" type="text" data-col-filter="0" placeholder="Lọc mã..." aria-label="Lọc theo mã sản phẩm">
                    </th>
                    <th>
                        <input class="adt-col-filter" type="text" data-col-filter="1" placeholder="Lọc tên sản phẩm..." aria-label="Lọc theo tên sản phẩm">
                    </th>
                    <th>
                        <input class="adt-col-filter" type="text" data-col-filter="2" placeholder="Lọc giá..." aria-label="Lọc theo đơn giá">
                    </th>
                    <th>
                        <select class="adt-col-filter" data-col-filter="3" data-filter-mode="exact" aria-label="Lọc theo trạng thái">
                            <option value="">Tất cả</option>
                            <option value="active">Đang bán</option>
                            <option value="hidden">Đã ẩn</option>
                        </select>
                    </th>
                    <th class="col-actions" aria-hidden="true"></th>
                </x-slot:filters>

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
                                <strong>{{ $product->name }}</strong>
                            </td>
                            <td class="col-num" data-sort-value="{{ (float) $product->unit_price }}">{{ $product->formattedUnitPrice() }}</td>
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
