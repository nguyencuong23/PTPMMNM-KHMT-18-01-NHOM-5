@extends('layouts.owner')

@section('title', 'Nhập lịch sử bán')

@section('content')
    <x-admin-shell :product-count="$productCount ?? null" :invoice-count="$invoiceCount ?? null">
        <div class="admin-header">
            <div>
                <h1>Nhập lịch sử bán</h1>
                <p class="muted">Tải tệp CSV hoặc Excel, xem trước dữ liệu hợp lệ và kiểm tra lỗi theo dòng trước khi lưu.</p>
            </div>
            <a class="button button-outline" href="{{ route('admin.invoices.index') }}">Quay lại lịch sử bán</a>
        </div>

        <section class="admin-panel" aria-label="Chọn tệp để xem trước">
            <form class="import-form" method="POST" action="{{ route('admin.invoices.import.preview') }}" enctype="multipart/form-data">
                @csrf

                <div class="field">
                    <label for="import_file">Tệp dữ liệu bán (.csv, .txt, .xlsx)</label>
                    <input
                        id="import_file"
                        name="import_file"
                        type="file"
                        accept=".csv,.txt,.xlsx"
                        required
                        @error('import_file') aria-invalid="true" aria-describedby="import-file-error" @else aria-describedby="import-file-help" @enderror
                    >
                    <small id="import-file-help">
                        Cột bắt buộc: InvoiceNo, StockCode, Quantity, InvoiceDate, UnitPrice (tối đa 30 MB).
                    </small>
                    @error('import_file')
                        <small class="error" id="import-file-error">{{ $message }}</small>
                    @enderror
                </div>

                <div class="import-rules" aria-label="Quy tắc lọc và xử lý dữ liệu">
                    <strong>Quy tắc lọc dữ liệu áp dụng khi xem trước và nhập</strong>
                    <ul>
                        <li>Bỏ qua hóa đơn hủy có <code>InvoiceNo</code> bắt đầu bằng chữ <code>C</code>.</li>
                        <li>Bỏ qua dòng trả hàng có <code>Quantity</code> âm (&lt; 0).</li>
                        <li>Bỏ qua các mã phí/kế toán không phải sản phẩm: <code>POST</code>, <code>C2</code>, <code>DOT</code>, <code>M</code>, <code>AMAZONFEE</code>, <code>S</code>, <code>B</code>, <code>BANK CHARGES</code>.</li>
                        <li>Loại bỏ cột thông tin khách hàng (<code>CustomerID</code>) và tự động bỏ qua hóa đơn đã tồn tại trong CSDL để tránh trùng lặp.</li>
                    </ul>
                </div>

                <div class="import-actions">
                    <button class="button" type="submit">Xem trước</button>
                </div>
            </form>
        </section>

        @if ($preview !== null)
            @php
                $skipped = $preview['skipped'];
                $canConfirm = $preview['new_invoices_count'] > 0 && is_string($previewToken) && $previewToken !== '';
            @endphp

            <section class="admin-panel preview-panel" aria-label="Kết quả xem trước">
                <div class="preview-header">
                    <div>
                        <h2>Kết quả xem trước: {{ $originalName }}</h2>
                        <p class="preview-notice" role="status">
                            Chưa ghi dữ liệu vào cơ sở dữ liệu. Kiểm tra số hóa đơn, dòng hợp lệ và lỗi bên dưới rồi bấm Xác nhận nhập.
                        </p>
                    </div>
                </div>

                <div class="preview-summary-grid" aria-label="Thống kê xem trước">
                    <div class="summary-stat">
                        <span class="summary-stat-label">Hóa đơn sẽ nhập</span>
                        <strong class="summary-stat-value">{{ $preview['new_invoices_count'] }}</strong>
                        @if ($preview['duplicate_invoices_count'] > 0)
                            <span class="muted summary-stat-note">Bỏ qua {{ $preview['duplicate_invoices_count'] }} hóa đơn đã có</span>
                        @endif
                    </div>

                    <div class="summary-stat">
                        <span class="summary-stat-label">Dòng hợp lệ</span>
                        <strong class="summary-stat-value">{{ $preview['valid_rows_count'] }}</strong>
                        <span class="muted summary-stat-note">Trên tổng {{ $preview['total_data_rows'] }} dòng dữ liệu</span>
                    </div>

                    <div class="summary-stat">
                        <span class="summary-stat-label">Dòng bỏ qua</span>
                        <strong class="summary-stat-value">{{ $skipped['total'] }}</strong>
                        <span class="muted summary-stat-note">
                            Hủy: {{ $skipped['cancelled'] }} · Trả: {{ $skipped['returns'] }} · Phí: {{ $skipped['fees'] }}
                        </span>
                    </div>

                    <div class="summary-stat">
                        <span class="summary-stat-label">Dòng lỗi</span>
                        <strong @class(['summary-stat-value', 'summary-stat-error' => $preview['error_count'] > 0])>{{ $preview['error_count'] }}</strong>
                        <span class="muted summary-stat-note">Sẽ bỏ qua khi xác nhận nhập</span>
                    </div>
                </div>

                <div class="confirm-bar">
                    <form
                        method="POST"
                        action="{{ route('admin.invoices.import.confirm') }}"
                        onsubmit="const btn = this.querySelector('button[type=submit]'); if (btn.dataset.submitting) { return false; } btn.dataset.submitting = '1'; btn.disabled = true; btn.textContent = 'Đang nhập...';"
                    >
                        @csrf
                        <input type="hidden" name="token" value="{{ $previewToken }}">
                        <button
                            class="button"
                            type="submit"
                            @if (! $canConfirm) disabled aria-disabled="true" @endif
                        >Xác nhận nhập</button>
                    </form>
                    <a class="button button-outline" href="{{ route('admin.invoices.import') }}">Chọn tệp khác</a>
                </div>

                @if ($preview['error_count'] > 0)
                    <div class="preview-section">
                        <h3>Danh sách dòng lỗi ({{ $preview['error_count'] }})</h3>
                        @if ($preview['error_count'] > $preview['preview_error_limit'])
                            <p class="muted">Đang hiển thị {{ $preview['preview_error_limit'] }} dòng lỗi đầu tiên.</p>
                        @endif
                        <div class="table-scroll">
                            <table class="data-table data-table-compact">
                                <thead>
                                    <tr>
                                        <th scope="col" class="col-code">Dòng trong tệp</th>
                                        <th scope="col">Mã hóa đơn</th>
                                        <th scope="col">Mã hàng</th>
                                        <th scope="col">Lý do lỗi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($preview['errors'] as $errorRow)
                                        <tr>
                                            <td class="col-code"><span class="error-row-badge">Dòng {{ $errorRow['line'] }}</span></td>
                                            <td>{{ $errorRow['invoice_no'] !== '' ? $errorRow['invoice_no'] : '—' }}</td>
                                            <td>{{ $errorRow['stock_code'] !== '' ? $errorRow['stock_code'] : '—' }}</td>
                                            <td>{{ $errorRow['reason'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif

                @if ($preview['new_invoices_count'] > 0)
                    <div class="preview-section">
                        <h3>Hóa đơn hợp lệ sẽ nhập ({{ $preview['new_invoices_count'] }})</h3>
                        @if ($preview['new_invoices_count'] > $preview['preview_invoice_limit'])
                            <p class="muted">Đang hiển thị {{ $preview['preview_invoice_limit'] }} hóa đơn đầu tiên.</p>
                        @endif
                        <div class="table-scroll">
                            <table class="data-table data-table-compact">
                                <thead>
                                    <tr>
                                        <th scope="col">Mã hóa đơn</th>
                                        <th scope="col">Ngày hóa đơn</th>
                                        <th scope="col" class="col-num">Số dòng hợp lệ</th>
                                        <th scope="col" class="col-num">Tổng số lượng</th>
                                        <th scope="col" class="col-num">Tổng tiền</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($preview['preview_invoices'] as $item)
                                        <tr>
                                            <td class="col-code"><span class="stock-code">{{ $item['invoice_no'] }}</span></td>
                                            <td>{{ $item['invoice_date']->format('d/m/Y H:i') }}</td>
                                            <td class="col-num">{{ $item['items_count'] }}</td>
                                            <td class="col-num">{{ $item['total_quantity'] }}</td>
                                            <td class="col-num">{{ \App\Models\InvoiceItem::formatMoney($item['total_amount']) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif
            </section>
        @endif
    </x-admin-shell>
@endsection
