@extends('layouts.owner')

@section('title', 'SKU và tồn kho')

@pushOnce('scripts')
    <script src="{{ asset('admin-products.js') }}?v={{ filemtime(public_path('admin-products.js')) }}" defer></script>
@endPushOnce

@push('scripts')
    <link rel="stylesheet" href="{{ asset('admin-records.css') }}?v={{ filemtime(public_path('admin-records.css')) }}">
@endpush

@section('content')
    @php
        $term = $term ?? '';
        $status = $status ?? '';
        $codeFilter = $codeFilter ?? '';
        $productFilter = $productFilter ?? '';
        $priceMin = $priceMin ?? null;
        $priceMax = $priceMax ?? null;
        $maxUnitPrice = $maxUnitPrice ?? 0;
        $sortCol = $sortCol ?? null;
        $sortDir = $sortDir ?? null;
        $counts = $counts ?? ['all' => 0, 'unknown' => 0, 'out' => 0, 'low' => 0, 'inactive' => 0];
        $hasColumnFilters = $codeFilter !== '' || $productFilter !== '' || $priceMin !== null || $priceMax !== null;
        $hasActiveFilters = $term !== '' || $hasColumnFilters;
        $filterQuery = array_filter([
            'q' => $term !== '' ? $term : null,
            'code' => $codeFilter !== '' ? $codeFilter : null,
            'product' => $productFilter !== '' ? $productFilter : null,
            'price_min' => $priceMin,
            'price_max' => $priceMax,
            'sort' => $sortCol,
            'dir' => $sortCol !== null ? $sortDir : null,
        ], fn ($value): bool => $value !== null);
        $statusOptions = [
            ['value' => '', 'label' => 'Tất cả tình trạng'],
            ['value' => 'unknown', 'label' => 'Chưa xác định tồn'],
            ['value' => 'out', 'label' => 'Hết hàng'],
            ['value' => 'low', 'label' => 'Sắp hết (1–5)'],
            ['value' => 'inactive', 'label' => 'Ngừng kinh doanh'],
        ];
    @endphp

    <x-admin-shell>
        <section
            aria-label="Danh sách SKU và tồn kho"
            data-products-panel
            data-can-filter-locally="false"
            data-total-count="{{ $counts['all'] }}"
        >
            <div class="admin-header products-heading">
                <h1>SKU và tồn kho</h1>
            </div>

            <x-admin-data-table
                id="skus-table"
                :search-action="route('admin.skus.index')"
                :search-value="$term"
                search-placeholder="Tìm tên SP hoặc mã SKU..."
                search-input-id="sku-search"
                search-label="Tìm tên sản phẩm hoặc mã SKU"
                :reset-url="route('admin.skus.index')"
                :has-server-filters="$hasActiveFilters || $status !== '' || $sortCol !== null"
                :empty="$skus->isEmpty()"
            >
                <x-slot:tabs>
                    <nav class="filter-tabs" aria-label="Lọc theo tình trạng tồn kho">
                        @foreach ([
                            '' => ['label' => 'Tất cả', 'key' => 'all'],
                            'unknown' => ['label' => 'Chưa rõ tồn', 'key' => 'unknown'],
                            'out' => ['label' => 'Hết hàng', 'key' => 'out'],
                            'low' => ['label' => 'Sắp hết (1–5)', 'key' => 'low'],
                            'inactive' => ['label' => 'Ngừng bán', 'key' => 'inactive'],
                        ] as $tabValue => $tabMeta)
                            @php
                                $tabParams = $tabValue === '' ? $filterQuery : array_merge($filterQuery, ['status' => $tabValue]);
                            @endphp
                            <a
                                class="filter-tab"
                                href="{{ route('admin.skus.index', $tabParams) }}"
                                data-filter-tab="{{ $tabMeta['key'] }}"
                                @if ($status === $tabValue) aria-current="page" @endif
                            >
                                <span>{{ $tabMeta['label'] }}</span>
                                <span class="filter-count">{{ number_format($counts[$tabMeta['key']] ?? 0, 0, ',', '.') }}</span>
                            </a>
                        @endforeach
                    </nav>
                </x-slot:tabs>

                <x-slot:searchHidden>
                    @if ($status !== '')
                        <input type="hidden" name="status" value="{{ $status }}">
                    @endif
                    @if ($codeFilter !== '')
                        <input type="hidden" name="code" value="{{ $codeFilter }}">
                    @endif
                    @if ($productFilter !== '')
                        <input type="hidden" name="product" value="{{ $productFilter }}">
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
                    <div class="empty-state">
                        <h2>Không có SKU phù hợp</h2>
                        <p class="muted">Hãy thay đổi từ khóa tìm kiếm hoặc xóa bộ lọc hiện tại.</p>
                        <a class="button button-outline" href="{{ route('admin.skus.index') }}" data-clear-filters>Xem tất cả</a>
                    </div>
                </x-slot:emptyState>

                <x-slot:head>
                    @php
                        $skuColumns = [
                            ['idx' => 0, 'label' => 'Mã SKU', 'type' => 'text', 'class' => '', 'placeholder' => 'Lọc theo mã SKU...', 'server' => 'code', 'value' => $codeFilter],
                            ['idx' => 1, 'label' => 'Sản phẩm', 'type' => 'text', 'class' => '', 'placeholder' => 'Lọc tên hoặc mã SP...', 'server' => 'product', 'value' => $productFilter],
                            ['idx' => 2, 'label' => 'Đơn giá', 'type' => 'number', 'class' => 'col-num', 'sort' => 'price', 'range' => ['min' => 0, 'max' => $maxUnitPrice, 'current_min' => $priceMin ?? 0, 'current_max' => $priceMax ?? $maxUnitPrice], 'server_range' => 'price'],
                            ['idx' => 3, 'label' => 'Tồn kho', 'type' => 'number', 'class' => '', 'sort' => 'stock', 'select' => true, 'server' => 'status'],
                        ];
                    @endphp
                    @foreach ($skuColumns as $col)
                        @php
                            $serverSortKey = $col['sort'] ?? $col['server'];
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
                                        :value="$status"
                                        :options="$statusOptions"
                                        list-label="Lọc theo tình trạng tồn kho"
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
                                            <input type="range" class="adt-range-input" data-range-bound="min" min="{{ $rangeMin }}" max="{{ $rangeMax }}" step="1" value="{{ $currentMin }}" aria-label="Đơn giá tối thiểu" @disabled($rangeMax <= $rangeMin)>
                                            <input type="range" class="adt-range-input" data-range-bound="max" min="{{ $rangeMin }}" max="{{ $rangeMax }}" step="1" value="{{ $currentMax }}" aria-label="Đơn giá tối đa" @disabled($rangeMax <= $rangeMin)>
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
                    @foreach ($skus as $sku)
                        <tr @class(['row-hidden' => ! $sku->is_active])>
                            <td class="col-code">
                                <span class="stock-code">{{ $sku->code }}</span>
                                @if ($sku->label || $sku->is_primary)
                                    <div class="muted"><small>{{ $sku->label }}{{ $sku->is_primary ? ($sku->label ? ' · ' : '').'(SKU gốc)' : '' }}</small></div>
                                @endif
                            </td>
                            <td class="col-name">
                                <strong>{{ $sku->product->name }}</strong>
                                <div class="muted"><small>SP {{ $sku->product->stock_code }}{{ $sku->product->is_active ? '' : ' · Đã ẩn' }}</small></div>
                            </td>
                            <td class="col-num">{{ $sku->formattedUnitPrice() }}</td>
                            <td class="col-status">
                                <span @class([
                                    'status-badge',
                                    'status-active' => $sku->is_active && $sku->stock !== null && $sku->stock > \App\Models\Sku::LOW_STOCK,
                                    'status-hidden' => ! $sku->is_active || $sku->stock === 0,
                                ])>
                                    <span class="status-dot" aria-hidden="true"></span>
                                    {{ $sku->stockSummary()['label'] }}
                                </span>
                            </td>
                            <td class="col-actions">
                                <div class="row-actions">
                                    <a
                                        class="adt-row-icon-btn adt-row-edit"
                                        href="{{ route('admin.skus.edit', $sku) }}"
                                        title="Sửa SKU {{ $sku->code }}"
                                        aria-label="Sửa SKU {{ $sku->code }}"
                                    >
                                        <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M12 20h9"/>
                                            <path d="M16.5 3.5a2.12 2.12 0 1 1 3 3L7 19l-4 1 1-4Z"/>
                                        </svg>
                                    </a>
                                    <a
                                        class="adt-row-icon-btn adt-row-view"
                                        href="{{ route('admin.skus.create', ['product_id' => $sku->product_id]) }}"
                                        title="Thêm quy cách cho {{ $sku->product->name }}"
                                        aria-label="Thêm quy cách cho {{ $sku->product->name }}"
                                    >
                                        <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M12 5v14"/>
                                            <path d="M5 12h14"/>
                                        </svg>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </x-slot:body>

                <x-slot:footer>
                    <x-pagination :paginator="$skus" label="Phân trang SKU" unit="SKU" />
                </x-slot:footer>
            </x-admin-data-table>
        </section>
    </x-admin-shell>
@endsection
