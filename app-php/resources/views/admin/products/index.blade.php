@extends('layouts.owner')

@section('title', 'Quản lý sản phẩm')

@pushOnce('scripts')
    <script src="{{ asset('admin-products.js') }}?v={{ filemtime(public_path('admin-products.js')) }}" defer></script>
@endPushOnce

@section('content')
    @php
        $createUrl = \Illuminate\Support\Facades\Route::has('admin.products.create')
            ? route('admin.products.create')
            : url('/admin/products/create');
        $canFilterLocally = ($statusFilter === 'all' && ! $products->hasPages()) || $counts['all'] === 0;
    @endphp

    <x-admin-shell :product-count="$counts['all']">
        <div class="admin-header">
            <div>
                <p class="admin-eyebrow">Quản lý gian hàng</p>
                <h1>Sản phẩm</h1>
                <p class="muted">Quản lý mã hàng, tên, đơn giá và trạng thái bán trong cửa hàng.</p>
            </div>
            <a class="button" href="{{ $createUrl }}" data-open-create>
                <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 5v14"/>
                    <path d="M5 12h14"/>
                </svg>
                Thêm sản phẩm
            </a>
        </div>

        <section
            class="admin-panel admin-table-panel"
            aria-label="Danh sách sản phẩm"
            data-products-panel
            data-can-filter-locally="{{ $canFilterLocally ? 'true' : 'false' }}"
            data-current-filter="{{ $statusFilter }}"
            data-total-count="{{ $counts['all'] }}"
        >
            <div class="admin-toolbar">
                <nav class="filter-tabs" aria-label="Lọc theo trạng thái bán">
                    <a
                        class="filter-tab"
                        href="{{ route('admin.products.index') }}"
                        data-filter-tab="all"
                        @if ($statusFilter === 'all') aria-current="page" @endif
                    >
                        <span>Tất cả</span>
                        <span class="filter-count">{{ $counts['all'] }}</span>
                    </a>
                    <a
                        class="filter-tab"
                        href="{{ route('admin.products.index', ['status' => 'active']) }}"
                        data-filter-tab="active"
                        @if ($statusFilter === 'active') aria-current="page" @endif
                    >
                        <span>Đang bán</span>
                        <span class="filter-count">{{ $counts['active'] }}</span>
                    </a>
                    <a
                        class="filter-tab"
                        href="{{ route('admin.products.index', ['status' => 'hidden']) }}"
                        data-filter-tab="hidden"
                        @if ($statusFilter === 'hidden') aria-current="page" @endif
                    >
                        <span>Đã ẩn</span>
                        <span class="filter-count">{{ $counts['hidden'] }}</span>
                    </a>
                </nav>
            </div>

            @if ($products->isEmpty())
                <div class="empty-state" data-server-empty>
                    @if ($counts['all'] === 0)
                        <h2 data-empty-heading>Chưa có sản phẩm nào</h2>
                        <p class="muted" data-empty-description>Thêm sản phẩm đầu tiên để hiển thị và quản lý trên gian hàng.</p>
                        <a class="button" href="{{ $createUrl }}" data-open-create>Thêm sản phẩm</a>
                    @else
                        <h2 data-empty-heading>Không có sản phẩm phù hợp</h2>
                        <p class="muted" data-empty-description>Chưa có sản phẩm nào ở trạng thái {{ $statusFilter === 'active' ? 'Đang bán' : 'Đã ẩn' }}.</p>
                        <a class="button button-outline" href="{{ route('admin.products.index') }}" data-filter-reset>Xem tất cả sản phẩm</a>
                    @endif
                </div>
            @else
                <div class="table-scroll" data-products-table>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th scope="col">Mã hàng</th>
                                <th scope="col">Tên sản phẩm</th>
                                <th scope="col" class="col-num">Đơn giá</th>
                                <th scope="col">Trạng thái</th>
                                <th scope="col" class="col-actions">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($products as $product)
                                @php
                                    $editUrl = \Illuminate\Support\Facades\Route::has('admin.products.edit')
                                        ? route('admin.products.edit', $product)
                                        : url('/admin/products/'.$product->id.'/edit');
                                    $hideUrl = \Illuminate\Support\Facades\Route::has('admin.products.hide')
                                        ? route('admin.products.hide', $product)
                                        : url('/admin/products/'.$product->id.'/hide');
                                    $unhideUrl = \Illuminate\Support\Facades\Route::has('admin.products.unhide')
                                        ? route('admin.products.unhide', $product)
                                        : url('/admin/products/'.$product->id.'/unhide');
                                    $destroyUrl = \Illuminate\Support\Facades\Route::has('admin.products.destroy')
                                        ? route('admin.products.destroy', $product)
                                        : url('/admin/products/'.$product->id);
                                @endphp
                                <tr
                                    @class(['row-hidden' => ! $product->is_active])
                                    data-product-status="{{ $product->is_active ? 'active' : 'hidden' }}"
                                >
                                    <td class="col-code">
                                        <span class="stock-code">{{ $product->stock_code }}</span>
                                    </td>
                                    <td class="col-name">
                                        <strong>{{ $product->name }}</strong>
                                    </td>
                                    <td class="col-num">{{ $product->formattedUnitPrice() }}</td>
                                    <td class="col-status">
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
                                                href="{{ $editUrl }}"
                                                aria-label="Sửa {{ $product->name }}"
                                                data-open-edit
                                                data-product-id="{{ $product->id }}"
                                                data-update-action="{{ route('admin.products.update', $product) }}"
                                                data-stock-code="{{ $product->stock_code }}"
                                                data-name="{{ $product->name }}"
                                                data-unit-price="{{ $product->editableUnitPrice() }}"
                                            >Sửa</a>
                                            @if ($product->is_active)
                                                <form class="inline-action" method="POST" action="{{ $hideUrl }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button class="button button-outline button-sm" type="submit" aria-label="Ẩn {{ $product->name }}">Ẩn</button>
                                                </form>
                                            @else
                                                <form class="inline-action" method="POST" action="{{ $unhideUrl }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button class="button button-outline button-sm" type="submit" aria-label="Bỏ ẩn {{ $product->name }}">Bỏ ẩn</button>
                                                </form>
                                            @endif
                                            <form class="inline-action" method="POST" action="{{ $destroyUrl }}" data-delete-form>
                                                @csrf
                                                @method('DELETE')
                                                <button
                                                    class="button button-outline button-sm button-danger-outline"
                                                    type="submit"
                                                    aria-label="Xóa {{ $product->name }}"
                                                    data-delete-trigger
                                                    data-product-name="{{ $product->name }}"
                                                    data-product-code="{{ $product->stock_code }}"
                                                >Xóa</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="empty-state" data-filter-empty hidden>
                    <h2>Không có sản phẩm phù hợp</h2>
                    <p class="muted" data-filter-empty-message>Chưa có sản phẩm nào ở trạng thái này.</p>
                    <a class="button button-outline" href="{{ route('admin.products.index') }}" data-filter-reset>Xem tất cả sản phẩm</a>
                </div>

                @if ($products->hasPages())
                    <nav class="table-pagination" aria-label="Phân trang sản phẩm">
                        <p class="muted pagination-summary">
                            Hiển thị {{ $products->firstItem() }}–{{ $products->lastItem() }} / {{ $products->total() }} sản phẩm
                        </p>
                        <div class="pagination-controls">
                            @if ($products->onFirstPage())
                                <span class="button button-outline button-sm button-disabled" aria-disabled="true">Trang trước</span>
                            @else
                                <a class="button button-outline button-sm" href="{{ $products->previousPageUrl() }}" rel="prev" data-pagination-link>Trang trước</a>
                            @endif

                            <span class="pagination-page">Trang {{ $products->currentPage() }} / {{ $products->lastPage() }}</span>

                            @if ($products->hasMorePages())
                                <a class="button button-outline button-sm" href="{{ $products->nextPageUrl() }}" rel="next" data-pagination-link>Trang sau</a>
                            @else
                                <span class="button button-outline button-sm button-disabled" aria-disabled="true">Trang sau</span>
                            @endif
                        </div>
                    </nav>
                @endif
            @endif
        </section>

        @include('admin.products._drawer', [
            'drawerMode' => $drawerMode ?? null,
            'drawerProduct' => $drawerProduct ?? null,
            'stallGroups' => $stallGroups ?? \App\Models\Product::stallGroupsFromDatabase(),
        ])

        <div class="drawer-backdrop" data-delete-modal hidden>
            <div class="drawer-scrim" data-delete-cancel></div>
            <div
                class="drawer-panel confirm-panel"
                role="alertdialog"
                aria-modal="true"
                aria-labelledby="delete-modal-title"
                aria-describedby="delete-modal-message"
            >
                <div class="drawer-head">
                    <div>
                        <p class="drawer-eyebrow drawer-eyebrow-danger">Xác nhận xóa</p>
                        <h2 id="delete-modal-title">Xóa sản phẩm này?</h2>
                    </div>
                    <button class="drawer-close" type="button" aria-label="Đóng hộp thoại" data-delete-cancel>
                        <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M18 6 6 18"/>
                            <path d="m6 6 12 12"/>
                        </svg>
                    </button>
                </div>
                <div class="drawer-body">
                    <p id="delete-modal-message" class="confirm-message" data-delete-message>
                        Bạn có chắc muốn xóa vĩnh viễn sản phẩm này? Thao tác không thể hoàn tác.
                    </p>
                    <p class="muted confirm-hint">
                        Nếu chỉ muốn ngừng bán nhưng vẫn giữ lại lịch sử hóa đơn cũ, hãy dùng nút <strong>Ẩn</strong> thay vì xóa.
                    </p>
                    <div class="form-actions">
                        <button class="button button-danger" type="button" data-delete-confirm>Xóa sản phẩm</button>
                        <button class="button button-outline" type="button" data-delete-cancel>Hủy</button>
                    </div>
                </div>
            </div>
        </div>
    </x-admin-shell>
@endsection
