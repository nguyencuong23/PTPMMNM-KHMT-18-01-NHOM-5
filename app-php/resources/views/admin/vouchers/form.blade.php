@extends('layouts.owner')

@php
    $isEditing = isset($voucher);
    $formatDatetime = static function ($value): string {
        if (! $value) {
            return '';
        }

        return \Illuminate\Support\Carbon::parse($value)->timezone('Asia/Ho_Chi_Minh')->format('Y-m-d\TH:i');
    };
    $formatNumber = static function ($value): string {
        if ($value === null || $value === '') {
            return '';
        }
        $num = (float) $value;

        return floor($num) === $num ? (string) (int) $num : rtrim(rtrim(number_format($num, 2, '.', ''), '0'), '.');
    };

    $typeValue = old('type', $voucher?->type ?? \App\Models\Voucher::TYPE_PERCENT);
    $codeValue = old('code', $voucher?->code ?? '');
    $nameValue = old('name', $voucher?->name ?? '');
    $descValue = old('description', $voucher?->description ?? '');
    $valueInput = old('value', $isEditing ? $formatNumber($voucher->value) : '');
    $maxDiscountValue = old('max_discount', $isEditing ? $formatNumber($voucher->max_discount) : '');
    $minOrderValue = old('min_order_amount', $isEditing ? $formatNumber($voucher->min_order_amount) : '0');
    $usageLimitValue = old('usage_limit', $voucher?->usage_limit ?? '');
    $perUserLimitValue = old('per_user_limit', $isEditing ? ($voucher->per_user_limit ?? '') : '1');
    $startsAtValue = old('starts_at', $isEditing ? $formatDatetime($voucher->starts_at) : '');
    $expiresAtValue = old('expires_at', $isEditing ? $formatDatetime($voucher->expires_at) : '');
    $isActiveChecked = session()->hasOldInput() ? (bool) old('is_active') : ($voucher?->is_active ?? true);
@endphp

@section('title', $isEditing ? 'Sửa mã giảm giá' : 'Thêm mã giảm giá')

@section('content')
    <x-admin-shell>
        <section class="product-editor">
            <div class="auth-panel">
                <h1>{{ $isEditing ? 'Sửa mã giảm giá '.$voucher->code : 'Thêm mã giảm giá' }}</h1>

                <form class="auth-form" method="POST"
                    action="{{ $isEditing ? route('admin.vouchers.update', $voucher) : route('admin.vouchers.store') }}"
                    novalidate
                    data-voucher-admin-form>
                    @csrf
                    @if ($isEditing)
                        @method('PUT')
                    @endif

                    <div class="field">
                        <label for="voucher-code">Mã giảm giá</label>
                        <div class="field-control">
                            <input id="voucher-code" name="code" type="text" autocomplete="off"
                                autocapitalize="characters" maxlength="50"
                                placeholder="VD: GIAM10, FREESHIP, TET2026"
                                value="{{ $codeValue }}"
                                @error('code') aria-invalid="true" @enderror
                                aria-describedby="{{ trim('code-hint '.($errors->has('code') ? 'code-error' : '')) }}"
                                required>
                        </div>
                        <small id="code-hint">Tự động viết hoa. Chỉ dùng chữ cái không dấu, chữ số, dấu gạch ngang (-) hoặc gạch dưới (_).</small>
                        @error('code')
                            <small class="error" id="code-error" role="alert">{{ $message }}</small>
                        @enderror
                    </div>

                    <div class="field">
                        <label for="voucher-name">Tên chương trình</label>
                        <div class="field-control">
                            <input id="voucher-name" name="name" type="text" autocomplete="off" maxlength="120"
                                placeholder="VD: Giảm 10% cho đơn từ 100.000đ"
                                value="{{ $nameValue }}"
                                @error('name') aria-invalid="true" aria-describedby="name-error" @enderror
                                required>
                        </div>
                        @error('name')
                            <small class="error" id="name-error" role="alert">{{ $message }}</small>
                        @enderror
                    </div>

                    <div class="field">
                        <label for="voucher-description">Mô tả ngắn (tùy chọn)</label>
                        <div class="field-control">
                            <input id="voucher-description" name="description" type="text" autocomplete="off" maxlength="255"
                                value="{{ $descValue }}"
                                @error('description') aria-invalid="true" aria-describedby="description-error" @enderror>
                        </div>
                        @error('description')
                            <small class="error" id="description-error" role="alert">{{ $message }}</small>
                        @enderror
                    </div>

                    <div class="field">
                        <label for="voucher-type">Loại giảm giá</label>
                        <div class="field-control">
                            <select id="voucher-type" name="type" class="choice" data-voucher-type-select
                                @error('type') aria-invalid="true" aria-describedby="type-error" @enderror>
                                @foreach (\App\Models\Voucher::TYPE_LABELS as $key => $label)
                                    <option value="{{ $key }}" @selected($typeValue === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        @error('type')
                            <small class="error" id="type-error" role="alert">{{ $message }}</small>
                        @enderror
                    </div>

                    <div class="field">
                        <label for="voucher-value" data-voucher-value-label>Giá trị giảm</label>
                        <div class="field-control">
                            <input id="voucher-value" name="value" type="number" step="0.01" min="0"
                                value="{{ $valueInput }}"
                                @error('value') aria-invalid="true" @enderror
                                aria-describedby="{{ trim('value-hint '.($errors->has('value') ? 'value-error' : '')) }}">
                        </div>
                        <small id="value-hint" data-voucher-value-hint>Nhập phần trăm từ 1 đến 100.</small>
                        @error('value')
                            <small class="error" id="value-error" role="alert">{{ $message }}</small>
                        @enderror
                    </div>

                    <div class="field" data-max-discount-field @if ($typeValue !== \App\Models\Voucher::TYPE_PERCENT) hidden @endif>
                        <label for="voucher-max-discount">Giảm tối đa (VNĐ, tùy chọn)</label>
                        <div class="field-control">
                            <input id="voucher-max-discount" name="max_discount" type="number" step="1000" min="0"
                                placeholder="Để trống nếu không giới hạn mức giảm"
                                value="{{ $maxDiscountValue }}"
                                @error('max_discount') aria-invalid="true" @enderror
                                aria-describedby="{{ trim('max_discount-hint '.($errors->has('max_discount') ? 'max_discount-error' : '')) }}">
                        </div>
                        <small id="max_discount-hint">Áp dụng cho mã giảm theo phần trăm (VD: giảm 15% tối đa 50.000đ).</small>
                        @error('max_discount')
                            <small class="error" id="max_discount-error" role="alert">{{ $message }}</small>
                        @enderror
                    </div>

                    <div class="field">
                        <label for="voucher-min-order">Giá trị đơn hàng tối thiểu (VNĐ)</label>
                        <div class="field-control">
                            <input id="voucher-min-order" name="min_order_amount" type="number" step="1000" min="0"
                                value="{{ $minOrderValue }}"
                                @error('min_order_amount') aria-invalid="true" @enderror
                                aria-describedby="{{ trim('min_order-hint '.($errors->has('min_order_amount') ? 'min_order-error' : '')) }}">
                        </div>
                        <small id="min_order-hint">Tính trên tạm tính tiền hàng (chưa gồm phí vận chuyển). Nhập 0 nếu không yêu cầu.</small>
                        @error('min_order_amount')
                            <small class="error" id="min_order-error" role="alert">{{ $message }}</small>
                        @enderror
                    </div>

                    <div class="field">
                        <label for="voucher-usage-limit">Tổng số lượt sử dụng (tùy chọn)</label>
                        <div class="field-control">
                            <input id="voucher-usage-limit" name="usage_limit" type="number" step="1" min="{{ $isEditing ? max(1, $voucher->used_count) : 1 }}"
                                placeholder="Để trống nếu không giới hạn"
                                value="{{ $usageLimitValue }}"
                                @error('usage_limit') aria-invalid="true" @enderror
                                aria-describedby="{{ trim('usage_limit-hint '.($errors->has('usage_limit') ? 'usage_limit-error' : '')) }}">
                        </div>
                        <small id="usage_limit-hint">
                            @if ($isEditing)
                                Đã sử dụng: {{ number_format($voucher->used_count, 0, ',', '.') }} lượt.
                            @else
                                Tổng số lần mã có thể được dùng trên toàn cửa hàng.
                            @endif
                        </small>
                        @error('usage_limit')
                            <small class="error" id="usage_limit-error" role="alert">{{ $message }}</small>
                        @enderror
                    </div>

                    <div class="field">
                        <label for="voucher-per-user">Giới hạn mỗi khách hàng (tùy chọn)</label>
                        <div class="field-control">
                            <input id="voucher-per-user" name="per_user_limit" type="number" step="1" min="1"
                                placeholder="Để trống nếu không giới hạn"
                                value="{{ $perUserLimitValue }}"
                                @error('per_user_limit') aria-invalid="true" @enderror
                                aria-describedby="{{ trim('per_user-hint '.($errors->has('per_user_limit') ? 'per_user-error' : '')) }}">
                        </div>
                        <small id="per_user-hint">Số lần tối đa mỗi tài khoản được áp dụng mã này (mặc định: 1).</small>
                        @error('per_user_limit')
                            <small class="error" id="per_user-error" role="alert">{{ $message }}</small>
                        @enderror
                    </div>

                    <div class="field">
                        <label for="voucher-starts-at">Bắt đầu áp dụng (tùy chọn)</label>
                        <div class="field-control">
                            <input id="voucher-starts-at" name="starts_at" type="datetime-local"
                                value="{{ $startsAtValue }}"
                                @error('starts_at') aria-invalid="true" aria-describedby="starts_at-error" @enderror>
                        </div>
                        @error('starts_at')
                            <small class="error" id="starts_at-error" role="alert">{{ $message }}</small>
                        @enderror
                    </div>

                    <div class="field">
                        <label for="voucher-expires-at">Kết thúc áp dụng (tùy chọn)</label>
                        <div class="field-control">
                            <input id="voucher-expires-at" name="expires_at" type="datetime-local"
                                value="{{ $expiresAtValue }}"
                                @error('expires_at') aria-invalid="true" aria-describedby="expires_at-error" @enderror>
                        </div>
                        @error('expires_at')
                            <small class="error" id="expires_at-error" role="alert">{{ $message }}</small>
                        @enderror
                    </div>

                    <div class="field">
                        <label style="display:flex;align-items:center;gap:10px;cursor:pointer;font-weight:600;">
                            <input type="checkbox" name="is_active" value="1" style="width:18px;height:18px;accent-color:var(--color-primary);" @checked($isActiveChecked)>
                            <span>Kích hoạt mã giảm giá ngay</span>
                        </label>
                    </div>

                    <button class="button" type="submit">{{ $isEditing ? 'Lưu thay đổi' : 'Tạo mã giảm giá' }}</button>
                </form>

                <p class="auth-switch"><a href="{{ route('admin.vouchers.index') }}">Quay lại danh sách mã giảm giá</a></p>
            </div>
        </section>
    </x-admin-shell>

    <script>
        (() => {
            const form = document.querySelector('[data-voucher-admin-form]');
            if (!form) return;
            const typeSelect = form.querySelector('[data-voucher-type-select]');
            const valueLabel = form.querySelector('[data-voucher-value-label]');
            const valueHint = form.querySelector('[data-voucher-value-hint]');
            const valueInput = form.querySelector('#voucher-value');
            const maxDiscountField = form.querySelector('[data-max-discount-field]');

            function syncTypeUI() {
                const type = typeSelect.value;
                if (type === 'percent') {
                    valueLabel.textContent = 'Phần trăm giảm (%)';
                    valueHint.textContent = 'Nhập phần trăm từ 1 đến 100 (VD: 15 cho giảm 15%).';
                    valueInput.placeholder = 'VD: 15';
                    valueInput.max = '100';
                    maxDiscountField.hidden = false;
                } else if (type === 'fixed') {
                    valueLabel.textContent = 'Số tiền giảm cố định (VNĐ)';
                    valueHint.textContent = 'Trừ trực tiếp vào tạm tính tiền hàng (VD: 20000).';
                    valueInput.placeholder = 'VD: 20000';
                    valueInput.removeAttribute('max');
                    maxDiscountField.hidden = true;
                } else {
                    valueLabel.textContent = 'Giảm tối đa phí vận chuyển (VNĐ, tùy chọn)';
                    valueHint.textContent = 'Để trống hoặc nhập 0 nếu muốn miễn 100% phí vận chuyển.';
                    valueInput.placeholder = 'Để trống = miễn 100% phí ship';
                    valueInput.removeAttribute('max');
                    maxDiscountField.hidden = true;
                }
            }

            typeSelect.addEventListener('change', syncTypeUI);
            syncTypeUI();
        })();
    </script>
@endsection
