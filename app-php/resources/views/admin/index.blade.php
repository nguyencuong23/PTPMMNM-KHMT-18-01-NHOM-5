@extends('layouts.owner')

@section('title', 'Quản trị cửa hàng')

@push('scripts')
    <link rel="stylesheet" href="{{ asset('counter.css') }}?v={{ filemtime(public_path('counter.css')) }}">
@endpush

@section('content')
    <x-admin-shell :product-count="$counts['all']" :invoice-count="$invoiceCount ?? null">
        <header class="counter-head">
            <h1>Quản trị cửa hàng</h1>
            <a class="button" data-editor href="{{ route('admin.products.create') }}">
                <svg aria-hidden="true" width="18" height="18" viewBox="0 0 18 18" stroke="currentColor" stroke-width="2">
                    <path d="M9 2v14M2 9h14"/>
                </svg>
                Thêm sản phẩm
            </a>
        </header>

        <div class="counter-search">
            <x-order-lookup :action="route('orders.lookup')" />
            <svg class="printer" aria-hidden="true" viewBox="0 0 260 165" fill="none">
                <g transform="rotate(9 130 90)" stroke="#172657" stroke-width="3" stroke-linejoin="round">
                    <path fill="#93b5fc" d="M39 154V99l26-33h131l24 33v55z"/>
                    <rect x="39" y="99" width="181" height="88" rx="12" fill="#7698e7"/>
                    <path d="M61 119h136" stroke-width="10" stroke-linecap="round"/>
                    <path fill="#ffdf79" d="M75 119Q48 73 79 9l10 7 10-7 10 7 10-7 10 7 10-7 10 7 10-7 10 7 10-7 10 7 10-7q-31 64-4 110z"/>
                    <path d="M91 39h52M86 54h36m25 0h15M84 65h44m17 0h15" stroke-linecap="round"/>
                    <path d="M86 81v20m7-20v20m14-20v20m6-20v20m17-20v20m13-20v20m6-20v20m13-20v20M100 81v20m22-20v20m15-20v20m19-20v20" stroke-width="4"/>
                    <circle cx="62" cy="141" r="5" fill="#ffdf79"/>
                </g>
            </svg>
        </div>

        <section class="inventory" aria-labelledby="recent">
            <div class="stock">
                @foreach (['all' => 'Tổng sản phẩm', 'active' => 'Đang bán', 'hidden' => 'Đã ẩn'] as $status => $label)
                    <a href="{{ route('admin.products.index', $status === 'all' ? [] : ['status' => $status]) }}">
                        {{ $label }} <strong>{{ $counts[$status] }}</strong>
                    </a>
                @endforeach
            </div>
            <div class="counter-head">
                <h2 id="recent">Sản phẩm mới cập nhật</h2>
                <a href="{{ route('admin.products.index') }}">Quản lý sản phẩm</a>
            </div>
            @if ($recentProducts->isEmpty())
                <div class="empty-state">
                    <p>Chưa có sản phẩm nào</p>
                    <a data-editor href="{{ route('admin.products.create') }}">Thêm sản phẩm</a>
                </div>
            @else
                <table>
                    <thead>
                        <tr>
                            <th scope="col">Tên sản phẩm</th>
                            <th scope="col">Mã hàng</th>
                            <th scope="col">Đơn giá</th>
                            <th scope="col">Trạng thái</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recentProducts as $product)
                            <tr>
                                <th scope="row">{{ $product->name }}</th>
                                <td>{{ $product->stock_code }}</td>
                                <td>{{ $product->formattedUnitPrice() }}</td>
                                <td><span @class(['selling' => $product->is_active])>{{ $product->statusLabel() }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </section>
    </x-admin-shell>
@endsection
