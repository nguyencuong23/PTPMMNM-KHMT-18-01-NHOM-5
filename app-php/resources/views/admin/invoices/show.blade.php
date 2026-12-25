@extends('layouts.owner')

@section('title', 'Hóa đơn '.$invoice->invoice_no)

@section('content')
    @php
        $totalQuantity = $invoice->items->sum('quantity');
    @endphp

    <x-admin-shell :product-count="$productCount ?? null" :invoice-count="$invoiceCount ?? null">
        <div class="admin-header">
            <div>
                <h1>Hóa đơn {{ $invoice->invoice_no }}</h1>
                <p class="muted">Ngày hóa đơn: {{ $invoice->formattedInvoiceDate() }}</p>
            </div>
            <a class="button button-outline" href="{{ route('admin.invoices.index', $returnParams) }}">Quay lại danh sách hóa đơn</a>
        </div>

        <section class="preview-summary-grid invoice-meta-grid" aria-label="Tóm tắt hóa đơn">
            <div class="summary-stat">
                <span class="summary-stat-label">Mã hóa đơn</span>
                <strong class="summary-stat-value">{{ $invoice->invoice_no }}</strong>
            </div>
            <div class="summary-stat">
                <span class="summary-stat-label">Số dòng hàng</span>
                <strong class="summary-stat-value">{{ $invoice->items->count() }}</strong>
            </div>
            <div class="summary-stat">
                <span class="summary-stat-label">Tổng số lượng</span>
                <strong class="summary-stat-value">{{ $totalQuantity }}</strong>
            </div>
            <div class="summary-stat">
                <span class="summary-stat-label">Tổng tiền hóa đơn</span>
                <strong class="summary-stat-value">{{ $invoice->formattedTotalAmount() }}</strong>
            </div>
        </section>

        <section class="admin-panel admin-table-panel" aria-label="Chi tiết các dòng hàng">
            @if ($invoice->items->isEmpty())
                <div class="empty-state">
                    <h2>Hóa đơn chưa có dòng hàng nào</h2>
                </div>
            @else
                <div class="table-scroll">
                    <table class="data-table adm-invoice-lines">
                        <thead>
                            <tr>
                                <th scope="col">Mã hàng</th>
                                <th scope="col">Mặt hàng</th>
                                <th scope="col" class="col-num">Số lượng</th>
                                <th scope="col" class="col-num">Đơn giá lúc bán (GBP)</th>
                                <th scope="col" class="col-num">Thành tiền (GBP)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($invoice->items as $item)
                                @php
                                    $product = $item->product;
                                    $isHiddenProduct = $product !== null && ! $product->is_active;
                                @endphp
                                <tr @class(['row-hidden' => $isHiddenProduct])>
                                    <td class="col-code"><span class="stock-code">{{ $item->stock_code }}</span></td>
                                    <td class="col-name">
                                        @if ($product !== null)
                                            <strong>{{ $product->name }}</strong>
                                            @if ($isHiddenProduct)
                                                <span class="status-badge status-hidden">
                                                    <span class="status-dot" aria-hidden="true"></span>
                                                    Đã ẩn
                                                </span>
                                            @endif
                                        @else
                                            <span class="muted">Chưa có trong danh mục</span>
                                        @endif
                                    </td>
                                    <td class="col-num" data-label="Số lượng">{{ $item->quantity }}</td>
                                    <td class="col-num" data-label="Đơn giá (GBP)">{{ $item->formattedUnitPrice() }}</td>
                                    <td class="col-num" data-label="Thành tiền (GBP)">{{ $item->formattedLineTotal() }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="invoice-total-row">
                                <td colspan="2"><strong>Tổng cộng</strong></td>
                                <td class="col-num">{{ $totalQuantity }}</td>
                                <td class="col-num">—</td>
                                <td class="col-num">{{ $invoice->formattedTotalAmount() }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            @endif
        </section>
    </x-admin-shell>
@endsection
