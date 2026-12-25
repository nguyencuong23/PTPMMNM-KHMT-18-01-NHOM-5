@extends('layouts.owner')

@section('title', 'Danh sách hóa đơn')

@push('scripts')
    <link rel="stylesheet" href="{{ asset('admin-records.css') }}?v={{ filemtime(public_path('admin-records.css')) }}">
    <script defer src="{{ asset('admin-products.js') }}?v={{ filemtime(public_path('admin-products.js')) }}"></script>
@endpush

@section('content')
    @php
        $filters = $filters ?? [];
        $bounds = $bounds ?? ['max_lines' => 0, 'max_qty' => 0, 'max_total' => 0];
        $search = $search ?? ($filters['q'] ?? '');
        $sortCol = $sortCol ?? ($filters['sort'] ?? null);
        $sortDir = $sortDir ?? ($filters['dir'] ?? null);
        $storeTotal = $storeTotal ?? $invoices->total();
        $activeFilterParams = array_filter([
            'q' => $search !== '' ? $search : null,
            'code' => ($filters['code'] ?? '') !== '' ? $filters['code'] : null,
            'date_from' => $filters['date_from'] ?? null,
            'date_to' => $filters['date_to'] ?? null,
            'lines_min' => $filters['lines_min'] ?? null,
            'lines_max' => $filters['lines_max'] ?? null,
            'qty_min' => $filters['qty_min'] ?? null,
            'qty_max' => $filters['qty_max'] ?? null,
            'total_min' => $filters['total_min'] ?? null,
            'total_max' => $filters['total_max'] ?? null,
        ], fn ($value): bool => $value !== null);
        $hasActiveFilters = $activeFilterParams !== [];
        $listState = array_filter(array_merge($activeFilterParams, [
            'sort' => $sortCol,
            'dir' => $sortCol !== null ? $sortDir : null,
            'page' => $invoices->currentPage() > 1 ? $invoices->currentPage() : null,
        ]), fn ($value): bool => $value !== null);
        $exportParams = array_filter(array_merge($activeFilterParams, [
            'sort' => $sortCol,
            'dir' => $sortCol !== null ? $sortDir : null,
        ]), fn ($value): bool => $value !== null);
    @endphp

    <x-admin-shell :product-count="$productCount ?? null" :invoice-count="$storeTotal">
        <div class="admin-header">
            <h1>Danh sách hóa đơn</h1>
        </div>

        <section
            aria-label="Danh sách hóa đơn đã nhập"
            data-products-panel
            data-can-filter-locally="false"
            data-current-filter="all"
            data-total-count="{{ $invoices->total() }}"
        >
            <x-admin-data-table
                id="invoices-table"
                :search-action="route('admin.invoices.index')"
                :search-value="$search"
                search-placeholder="Tìm mã hóa đơn..."
                search-input-id="invoice-search"
                search-label="Tìm theo mã hóa đơn"
                :reset-url="route('admin.invoices.index')"
                :has-server-filters="$hasActiveFilters || $sortCol !== null"
                :template-url="route('admin.invoices.template')"
                :import-url="route('admin.invoices.import')"
                :import-modal="true"
                :export-url="route('admin.invoices.export', $exportParams)"
                table-class="invoices"
                :empty="$invoices->isEmpty()"
            >
                <x-slot:tabs>
                    <p class="muted invoice-count-summary">
                        Tổng cộng <strong>{{ $invoices->total() }}</strong> hóa đơn{{ $hasActiveFilters ? ' khớp bộ lọc' : '' }}
                    </p>
                </x-slot:tabs>

                <x-slot:emptyState>
                    <div class="empty-state">
                        @if ($storeTotal === 0)
                            <h2>Chưa có hóa đơn nào</h2>
                            <p class="muted">Tải tệp CSV hoặc Excel để nhập danh sách hóa đơn vào hệ thống.</p>
                        @else
                            <h2>Không tìm thấy hóa đơn phù hợp</h2>
                            <p class="muted">Không có hóa đơn nào khớp với bộ lọc hiện tại.</p>
                            <a class="button button-outline" data-clear-filters href="{{ route('admin.invoices.index') }}">Xem tất cả</a>
                        @endif
                    </div>
                </x-slot:emptyState>

                <x-slot:head>
                    @php
                        $invoiceColumns = [
                            [
                                'idx' => 0,
                                'label' => 'Mã HĐ',
                                'type' => 'text',
                                'class' => '',
                                'sort_key' => 'code',
                                'server' => 'code',
                                'value' => $filters['code'] ?? '',
                                'placeholder' => 'Lọc theo mã HĐ...',
                            ],
                            [
                                'idx' => 1,
                                'label' => 'Ngày hóa đơn',
                                'type' => 'date',
                                'class' => '',
                                'sort_key' => 'date',
                                'server_date_range' => 'date',
                                'from' => $filters['date_from'] ?? '',
                                'to' => $filters['date_to'] ?? '',
                            ],
                            [
                                'idx' => 2,
                                'label' => 'Số dòng hàng',
                                'type' => 'number',
                                'class' => 'col-num',
                                'sort_key' => 'lines',
                                'server_range' => 'lines',
                                'unit' => '',
                                'range' => [
                                    'min' => 0,
                                    'max' => (int) ($bounds['max_lines'] ?? 0),
                                    'current_min' => $filters['lines_min'] ?? 0,
                                    'current_max' => $filters['lines_max'] ?? (int) ($bounds['max_lines'] ?? 0),
                                ],
                            ],
                            [
                                'idx' => 3,
                                'label' => 'Tổng số lượng',
                                'type' => 'number',
                                'class' => 'col-num',
                                'sort_key' => 'qty',
                                'server_range' => 'qty',
                                'unit' => '',
                                'range' => [
                                    'min' => 0,
                                    'max' => (int) ($bounds['max_qty'] ?? 0),
                                    'current_min' => $filters['qty_min'] ?? 0,
                                    'current_max' => $filters['qty_max'] ?? (int) ($bounds['max_qty'] ?? 0),
                                ],
                            ],
                            [
                                'idx' => 4,
                                'label' => 'Tổng tiền (GBP)',
                                'type' => 'number',
                                'class' => 'col-num',
                                'sort_key' => 'total',
                                'server_range' => 'total',
                                'unit' => ' GBP',
                                'range' => [
                                    'min' => 0,
                                    'max' => (int) ($bounds['max_total'] ?? 0),
                                    'current_min' => $filters['total_min'] ?? 0,
                                    'current_max' => $filters['total_max'] ?? (int) ($bounds['max_total'] ?? 0),
                                ],
                            ],
                        ];
                    @endphp
                    @foreach ($invoiceColumns as $col)
                        @php
                            $serverSortKey = $col['sort_key'];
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
                                @if (! empty($col['server_date_range']))
                                    <div class="adt-date-range" data-col-date-range="{{ $col['idx'] }}" data-server-date-range="{{ $col['server_date_range'] }}">
                                        <label class="adt-date-range-field">
                                            <span>Từ ngày</span>
                                            <input class="adt-col-filter" type="date" data-date-bound="from" value="{{ $col['from'] }}" aria-label="Từ ngày">
                                        </label>
                                        <label class="adt-date-range-field">
                                            <span>Đến ngày</span>
                                            <input class="adt-col-filter" type="date" data-date-bound="to" value="{{ $col['to'] }}" aria-label="Đến ngày">
                                        </label>
                                    </div>
                                @elseif (! empty($col['range']))
                                    @php
                                        $rangeMin = (int) ($col['range']['min'] ?? 0);
                                        $rangeMax = max($rangeMin, (int) ($col['range']['max'] ?? 0));
                                        $currentMin = max($rangeMin, min($rangeMax, (int) ($col['range']['current_min'] ?? $rangeMin)));
                                        $currentMax = max($currentMin, min($rangeMax, (int) ($col['range']['current_max'] ?? $rangeMax)));
                                        $unit = (string) ($col['unit'] ?? '');
                                    @endphp
                                    <div class="adt-range-filter" data-col-range="{{ $col['idx'] }}" data-server-range="{{ $col['server_range'] }}" data-range-min="{{ $rangeMin }}" data-range-max="{{ $rangeMax }}" data-range-unit="{{ $unit }}">
                                        <div class="adt-range-readout">
                                            <span data-range-min-label>{{ number_format($currentMin, 0, ',', '.') }}{{ $unit }}</span>
                                            <span class="adt-range-sep">–</span>
                                            <span data-range-max-label>{{ number_format($currentMax, 0, ',', '.') }}{{ $unit }}</span>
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
                                                aria-label="{{ $col['label'] }} tối thiểu"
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
                                                aria-label="{{ $col['label'] }} tối đa"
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
                    @foreach ($invoices as $invoice)
                        <tr>
                            <td class="col-code" data-sort-value="{{ $invoice->invoice_no }}">
                                <a class="invoice-code-link" href="{{ route('admin.invoices.show', array_merge(['invoice' => $invoice], $listState)) }}">
                                    <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="var(--color-tint)" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M5 2h10l5 5v15H5zM15 2v6h5M9 12h7m-7 4h5"/></svg>
                                    <span class="stock-code">{{ $invoice->invoice_no }}</span>
                                </a>
                            </td>
                            <td data-sort-value="{{ $invoice->invoice_date?->toIso8601String() ?? '' }}">{{ $invoice->formattedInvoiceDate() }}</td>
                            <td class="col-num" data-sort-value="{{ (int) $invoice->items_count }}" data-label="Số dòng hàng">{{ $invoice->items_count }}</td>
                            <td class="col-num" data-sort-value="{{ (int) ($invoice->total_quantity ?? 0) }}" data-label="Tổng số lượng">{{ (int) ($invoice->total_quantity ?? 0) }}</td>
                            <td class="col-num" data-sort-value="{{ (float) ($invoice->total_amount ?? 0) }}" data-label="Tổng tiền (GBP)">{{ $invoice->formattedTotalAmount() }}</td>
                            <td class="col-actions">
                                <div class="row-actions">
                                    <a
                                        class="adt-row-icon-btn adt-row-view"
                                        href="{{ route('admin.invoices.show', array_merge(['invoice' => $invoice], $listState)) }}"
                                        title="Xem chi tiết hóa đơn {{ $invoice->invoice_no }}"
                                        aria-label="Xem chi tiết hóa đơn {{ $invoice->invoice_no }}"
                                    >
                                        <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/>
                                            <circle cx="12" cy="12" r="3"/>
                                        </svg>
                                        <span class="sr-only">Xem chi tiết</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </x-slot:body>

                <x-slot:footer>
                    <x-pagination :paginator="$invoices" label="Phân trang hóa đơn" unit="hóa đơn" />
                </x-slot:footer>
            </x-admin-data-table>
        </section>
    </x-admin-shell>
@endsection
