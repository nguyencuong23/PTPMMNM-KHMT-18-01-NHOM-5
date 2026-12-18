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
                    <th scope="col" data-sort-col="0" data-sort-type="text" aria-sort="none">
                        <button type="button" class="adt-sort-btn" data-sort-trigger>
                            <span>Mã HĐ</span>
                            <span class="adt-sort-icon" aria-hidden="true">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m7 15 5 5 5-5"/><path d="m7 9 5-5 5 5"/></svg>
                            </span>
                        </button>
                    </th>
                    <th scope="col" data-sort-col="1" data-sort-type="date" aria-sort="none">
                        <button type="button" class="adt-sort-btn" data-sort-trigger>
                            <span>Ngày hóa đơn</span>
                            <span class="adt-sort-icon" aria-hidden="true">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m7 15 5 5 5-5"/><path d="m7 9 5-5 5 5"/></svg>
                            </span>
                        </button>
                    </th>
                    <th scope="col" class="col-num" data-sort-col="2" data-sort-type="number" aria-sort="none">
                        <button type="button" class="adt-sort-btn" data-sort-trigger>
                            <span>Số dòng hàng</span>
                            <span class="adt-sort-icon" aria-hidden="true">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m7 15 5 5 5-5"/><path d="m7 9 5-5 5 5"/></svg>
                            </span>
                        </button>
                    </th>
                    <th scope="col" class="col-num" data-sort-col="3" data-sort-type="number" aria-sort="none">
                        <button type="button" class="adt-sort-btn" data-sort-trigger>
                            <span>Tổng số lượng</span>
                            <span class="adt-sort-icon" aria-hidden="true">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m7 15 5 5 5-5"/><path d="m7 9 5-5 5 5"/></svg>
                            </span>
                        </button>
                    </th>
                    <th scope="col" class="col-num" data-sort-col="4" data-sort-type="number" aria-sort="none">
                        <button type="button" class="adt-sort-btn" data-sort-trigger>
                            <span>Tổng tiền (GBP)</span>
                            <span class="adt-sort-icon" aria-hidden="true">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m7 15 5 5 5-5"/><path d="m7 9 5-5 5 5"/></svg>
                            </span>
                        </button>
                    </th>
                    <th scope="col" class="col-actions">Thao tác</th>
                </x-slot:head>

                <x-slot:filters>
                    <th>
                        <input class="adt-col-filter" type="text" data-col-filter="0" placeholder="Lọc mã HĐ..." aria-label="Lọc theo mã hóa đơn">
                    </th>
                    <th>
                        <input class="adt-col-filter" type="text" data-col-filter="1" placeholder="Lọc ngày..." aria-label="Lọc theo ngày hóa đơn">
                    </th>
                    <th>
                        <input class="adt-col-filter" type="text" data-col-filter="2" placeholder="Lọc số dòng..." aria-label="Lọc theo số dòng hàng">
                    </th>
                    <th>
                        <input class="adt-col-filter" type="text" data-col-filter="3" placeholder="Lọc SL..." aria-label="Lọc theo tổng số lượng">
                    </th>
                    <th>
                        <input class="adt-col-filter" type="text" data-col-filter="4" placeholder="Lọc tiền..." aria-label="Lọc theo tổng tiền">
                    </th>
                    <th class="col-actions" aria-hidden="true"></th>
                </x-slot:filters>

                <x-slot:body>
                    @foreach ($invoices as $invoice)
                        <tr>
                            <td class="col-code" data-sort-value="{{ $invoice->invoice_no }}">
                                <a class="invoice-code-link" href="{{ route('admin.invoices.show', array_merge(['invoice' => $invoice], $listState)) }}">
                                    <span class="stock-code">{{ $invoice->invoice_no }}</span>
                                </a>
                            </td>
                            <td data-sort-value="{{ $invoice->invoice_date?->toIso8601String() ?? '' }}">{{ $invoice->formattedInvoiceDate() }}</td>
                            <td class="col-num" data-sort-value="{{ (int) $invoice->items_count }}" data-label="Số dòng hàng">{{ $invoice->items_count }}</td>
                            <td class="col-num" data-sort-value="{{ (int) ($invoice->total_quantity ?? 0) }}" data-label="Tổng số lượng">{{ (int) ($invoice->total_quantity ?? 0) }}</td>
                            <td class="col-num" data-sort-value="{{ (float) ($invoice->total_amount ?? 0) }}" data-label="Tổng tiền (GBP)">{{ $invoice->formattedTotalAmount() }}</td>
                            <td class="col-actions">
                                <a
                                    class="button button-outline button-sm"
                                    href="{{ route('admin.invoices.show', array_merge(['invoice' => $invoice], $listState)) }}"
                                    aria-label="Xem chi tiết hóa đơn {{ $invoice->invoice_no }}"
                                >Xem chi tiết</a>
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
