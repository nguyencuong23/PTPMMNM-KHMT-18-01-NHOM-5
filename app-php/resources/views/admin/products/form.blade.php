@extends('layouts.owner')

@php
    $isEditing = isset($product);
    $hasOldInput = $replayProductForm && session()->hasOldInput();
    $errors = $replayProductForm ? $errors : new \Illuminate\Support\ViewErrorBag;
    $stockCodeValue = $hasOldInput ? old('stock_code') : null;
    $nameValue = $hasOldInput ? old('name') : ($product?->name ?? null);
    $categoryIdValue = $hasOldInput ? old('category_id') : ($product?->category_id ?? null);
    $imageUrlValue = $hasOldInput ? old('image_url') : ($product?->image_url ?? null);
    $unitPriceValue = $hasOldInput ? old('unit_price') : ($product?->unit_price ?? null);
    $focusField = collect($isEditing ? ['name', 'category_id', 'image', 'image_url', 'unit_price'] : ['stock_code', 'name', 'category_id', 'image', 'image_url', 'unit_price'])
        ->first(fn (string $field): bool => $errors->has($field));
    $categories = $categories ?? collect();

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
                    enctype="multipart/form-data"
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

                    @php
                        $selectedCategory = $categories->first(fn ($c): bool => (string) $c->id === (string) $categoryIdValue);
                        $selectedCategoryLabel = $selectedCategory ? $selectedCategory->code.' — '.$selectedCategory->name : '-- Chưa phân loại --';
                    @endphp
                    <div class="field" data-category-picker>
                        <label for="category_id_trigger">Danh mục</label>
                        <input type="hidden" id="category_id" name="category_id" value="{{ $categoryIdValue ?? '' }}" data-category-value>
                        <div class="cat-select">
                            <button type="button" id="category_id_trigger" class="cat-select-trigger"
                                aria-haspopup="listbox" aria-expanded="false"
                                @if ($errors->has('category_id')) aria-invalid="true" aria-describedby="category_id-error" @endif
                                @if ($focusField === 'category_id') autofocus @endif
                                data-category-trigger>
                                <span data-category-label>{{ $selectedCategoryLabel }}</span>
                                <svg class="cat-select-chevron" aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="m6 9 6 6 6-6"/>
                                </svg>
                            </button>
                            <div class="cat-select-menu" data-category-menu hidden>
                                <div class="cat-select-search-wrap">
                                    <input type="search" class="cat-select-search" autocomplete="off"
                                        placeholder="Tìm mã hoặc tên danh mục..."
                                        aria-label="Tìm mã hoặc tên danh mục"
                                        data-category-search>
                                </div>
                                <ul class="cat-select-list" role="listbox" aria-label="Danh sách danh mục" data-category-list>
                                    <li role="option" class="cat-select-option"
                                        data-category-option
                                        data-value=""
                                        data-label="-- Chưa phân loại --"
                                        data-search=""
                                        aria-selected="{{ $selectedCategory ? 'false' : 'true' }}">
                                        <span>-- Chưa phân loại --</span>
                                        <span class="cat-select-check" aria-hidden="true">✓</span>
                                    </li>
                                    @foreach ($categories as $category)
                                        @php
                                            $catLabel = $category->code.' — '.$category->name;
                                            $isSelected = (string) $categoryIdValue === (string) $category->id;
                                        @endphp
                                        <li role="option" class="cat-select-option"
                                            data-category-option
                                            data-value="{{ $category->id }}"
                                            data-label="{{ $catLabel }}"
                                            data-search="{{ mb_strtolower($category->code.' '.$category->name, 'UTF-8') }}"
                                            aria-selected="{{ $isSelected ? 'true' : 'false' }}">
                                            <span>{{ $catLabel }}</span>
                                            <span class="cat-select-check" aria-hidden="true">✓</span>
                                        </li>
                                    @endforeach
                                </ul>
                                <p class="cat-select-empty" data-category-empty hidden>Không tìm thấy danh mục phù hợp.</p>
                            </div>
                        </div>
                        @error('category_id')
                            <small class="error" id="category_id-error" role="alert">{{ $message }}</small>
                        @enderror
                    </div>

                    <div class="field">
                        <label for="image">Ảnh sản phẩm (tải lên Cloudinary)</label>
                        <div class="field-control">
                            <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp"
                                @if ($errors->has('image')) aria-invalid="true" @endif
                                aria-describedby="{{ trim('image-hint '.($errors->has('image') ? 'image-error' : '')) }}"
                                @if ($focusField === 'image') autofocus @endif>
                        </div>
                        <small id="image-hint">Tùy chọn. JPG, PNG hoặc WebP, tối đa 5 MB. Nếu chọn ảnh mới sẽ tự ghi vào URL ảnh.</small>
                        @error('image')
                            <small class="error" id="image-error" role="alert">{{ $message }}</small>
                        @enderror
                    </div>

                    <div class="field">
                        <label for="image_url">URL ảnh</label>
                        <div class="field-control">
                            <input id="image_url" name="image_url" type="text" autocomplete="off" maxlength="2048"
                                @if (is_string($imageUrlValue)) value="{{ $imageUrlValue }}" @endif
                                @if ($errors->has('image_url')) aria-invalid="true" @endif
                                aria-describedby="{{ trim('image_url-hint '.($errors->has('image_url') ? 'image_url-error' : '')) }}"
                                @if ($focusField === 'image_url') autofocus @endif>
                        </div>
                        <small id="image_url-hint">Tùy chọn. Dùng URL http/https hoặc đường dẫn nội bộ (ví dụ: images/products/mug.jpg).</small>
                        @error('image_url')
                            <small class="error" id="image_url-error" role="alert">{{ $message }}</small>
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
