@extends('layouts.owner')

@section('title', 'Quản lý danh mục')

@push('scripts')
    <link rel="stylesheet" href="{{ asset('admin-records.css') }}?v={{ filemtime(public_path('admin-records.css')) }}">
@endpush

@section('content')
    @php
        $search = $search ?? '';
        $hasActiveFilters = $search !== '';
    @endphp

    <x-admin-shell :category-count="$totalCount">
        <section aria-label="Danh sách danh mục">
            <div class="admin-header products-heading">
                <h1>Danh mục</h1>
                <a class="button" data-editor href="{{ route('admin.categories.create') }}">
                    <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 5v14"/>
                        <path d="M5 12h14"/>
                    </svg>
                    Thêm danh mục
                </a>
            </div>

            <x-admin-data-table
                id="categories-table"
                :search-action="route('admin.categories.index')"
                :search-value="$search"
                search-placeholder="Tìm mã hoặc tên danh mục..."
                search-input-id="category-search"
                search-label="Tìm mã hoặc tên danh mục"
                :reset-url="route('admin.categories.index')"
                :has-server-filters="$hasActiveFilters"
                :empty="$categories->isEmpty()"
            >
                <x-slot:tabs>
                    <p class="muted" style="margin:0;">Tổng cộng <strong>{{ number_format($totalCount, 0, ',', '.') }}</strong> danh mục</p>
                </x-slot:tabs>

                <x-slot:emptyState>
                    <div class="empty-state">
                        @if ($totalCount === 0)
                            <h2>Chưa có danh mục nào</h2>
                            <a class="button" data-editor href="{{ route('admin.categories.create') }}">Thêm danh mục</a>
                        @else
                            <h2>Không tìm thấy danh mục phù hợp</h2>
                            <p class="muted">Không có danh mục nào khớp với "{{ $search }}".</p>
                            <a class="button button-outline" href="{{ route('admin.categories.index') }}">Xem tất cả</a>
                        @endif
                    </div>
                </x-slot:emptyState>

                <x-slot:head>
                    <th scope="col">Ảnh</th>
                    <th scope="col">Mã danh mục</th>
                    <th scope="col">Tên danh mục</th>
                    <th scope="col" class="col-num">Số sản phẩm</th>
                    <th scope="col" class="col-actions">Thao tác</th>
                </x-slot:head>

                <x-slot:body>
                    @foreach ($categories as $category)
                        <tr>
                            <td>
                                @if (is_string($category->image_url) && $category->image_url !== '')
                                    <img class="cat-thumb" src="{{ $category->image_url }}" alt="{{ $category->name }}" width="40" height="40" loading="lazy">
                                @else
                                    <span class="cat-thumb cat-thumb-empty" aria-label="Chưa có ảnh">—</span>
                                @endif
                            </td>
                            <td class="col-code">
                                <span class="stock-code">{{ $category->code }}</span>
                            </td>
                            <td class="col-name">
                                <strong>{{ $category->name }}</strong>
                            </td>
                            <td class="col-num">{{ number_format($category->products_count, 0, ',', '.') }}</td>
                            <td class="col-actions">
                                <div class="row-actions">
                                    <a
                                        class="adt-row-icon-btn adt-row-edit"
                                        data-editor
                                        href="{{ route('admin.categories.edit', $category) }}"
                                        title="Sửa {{ $category->name }}"
                                        aria-label="Sửa {{ $category->name }}"
                                    >
                                        <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M12 20h9"/>
                                            <path d="M16.5 3.5a2.12 2.12 0 1 1 3 3L7 19l-4 1 1-4Z"/>
                                        </svg>
                                    </a>
                                    <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" onsubmit="return confirm('Xóa danh mục này? Các sản phẩm thuộc danh mục sẽ chuyển về chưa phân loại.');">
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            class="adt-row-icon-btn adt-row-hide"
                                            type="submit"
                                            title="Xóa {{ $category->name }}"
                                            aria-label="Xóa {{ $category->name }}"
                                        >
                                            <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M3 6h18"/>
                                                <path d="M8 6V4h8v2"/>
                                                <path d="M19 6l-1 14H6L5 6"/>
                                            </svg>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </x-slot:body>
            </x-admin-data-table>

            <x-pagination :paginator="$categories" label="Phân trang danh mục" unit="danh mục" />
        </section>
    </x-admin-shell>
@endsection
