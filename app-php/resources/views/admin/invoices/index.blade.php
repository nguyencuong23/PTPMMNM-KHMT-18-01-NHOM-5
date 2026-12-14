@extends('layouts.owner')

@section('title', 'Lịch sử bán')

@section('content')
    @php
        $search = $search ?? '';
        $storeTotal = $storeTotal ?? $invoices->total();
        $hasActiveFilters = $search !== '';
        $listState = array_filter([
            'q' => $search !== '' ? $search : null,
            'page' => $invoices->currentPage() > 1 ? $invoices->currentPage() : null,
        ], fn ($value): bool => $value !== null);
    @endphp

    <x-admin-shell :product-count="$productCount ?? null" :invoice-count="$storeTotal">
        <div class="admin-header">
            <h1>Lịch sử bán</h1>
            <a class="button" href="{{ route('admin.invoices.import') }}">
                <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                    <polyline points="17 8 12 3 7 8"/>
                    <line x1="12" x2="12" y1="3" y2="15"/>
                </svg>
                Nhập CSV / Excel
            </a>
        </div>

        <section class="admin-panel admin-table-panel" aria-label="Danh sách hóa đơn đã nhập">
            <div class="admin-toolbar">
                <p class="muted invoice-count-summary">
                    Tổng cộng <strong>{{ $invoices->total() }}</strong> hóa đơn{{ $hasActiveFilters ? ' khớp bộ lọc' : '' }}
                </p>

                <form class="admin-filters" method="GET" action="{{ route('admin.invoices.index') }}" role="search">
                    <div class="search-group">
                        <label class="sr-only" for="invoice-search">Tìm theo mã hóa đơn</label>
                        <svg class="search-icon" aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="11" cy="11" r="8"/>
                            <path d="m21 21-4.3-4.3"/>
                        </svg>
                        <input
                            id="invoice-search"
                            name="q"
                            type="search"
                            value="{{ $search }}"
                            placeholder="Tìm mã hóa đơn..."
                            autocomplete="off"
                        >
                        <button class="search-submit" type="submit">Tìm</button>
                    </div>

                    @if ($hasActiveFilters)
                        <a class="button button-outline button-sm filter-clear" href="{{ route('admin.invoices.index') }}">Xóa lọc</a>
                    @endif
                </form>
            </div>

            @if ($invoices->isEmpty())
                <div class="empty-state">
                    @if ($storeTotal === 0)
                        <h2>Chưa có hóa đơn nào</h2>
                        <p class="muted">Tải tệp CSV hoặc Excel để nhập dữ liệu lịch sử bán vào hệ thống.</p>
                        <a class="button" href="{{ route('admin.invoices.import') }}">Nhập CSV / Excel</a>
                    @else
                        <h2>Không tìm thấy hóa đơn phù hợp</h2>
                        <p class="muted">Không có hóa đơn nào khớp với "{{ $search }}".</p>
                        <a class="button button-outline" href="{{ route('admin.invoices.index') }}">Xem tất cả</a>
                    @endif
                </div>
            @else
                <div class="table-scroll">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th scope="col">Mã hóa đơn</th>
                                <th scope="col">Ngày hóa đơn</th>
                                <th scope="col" class="col-num">Số dòng hàng</th>
                                <th scope="col" class="col-num">Tổng số lượng</th>
                                <th scope="col" class="col-num">Tổng tiền</th>
                                <th scope="col" class="col-actions">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($invoices as $invoice)
                                <tr>
                                    <td class="col-code">
                                        <a class="invoice-code-link" href="{{ route('admin.invoices.show', array_merge(['invoice' => $invoice], $listState)) }}">
                                            <span class="stock-code">{{ $invoice->invoice_no }}</span>
                                        </a>
                                    </td>
                                    <td>{{ $invoice->formattedInvoiceDate() }}</td>
                                    <td class="col-num">{{ $invoice->items_count }}</td>
                                    <td class="col-num">{{ (int) ($invoice->total_quantity ?? 0) }}</td>
                                    <td class="col-num">{{ $invoice->formattedTotalAmount() }}</td>
                                    <td class="col-actions">
                                        <a
                                            class="button button-outline button-sm"
                                            href="{{ route('admin.invoices.show', array_merge(['invoice' => $invoice], $listState)) }}"
                                            aria-label="Xem chi tiết hóa đơn {{ $invoice->invoice_no }}"
                                        >Xem chi tiết</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($invoices->hasPages())
                    <nav class="table-pagination" aria-label="Phân trang hóa đơn">
                        <p class="muted pagination-summary">
                            Hiển thị {{ $invoices->firstItem() }}–{{ $invoices->lastItem() }} / {{ $invoices->total() }} hóa đơn
                        </p>
                        <div class="pagination-controls">
                            @if ($invoices->onFirstPage())
                                <span class="button button-outline button-sm button-disabled" aria-disabled="true">Trang trước</span>
                            @else
                                <a class="button button-outline button-sm" href="{{ $invoices->previousPageUrl() }}" rel="prev">Trang trước</a>
                            @endif

                            <span class="pagination-page">Trang {{ $invoices->currentPage() }} / {{ $invoices->lastPage() }}</span>

                            @if ($invoices->hasMorePages())
                                <a class="button button-outline button-sm" href="{{ $invoices->nextPageUrl() }}" rel="next">Trang sau</a>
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
