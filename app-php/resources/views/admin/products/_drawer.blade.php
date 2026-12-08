@php
    $isOpen = ($drawerMode ?? null) !== null;
    $isEditing = ($drawerMode ?? null) === 'edit' && ($drawerProduct ?? null) !== null;
@endphp

<div
    class="drawer-backdrop"
    data-product-drawer
    @if (! $isOpen) hidden @endif
>
    <div class="drawer-scrim" data-drawer-close></div>
    <aside
        class="drawer-panel"
        role="dialog"
        aria-modal="true"
        aria-labelledby="product-drawer-title"
        tabindex="-1"
        data-drawer-dialog
    >
        <div class="drawer-head">
            <div>
                <p class="drawer-eyebrow" data-drawer-eyebrow>{{ $isEditing ? 'Chỉnh sửa thông tin' : 'Sản phẩm mới' }}</p>
                <h2 id="product-drawer-title" data-drawer-title>{{ $isEditing ? 'Sửa sản phẩm' : 'Thêm sản phẩm' }}</h2>
                <p class="muted drawer-subtitle" data-drawer-subtitle>
                    {{ $isEditing
                        ? 'Cập nhật tên và đơn giá. Mã hàng giữ cố định sau khi tạo.'
                        : 'Chọn gian hàng để tự cấp mã, sau đó nhập tên và đơn giá. Sản phẩm mới mặc định Đang bán.' }}
                </p>
            </div>
            <button class="drawer-close" type="button" aria-label="Đóng biểu mẫu" data-drawer-close>
                <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M18 6 6 18"/>
                    <path d="m6 6 12 12"/>
                </svg>
            </button>
        </div>

        <div class="drawer-body">
            @include('admin.products._form', [
                'product' => $isEditing ? $drawerProduct : null,
                'stallGroups' => $stallGroups ?? \App\Models\Product::stallGroupsFromDatabase(),
                'inDrawer' => true,
            ])
        </div>
    </aside>
</div>
