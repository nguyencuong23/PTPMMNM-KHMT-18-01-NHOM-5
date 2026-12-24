@extends('layouts.owner')

@php
    $isEditing = isset($category);
    $hasOldInput = $replayCategoryForm && session()->hasOldInput();
    $errors = $replayCategoryForm ? $errors : new \Illuminate\Support\ViewErrorBag;
    $codeValue = $hasOldInput ? old('code') : ($category?->code ?? null);
    $nameValue = $hasOldInput ? old('name') : ($category?->name ?? null);
    $imageUrlValue = $hasOldInput ? old('image_url') : ($category?->image_url ?? null);
    $focusField = collect(['code', 'name', 'image', 'image_url'])
        ->first(fn (string $field): bool => $errors->has($field));
@endphp

@section('title', $isEditing ? 'Sửa danh mục' : 'Thêm danh mục')

@section('content')
    <x-admin-shell>
        <section class="product-editor">
            <div class="auth-panel">
                <h1>{{ $isEditing ? 'Sửa danh mục' : 'Thêm danh mục' }}</h1>

                <form class="auth-form" method="POST"
                    action="{{ $isEditing ? route('admin.categories.update', $category) : route('admin.categories.store') }}"
                    enctype="multipart/form-data"
                    novalidate>
                    @csrf
                    @if ($isEditing)
                        @method('PUT')
                    @endif

                    <div class="field">
                        <label for="code">Mã danh mục</label>
                        <div class="field-control">
                            <input id="code" name="code" type="text" autocomplete="off"
                                autocapitalize="characters" maxlength="32"
                                @if (is_string($codeValue)) value="{{ $codeValue }}" @endif
                                @if ($errors->has('code')) aria-invalid="true" @endif
                                aria-describedby="{{ trim('code-hint '.($errors->has('code') ? 'code-error' : '')) }}"
                                @if ($focusField === 'code') autofocus @endif
                                required>
                        </div>
                        <small id="code-hint">Tối đa 32 ký tự, dùng chữ cái, chữ số, dấu gạch ngang hoặc gạch dưới.</small>
                        @error('code')
                            <small class="error" id="code-error" role="alert">{{ $message }}</small>
                        @enderror
                    </div>

                    <div class="field">
                        <label for="name">Tên danh mục</label>
                        <div class="field-control">
                            <input id="name" name="name" type="text" autocomplete="off" maxlength="100"
                                @if (is_string($nameValue)) value="{{ $nameValue }}" @endif
                                @if ($errors->has('name')) aria-invalid="true" aria-describedby="name-error" @endif
                                @if ($focusField === 'name') autofocus @endif
                                required>
                        </div>
                        @error('name')
                            <small class="error" id="name-error" role="alert">{{ $message }}</small>
                        @enderror
                    </div>

                    @if ($isEditing && is_string($category->image_url) && $category->image_url !== '')
                        <div class="field">
                            <span class="field-label">Ảnh đại diện hiện tại</span>
                            <img class="cat-thumb-preview" src="{{ $category->image_url }}" alt="{{ $category->name }}" width="96" height="96">
                        </div>
                    @endif

                    <div class="field">
                        <label for="image">Ảnh đại diện (tải lên Cloudinary)</label>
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
                        <small id="image_url-hint">Tùy chọn. Dùng URL http/https hoặc đường dẫn nội bộ (ví dụ: images/categories/home.jpg).</small>
                        @error('image_url')
                            <small class="error" id="image_url-error" role="alert">{{ $message }}</small>
                        @enderror
                    </div>

                    <button class="button" type="submit">{{ $isEditing ? 'Lưu thay đổi' : 'Thêm danh mục' }}</button>
                </form>

                <p class="auth-switch"><a href="{{ route('admin.categories.index') }}">Quay lại danh sách danh mục</a></p>
            </div>
        </section>
    </x-admin-shell>
@endsection
