@extends('layouts.owner')

@section('title', 'Lịch sử bán')

@push('scripts')
    <link rel="stylesheet" href="{{ asset('admin-records.css') }}?v={{ filemtime(public_path('admin-records.css')) }}">
@endpush

@section('content')
    @php
        $search = $search ?? '';
        $storeTotal = $storeTotal ?? $invoices->total();
        $hasActiveFilters = $search !== '';
        $listState = array_filter([
            'q' => $search !== '' ? $search : null,
            'page' => $invoices->currentPage() > 1 ? $invoices->currentPage() : null,
        ], fn ($value): bool => $value !== null);
        $exportParams = array_filter([
            'q' => $search !== '' ? $search : null,
        ], fn ($value): bool => $value !== null);
    @endphp

    <x-admin-shell :product-count="$productCount ?? null" :invoice-count="$storeTotal">
        <div class="admin-header">
            <h1>Lịch sử bán</h1>
            <a class="button" data-editor href="{{ route('admin.invoices.import') }}">
                <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                    <polyline points="17 8 12 3 7 8"/>
                    <line x1="12" x2="12" y1="3" y2="15"/>
                </svg>
                Nhập CSV / Excel
            </a>
        </div>

        <section aria-label="Danh sách hóa đơn đã nhập">
            <x-admin-data-table
                id="invoices-table"
                :search-action="route('admin.invoices.index')"
                :search-value="$search"
                search-placeholder="Tìm mã hóa đơn..."
                search-input-id="invoice-search"
                search-label="Tìm theo mã hóa đơn"
                :reset-url="route('admin.invoices.index')"
                :has-server-filters="$hasActiveFilters"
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
                            <p class="muted">Tải tệp CSV hoặc Excel để nhập dữ liệu lịch sử bán vào hệ thống.</p>
                            <a class="button" data-editor href="{{ route('admin.invoices.import') }}">Nhập CSV / Excel</a>
                        @else
                            <h2>Không tìm thấy hóa đơn phù hợp</h2>
                            <p class="muted">Không có hóa đơn nào khớp với "{{ $search }}".</p>
                            <a class="button button-outline" href="{{ route('admin.invoices.index') }}">Xem tất cả</a>
                        @endif
                    </div>
                </x-slot:emptyState>

                <x-slot:head>
                    @php
                        $invoiceColumns = [
                            ['idx' => 0, 'label' => 'Mã HĐ', 'type' => 'text', 'class' => '', 'placeholder' => 'Lọc theo mã HĐ...'],
                            ['idx' => 1, 'label' => 'Ngày hóa đơn', 'type' => 'date', 'class' => '', 'placeholder' => 'Lọc theo ngày...'],
                            ['idx' => 2, 'label' => 'Số dòng hàng', 'type' => 'number', 'class' => 'col-num', 'placeholder' => 'Lọc số dòng...'],
                            ['idx' => 3, 'label' => 'Tổng số lượng', 'type' => 'number', 'class' => 'col-num', 'placeholder' => 'Lọc số lượng...'],
                            ['idx' => 4, 'label' => 'Tổng tiền (GBP)', 'type' => 'number', 'class' => 'col-num', 'placeholder' => 'Lọc tổng tiền...'],
                        ];
                    @endphp
                    @foreach ($invoiceColumns as $col)
                        <th scope="col" class="{{ $col['class'] }}" data-sort-col="{{ $col['idx'] }}" data-sort-type="{{ $col['type'] }}" aria-sort="none">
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
                                <input class="adt-col-filter" type="text" data-col-filter="{{ $col['idx'] }}" placeholder="{{ $col['placeholder'] }}" aria-label="Lọc theo {{ $col['label'] }}">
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
