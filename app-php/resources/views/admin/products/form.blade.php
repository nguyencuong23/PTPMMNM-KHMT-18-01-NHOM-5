@extends('layouts.owner')

@php
    $isEditing = isset($product);
    $hasOldInput = $replayProductForm && session()->hasOldInput();
    $errors = $replayProductForm ? $errors : new \Illuminate\Support\ViewErrorBag;
    $stockCodeValue = $hasOldInput ? old('stock_code') : null;
    $nameValue = $hasOldInput ? old('name') : ($product?->name ?? null);
    $unitPriceValue = $hasOldInput ? old('unit_price') : ($product?->unit_price ?? null);
    $focusField = collect($isEditing ? ['name', 'unit_price', 'stock_quantity'] : ['stock_code', 'name', 'unit_price', 'stock_quantity'])
        ->first(fn (string $field): bool => $errors->has($field));

    $returnParams = $returnParams ?? [];
@endphp

@section('title', $isEditing ? 'Sửa sản phẩm' : 'Thêm sản phẩm')

@section('content')
    <x-admin-shell>
        <section class="product-editor">
            <div class="auth-panel">
                <h1>{{ $isEditing ? 'Sửa sản phẩm' : 'Thêm sản phẩm' }}</h1>

                <form class="auth-form" method="POST"
                    action="{{ $isEditing ? route('admin.products.update', $product) : route('admin.products.store') }}"
                    novalidate>
                    @csrf
                    @if ($isEditing)
                        @method('PUT')
                        @if (isset($returnParams['status']))
                            <input type="hidden" name="return_status" value="{{ $returnParams['status'] }}">
                        @endif
                        @if (isset($returnParams['q']))
                            <input type="hidden" name="return_q" value="{{ $returnParams['q'] }}">
                        @endif
                        @if (isset($returnParams['page']))
                            <input type="hidden" name="return_page" value="{{ $returnParams['page'] }}">
                        @endif
                    @endif

                    @if ($isEditing)
                        <div class="field">
                            <span class="field-label" id="stock_code-label">Mã hàng</span>
                            <p class="field-static" aria-labelledby="stock_code-label">{{ $product->stock_code }}</p>
                        </div>
                    @else
                        <div class="field">
                            <label for="stock_code">Mã hàng</label>
                            <div class="field-control">
                                <input id="stock_code" name="stock_code" type="text" autocomplete="off"
                                    autocapitalize="characters" maxlength="32"
                                    @if (is_string($stockCodeValue)) value="{{ $stockCodeValue }}" @endif
                                    @if ($errors->has('stock_code')) aria-invalid="true" @endif
                                    aria-describedby="{{ trim('stock_code-hint '.($errors->has('stock_code') ? 'stock_code-error' : '')) }}"
                                    @if ($focusField === 'stock_code') autofocus @endif
                                    required>
                            </div>
                            <small id="stock_code-hint">Tối đa 32 ký tự, dùng chữ cái, chữ số, dấu gạch ngang hoặc gạch dưới.</small>
                            @error('stock_code')
                                <small class="error" id="stock_code-error" role="alert">{{ $message }}</small>
                            @enderror
                        </div>
                    @endif

                    <div class="field">
                        <label for="name">Tên sản phẩm</label>
                        <div class="field-control">
                            <input id="name" name="name" type="text" autocomplete="off" maxlength="255"
                                @if (is_string($nameValue)) value="{{ $nameValue }}" @endif
                                @if ($errors->has('name')) aria-invalid="true" @endif
                                @if ($errors->has('name')) aria-describedby="name-error" @endif
                                @if ($focusField === 'name') autofocus @endif
                                required>
                        </div>
                        @error('name')
                            <small class="error" id="name-error" role="alert">{{ $message }}</small>
                        @enderror
                    </div>

                    <div class="field">
                        <label for="unit_price">Đơn giá</label>
                        <div class="field-control">
                            <input id="unit_price" name="unit_price" type="text" inputmode="decimal" autocomplete="off"
                                @if (is_string($unitPriceValue)) value="{{ $unitPriceValue }}" @endif
                                @if ($errors->has('unit_price')) aria-invalid="true" @endif
                                aria-describedby="{{ trim('unit_price-hint '.($errors->has('unit_price') ? 'unit_price-error' : '')) }}"
                                @if ($focusField === 'unit_price') autofocus @endif
                                required>
                        </div>
                        <small id="unit_price-hint">Lớn hơn 0, tối đa 2 chữ số thập phân (dùng dấu chấm).</small>
                        @error('unit_price')
                            <small class="error" id="unit_price-error" role="alert">{{ $message }}</small>
                        @enderror
                    </div>

                    <div class="field">
                        <label for="stock_quantity">Số lượng tồn kho</label>
                        <div class="field-control">
                            <input id="stock_quantity" name="stock_quantity" type="number" inputmode="numeric" min="0" max="4294967295" required
                                value="{{ $hasOldInput ? old('stock_quantity') : ($product?->stock_quantity ?? 0) }}"
                                @error('stock_quantity') aria-invalid="true" aria-describedby="stock_quantity-error" @enderror
                                @if ($focusField === 'stock_quantity') autofocus @endif>
                        </div>
                        @error('stock_quantity')
                            <small class="error" id="stock_quantity-error" role="alert">{{ $message }}</small>
                        @enderror
                    </div>

                    <button class="button" type="submit">{{ $isEditing ? 'Lưu thay đổi' : 'Thêm sản phẩm' }}</button>
                </form>

                <p class="auth-switch"><a href="{{ route('admin.products.index', $returnParams) }}">Quay lại danh sách sản phẩm</a></p>
            </div>
        </section>
    </x-admin-shell>

    <script>
        (() => {
            const codeInput = document.getElementById('stock_code');
            if (codeInput) {
                codeInput.addEventListener('input', () => {
                    const upper = codeInput.value.toUpperCase();
                    if (upper !== codeInput.value) codeInput.value = upper;
                });
            }
        })();
    </script>
@endsection
