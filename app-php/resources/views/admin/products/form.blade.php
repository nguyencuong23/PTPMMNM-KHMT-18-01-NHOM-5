@extends('layouts.owner')

@php
    $isEditing = $product !== null;
@endphp

@section('title', $isEditing ? 'Sửa sản phẩm' : 'Thêm sản phẩm')

@pushOnce('scripts')
    <script src="{{ asset('admin-products.js') }}?v={{ filemtime(public_path('admin-products.js')) }}" defer></script>
@endPushOnce

@section('content')
    <x-admin-shell :product-count="$totalCount">
        <a class="admin-back" href="{{ route('admin.products.index') }}">
            <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="m15 18-6-6 6-6"/>
            </svg>
            Danh sách sản phẩm
        </a>

        <div class="admin-header">
            <div>
                <p class="admin-eyebrow">Quản lý gian hàng</p>
                <h1>{{ $isEditing ? 'Sửa sản phẩm' : 'Thêm sản phẩm' }}</h1>
                <p class="muted">
                    {{ $isEditing
                        ? 'Cập nhật tên và đơn giá của sản phẩm. Mã hàng được giữ cố định.'
                        : 'Chọn gian hàng để tự cấp mã, sau đó nhập tên và đơn giá. Sản phẩm mới mặc định Đang bán.' }}
                </p>
            </div>
        </div>

        <section class="admin-panel product-form-panel" aria-label="{{ $isEditing ? 'Biểu mẫu sửa sản phẩm' : 'Biểu mẫu thêm sản phẩm' }}">
            @include('admin.products._form', [
                'product' => $product,
                'stallGroups' => $stallGroups ?? \App\Models\Product::stallGroupsFromDatabase(),
                'inDrawer' => false,
            ])
        </section>
    </x-admin-shell>
@endsection
