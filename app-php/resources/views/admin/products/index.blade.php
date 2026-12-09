@extends('layouts.owner')

@section('title', 'Quản lý sản phẩm')

@section('content')
    <div class="wrap admin">
        <div class="admin-header">
            <div>
                <h1>Sản phẩm</h1>
                <p class="muted">Danh sách mặt hàng trong cửa hàng.</p>
            </div>
            <a class="button" href="{{ route('admin.products.create') }}">Thêm sản phẩm</a>
        </div>

        <section class="admin-panel">
            @if ($products->isEmpty())
                <p class="muted">Chưa có sản phẩm nào.</p>
            @else
                <div class="table-wrap">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th scope="col">Mã hàng</th>
                                <th scope="col">Tên sản phẩm</th>
                                <th scope="col">Đơn giá</th>
                                <th scope="col">Trạng thái</th>
                                <th scope="col">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($products as $product)
                                <tr>
                                    <td>{{ $product->stock_code }}</td>
                                    <td>{{ $product->name }}</td>
                                    <td class="price">{{ $product->unit_price }}</td>
                                    <td>{{ $product->is_active ? 'Đang bán' : 'Đã ẩn' }}</td>
                                    <td><a href="{{ route('admin.products.edit', $product) }}">Sửa</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
@endsection
