@php
    $isEditing = ($product ?? null) !== null;
    $inDrawer = (bool) ($inDrawer ?? false);
    $idPrefix = $inDrawer ? 'drawer_' : '';
    $stallGroups = $stallGroups ?? \App\Models\Product::stallGroupsFromDatabase();
    $nextCodesMap = [];
    foreach ($stallGroups as $prefix => $group) {
        $nextCodesMap[$prefix] = $group['next_code'];
    }
    $defaultStall = array_key_first($stallGroups) ?? '__new__';
    $selectedStall = old('stall', $defaultStall);
    if ($selectedStall !== '__new__' && ! array_key_exists((string) $selectedStall, $stallGroups)) {
        $selectedStall = $defaultStall;
    }
    $isNewStallSelected = ! $isEditing && $selectedStall === '__new__';
    $oldNewStall = strtoupper(trim((string) old('new_stall', '')));
    if ($isEditing) {
        $previewCode = $product->stock_code;
    } elseif ($isNewStallSelected) {
        $previewCode = $oldNewStall !== ''
            ? ($nextCodesMap[$oldNewStall] ?? $oldNewStall.'-01')
            : 'NHOM-01';
    } else {
        $previewCode = $nextCodesMap[$selectedStall] ?? $selectedStall.'-01';
    }
    $action = $isEditing
        ? route('admin.products.update', $product)
        : route('admin.products.store');
    $stallErrorId = $idPrefix.'stall-error';
    $stallHintId = $idPrefix.'stall-hint';
    $newStallErrorId = $idPrefix.'new_stall-error';
    $newStallHintId = $idPrefix.'new_stall-hint';
    $nameErrorId = $idPrefix.'name-error';
    $unitPriceErrorId = $idPrefix.'unit_price-error';
    $unitPriceHintId = $idPrefix.'unit_price-hint';
@endphp

<form
    class="product-form"
    method="POST"
    action="{{ $action }}"
    novalidate
    data-product-form
    data-store-action="{{ route('admin.products.store') }}"
    data-default-stall="{{ $defaultStall }}"
    data-next-codes="{{ json_encode($nextCodesMap, JSON_UNESCAPED_UNICODE) }}"
>
    @csrf

    @if ($inDrawer)
        <input type="hidden" name="_method" value="PUT" data-form-method @disabled(! $isEditing)>
        <input type="hidden" name="_form_mode" value="{{ $isEditing ? 'edit' : 'create' }}" data-form-mode>
        <input type="hidden" name="_editing_product_id" value="{{ $product?->id ?? '' }}" data-editing-product-id>
    @elseif ($isEditing)
        @method('PUT')
    @endif

    @if ($inDrawer || ! $isEditing)
        <div class="field" data-stall-group @if ($isEditing) hidden @endif>
            <label for="{{ $idPrefix }}stall">Gian hàng / Nhóm mã</label>
            <div class="field-control">
                <select
                    id="{{ $idPrefix }}stall"
                    name="stall"
                    data-stall-select
                    @disabled($isEditing)
                    @if (! $isEditing && $errors->has('stall')) aria-invalid="true" @endif
                    aria-describedby="{{ trim($stallHintId.(! $isEditing && $errors->has('stall') ? ' '.$stallErrorId : '')) }}"
                    required
                >
                    @foreach ($stallGroups as $prefix => $group)
                        <option value="{{ $prefix }}" @selected($selectedStall === $prefix)>
                            {{ $prefix }} — {{ \Illuminate\Support\Str::limit($group['sample_name'], 30) }} (tiếp theo: {{ $group['next_code'] }})
                        </option>
                    @endforeach
                    <option value="__new__" @selected($selectedStall === '__new__')>+ Tạo nhóm mã mới...</option>
                </select>
            </div>
            <small id="{{ $stallHintId }}">Chỉ lấy các nhóm mã thực tế đang có trên database và tự cộng dồn số thứ tự.</small>
            @if (! $isEditing)
                @error('stall')
                    <small class="error" id="{{ $stallErrorId }}" role="alert" data-field-error>{{ $message }}</small>
                @enderror
            @endif
        </div>

        <div class="field" data-new-stall-group @if (! $isNewStallSelected) hidden @endif>
            <label for="{{ $idPrefix }}new_stall">Tiền tố nhóm mã mới</label>
            <div class="field-control">
                <input
                    id="{{ $idPrefix }}new_stall"
                    name="new_stall"
                    type="text"
                    maxlength="16"
                    autocomplete="off"
                    placeholder="Ví dụ: KM, DG"
                    value="{{ $isNewStallSelected ? old('new_stall') : '' }}"
                    data-new-stall-input
                    @disabled(! $isNewStallSelected)
                    @if ($isNewStallSelected && $errors->has('new_stall')) aria-invalid="true" @endif
                    aria-describedby="{{ trim($newStallHintId.($isNewStallSelected && $errors->has('new_stall') ? ' '.$newStallErrorId : '')) }}"
                >
            </div>
            <small id="{{ $newStallHintId }}">Nhập chữ cái/số làm tiền tố gian hàng mới; hệ thống tự ghép số thứ tự (-01, -02...).</small>
            @if ($isNewStallSelected)
                @error('new_stall')
                    <small class="error" id="{{ $newStallErrorId }}" role="alert" data-field-error>{{ $message }}</small>
                @enderror
            @endif
        </div>
    @endif

    <div class="field" data-stock-code-readonly>
        <span class="field-label" id="{{ $idPrefix }}stock_code_label">Mã hàng</span>
        <div class="field-static" aria-labelledby="{{ $idPrefix }}stock_code_label" data-stock-code-display>
            <span class="stock-code" data-stock-code-text>{{ $previewCode }}</span>
            <span class="field-static-note" data-stock-code-badge>{{ $isEditing ? 'Chỉ xem' : 'Tự động cộng dồn' }}</span>
        </div>
        <small data-stock-code-note>
            {{ $isEditing
                ? 'Mã hàng cố định sau khi tạo. Chủ cửa hàng chỉ chỉnh sửa tên và đơn giá.'
                : 'Mã hàng tự động cộng dồn từ dữ liệu database, không thể gõ thủ công.' }}
        </small>
    </div>

    <div class="field">
        <label for="{{ $idPrefix }}name">Tên sản phẩm</label>
        <div class="field-control">
            <input
                id="{{ $idPrefix }}name"
                name="name"
                type="text"
                maxlength="255"
                autocomplete="off"
                placeholder="Ví dụ: Bàn chải đánh răng lông mềm"
                value="{{ old('name', $product?->name) }}"
                data-name-input
                @if ($errors->has('name')) aria-invalid="true" @endif
                @if ($errors->has('name')) aria-describedby="{{ $nameErrorId }}" @endif
                required
            >
        </div>
        @error('name')
            <small class="error" id="{{ $nameErrorId }}" role="alert" data-field-error>{{ $message }}</small>
        @enderror
    </div>

    <div class="field">
        <label for="{{ $idPrefix }}unit_price">Đơn giá</label>
        <div class="field-control">
            <input
                id="{{ $idPrefix }}unit_price"
                name="unit_price"
                type="text"
                inputmode="decimal"
                autocomplete="off"
                placeholder="Ví dụ: 25000 hoặc 25000.50"
                value="{{ old('unit_price', $product?->editableUnitPrice()) }}"
                data-unit-price-input
                @if ($errors->has('unit_price')) aria-invalid="true" @endif
                aria-describedby="{{ trim($unitPriceHintId.($errors->has('unit_price') ? ' '.$unitPriceErrorId : '')) }}"
                required
            >
        </div>
        <small id="{{ $unitPriceHintId }}">Nhập số lớn hơn 0, tối đa 2 chữ số thập phân (dùng dấu chấm).</small>
        @error('unit_price')
            <small class="error" id="{{ $unitPriceErrorId }}" role="alert" data-field-error>{{ $message }}</small>
        @enderror
    </div>

    <div class="form-actions">
        <button class="button" type="submit" data-form-submit>
            {{ $isEditing ? 'Lưu thay đổi' : 'Thêm sản phẩm' }}
        </button>
        @if ($inDrawer)
            <button class="button button-outline" type="button" data-drawer-close>Hủy</button>
        @else
            <a class="button button-outline" href="{{ route('admin.products.index') }}">Quay lại danh sách</a>
        @endif
    </div>
</form>
