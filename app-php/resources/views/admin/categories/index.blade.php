@extends('layouts.owner')

@section('title', 'Quản lý danh mục')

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
        $countMin = $countMin ?? null;
        $countMax = $countMax ?? null;
        $maxProductsCount = $maxProductsCount ?? 0;
        $sortCol = $sortCol ?? null;
        $sortDir = $sortDir ?? null;
        $hasColumnFilters = $codeFilter !== '' || $nameFilter !== '' || $countMin !== null || $countMax !== null;
        $hasActiveFilters = $search !== '' || $hasColumnFilters;
    @endphp

    <x-admin-shell :category-count="$totalCount">
        <section
            aria-label="Danh sách danh mục"
            data-products-panel
            data-can-filter-locally="false"
            data-total-count="{{ $totalCount }}"
        >
            <div class="admin-header products-heading">
                <h1>Danh mục</h1>
                <a class="button" data-editor href="{{ route('admin.categories.create') }}">
                    <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 5v14"/>
                        <path d="M5 12h14"/>
                    </svg>
                    Thêm danh mục
                </a>
            </div>

            <x-admin-data-table
                id="categories-table"
                :search-action="route('admin.categories.index')"
                :search-value="$search"
                search-placeholder="Tìm mã hoặc tên danh mục..."
                search-input-id="category-search"
                search-label="Tìm mã hoặc tên danh mục"
                :reset-url="route('admin.categories.index')"
                :has-server-filters="$hasActiveFilters || $sortCol !== null"
                :empty="$categories->isEmpty()"
            >
                <x-slot:tabs>
                    <p class="muted cat-summary">Tổng cộng <strong>{{ number_format($totalCount, 0, ',', '.') }}</strong> danh mục</p>
                </x-slot:tabs>

                <x-slot:searchHidden>
                    @if ($codeFilter !== '')
                        <input type="hidden" name="code" value="{{ $codeFilter }}">
                    @endif
                    @if ($nameFilter !== '')
                        <input type="hidden" name="name" value="{{ $nameFilter }}">
                    @endif
                    @if ($countMin !== null)
                        <input type="hidden" name="count_min" value="{{ $countMin }}">
                    @endif
                    @if ($countMax !== null)
                        <input type="hidden" name="count_max" value="{{ $countMax }}">
                    @endif
                    @if ($sortCol !== null)
                        <input type="hidden" name="sort" value="{{ $sortCol }}">
                        <input type="hidden" name="dir" value="{{ $sortDir }}">
                    @endif
                </x-slot:searchHidden>

                <x-slot:emptyState>
                    <div class="empty-state">
                        @if ($totalCount === 0)
                            <h2>Chưa có danh mục nào</h2>
                            <a class="button" data-editor href="{{ route('admin.categories.create') }}">Thêm danh mục</a>
                        @else
                            <h2>Không tìm thấy danh mục phù hợp</h2>
                            @if ($search !== '')
                                <p class="muted">Không có danh mục nào khớp với "{{ $search }}".</p>
                            @else
                                <p class="muted">Không có danh mục nào khớp với bộ lọc hiện tại.</p>
                            @endif
                            <a class="button button-outline" href="{{ route('admin.categories.index') }}" data-clear-filters>Xem tất cả</a>
                        @endif
                    </div>
                </x-slot:emptyState>

                <x-slot:head>
                    <th scope="col">Ảnh</th>
                    @php
                        $categoryColumns = [
                            ['idx' => 1, 'label' => 'Mã danh mục', 'type' => 'text', 'class' => '', 'placeholder' => 'Lọc theo mã...', 'server' => 'code', 'value' => $codeFilter],
                            ['idx' => 2, 'label' => 'Tên danh mục', 'type' => 'text', 'class' => '', 'placeholder' => 'Lọc theo tên...', 'server' => 'name', 'value' => $nameFilter],
                            ['idx' => 3, 'label' => 'Số sản phẩm', 'type' => 'number', 'class' => 'col-num', 'sort' => 'products_count', 'range' => ['min' => 0, 'max' => $maxProductsCount, 'current_min' => $countMin ?? 0, 'current_max' => $countMax ?? $maxProductsCount], 'server_range' => 'count'],
                        ];
                    @endphp
                    @foreach ($categoryColumns as $col)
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
                                @if (! empty($col['range']))
                                    @php
                                        $rangeMin = (int) ($col['range']['min'] ?? 0);
                                        $rangeMax = max($rangeMin, (int) ($col['range']['max'] ?? 0));
                                        $currentMin = max($rangeMin, min($rangeMax, (int) ($col['range']['current_min'] ?? $rangeMin)));
                                        $currentMax = max($currentMin, min($rangeMax, (int) ($col['range']['current_max'] ?? $rangeMax)));
                                    @endphp
                                    <div class="adt-range-filter" data-col-range="{{ $col['idx'] }}" data-server-range="{{ $col['server_range'] }}" data-range-min="{{ $rangeMin }}" data-range-max="{{ $rangeMax }}" data-range-unit="">
                                        <div class="adt-range-readout">
                                            <span data-range-min-label>{{ number_format($currentMin, 0, ',', '.') }}</span>
                                            <span class="adt-range-sep">–</span>
                                            <span data-range-max-label>{{ number_format($currentMax, 0, ',', '.') }}</span>
                                        </div>
                                        <div class="adt-range-track">
                                            <div class="adt-range-fill" data-range-fill></div>
                                            <input type="range" class="adt-range-input" data-range-bound="min" min="{{ $rangeMin }}" max="{{ $rangeMax }}" step="1" value="{{ $currentMin }}" aria-label="Số sản phẩm tối thiểu" @disabled($rangeMax <= $rangeMin)>
                                            <input type="range" class="adt-range-input" data-range-bound="max" min="{{ $rangeMin }}" max="{{ $rangeMax }}" step="1" value="{{ $currentMax }}" aria-label="Số sản phẩm tối đa" @disabled($rangeMax <= $rangeMin)>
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
                    @foreach ($categories as $category)
                        <tr>
                            <td>
                                @if (is_string($category->image_url) && $category->image_url !== '')
                                    <img class="cat-thumb" src="{{ $category->image_url }}" alt="{{ $category->name }}" width="40" height="40" loading="lazy">
                                @else
                                    <span class="cat-thumb cat-thumb-empty" aria-label="Chưa có ảnh">—</span>
                                @endif
                            </td>
                            <td class="col-code">
                                <span class="stock-code">{{ $category->code }}</span>
                            </td>
                            <td class="col-name">
                                <strong>{{ $category->name }}</strong>
                            </td>
                            <td class="col-num">{{ number_format($category->products_count, 0, ',', '.') }}</td>
                            <td class="col-actions">
                                <div class="row-actions">
                                    <a
                                        class="adt-row-icon-btn adt-row-edit"
                                        data-editor
                                        href="{{ route('admin.categories.edit', $category) }}"
                                        title="Sửa {{ $category->name }}"
                                        aria-label="Sửa {{ $category->name }}"
                                    >
                                        <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M12 20h9"/>
                                            <path d="M16.5 3.5a2.12 2.12 0 1 1 3 3L7 19l-4 1 1-4Z"/>
                                        </svg>
                                    </a>
                                    <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" onsubmit="return confirm('Xóa danh mục này? Các sản phẩm thuộc danh mục sẽ chuyển về chưa phân loại.');">
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            class="adt-row-icon-btn adt-row-hide"
                                            type="submit"
                                            title="Xóa {{ $category->name }}"
                                            aria-label="Xóa {{ $category->name }}"
                                        >
                                            <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M3 6h18"/>
                                                <path d="M8 6V4h8v2"/>
                                                <path d="M19 6l-1 14H6L5 6"/>
                                            </svg>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </x-slot:body>

                <x-slot:footer>
                    <x-pagination :paginator="$categories" label="Phân trang danh mục" unit="danh mục" />
                </x-slot:footer>
            </x-admin-data-table>
        </section>
    </x-admin-shell>
@endsection
