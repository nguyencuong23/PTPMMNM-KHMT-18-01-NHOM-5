@extends('layouts.owner')
@section('title', 'Đặt hàng')
@push('scripts')
<link rel="stylesheet" href="{{ asset('checkout.css') }}?v={{ filemtime(public_path('checkout.css')) }}">
<script defer src="{{ asset('checkout.js') }}?v={{ filemtime(public_path('checkout.js')) }}"></script>
@endpush
@section('content')
@php
    $previous = static function ($field, $fallback = '') {
        $input = old($field, $fallback);
        return is_scalar($input) ? (string) $input : $fallback;
    };
@endphp
<section class="wrap checkout-page">
    @if (!empty($buyNowProductId))
        <a href="{{ route('products.show', $buyNowProductId) }}">← Quay lại sản phẩm</a>
    @else
        <a href="{{ route('cart') }}">← Quay lại giỏ hàng</a>
    @endif
    <h1>Xác nhận đơn hàng</h1>
    <form method="post" action="{{ route('checkout') }}" class="checkout-layout" id="checkout-form" data-methods="{{ $methods->toJson() }}" data-subtotal="{{ $priced['total'] }}" data-voucher-url="{{ route('checkout.voucher') }}">
        @csrf
        @if (!empty($buyNowProductId))
            <input type="hidden" name="checkout_mode" value="buy_now">
        @else
            @foreach ($priced['items'] as $line)
                <input type="hidden" name="lines[]" value="{{ $line['lineId'] }}">
            @endforeach
        @endif
        <input type="hidden" name="version" value="{{ $priced['version'] }}">
        <input type="hidden" name="checkout_key" value="{{ (\Illuminate\Support\Str::isUuid($previous('checkout_key')) ? $previous('checkout_key') : $key) }}">
        <input type="hidden" name="quoted_fee">
        <input type="hidden" name="voucher_code" value="{{ $previous('voucher_code') }}">
        <input type="hidden" name="quoted_discount" value="{{ $previous('quoted_discount') }}">
        <section class="checkout-fields">
            <div class="checkout-section-head">
                <h2>Thông tin nhận hàng</h2>
                <details class="checkout-address-menu" data-address-menu>
                    <summary class="checkout-manage-link">
                        Sổ địa chỉ
                        <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m4 6 4 4 4-4"/></svg>
                    </summary>
                    <div class="checkout-address-popover" role="region" aria-label="Chọn nhanh địa chỉ">
                        @if ($addresses->isEmpty())
                            <p class="muted checkout-address-empty">Chưa có địa chỉ đã lưu.</p>
                        @else
                            <div class="checkout-address-list">
                                @foreach ($addresses as $addr)
                                    <button type="button" class="checkout-address-item"
                                        data-address-option
                                        data-recipient="{{ $addr->recipient_name }}"
                                        data-phone="{{ $addr->phone }}"
                                        data-province="{{ $addr->province }}"
                                        data-ward="{{ $addr->ward }}"
                                        data-address="{{ $addr->address }}">
                                        <span class="checkout-address-item-head">
                                            <strong>{{ $addr->recipient_name }}</strong>
                                            @if ($addr->is_default)
                                                <span class="address-badge">Mặc định</span>
                                            @endif
                                        </span>
                                        <span class="address-phone">{{ $addr->phone }}</span>
                                        <span class="address-text">{{ $addr->address }}, {{ $addr->ward }}, {{ $addr->province }}</span>
                                    </button>
                                @endforeach
                            </div>
                        @endif
                        <a class="checkout-address-footer" href="{{ route('addresses.index') }}">Xem chi tiết</a>
                    </div>
                </details>
            </div>
            <div class="checkout-inputs">
            @foreach ([
                'recipient_name' => ['Họ và tên', 'name', 120], 'phone' => ['Số điện thoại', 'tel', 22],
                'province' => ['Tỉnh / thành phố', 'address-level1', 120], 'ward' => ['Phường / xã', 'address-level2', 120],
                'address' => ['Địa chỉ chi tiết', 'street-address', 255],
            ] as $field => [$label, $autocomplete, $limit])
                @php($area = in_array($field, ['province', 'ward']))
                <div @class(['checkout-wide'=>$field==='address', 'area-picker'=>$area])>
                    <label for="delivery-{{ $field }}">{{ $label }}</label>
                    <input id="delivery-{{ $field }}" name="{{ $field }}" type="{{ $field === 'phone' ? 'tel' : 'text' }}" autocomplete="{{ $area ? 'off' : $autocomplete }}" required maxlength="{{ $limit }}"
                        @if ($area) role="combobox" aria-autocomplete="list" aria-haspopup="listbox" aria-describedby="delivery-{{ $field }}-hint @if($errors->has($field))error-{{ $field }}@endif" aria-expanded="false" aria-controls="options-{{ $field }}" placeholder="{{ $field==='province' ? 'Tìm tỉnh, thành phố' : 'Tìm phường, xã, đặc khu' }}" @endif
                        value="{{ $previous($field, $defaultAddress?->{$field} ?? ($field === 'recipient_name' ? auth()->user()->name : '')) }}" @error($field) aria-invalid="true" @unless($area) aria-describedby="error-{{ $field }}" @endunless @enderror>
                    @if ($area)
                        <small hidden class="checkout-error" id="delivery-{{ $field }}-hint" role="alert">Hãy chọn {{ $field === 'province' ? 'tỉnh hoặc thành phố' : 'phường, xã hoặc đặc khu' }} trong danh sách.</small>
                        <ul hidden id="options-{{ $field }}" role="listbox" aria-label="{{ $label }}"></ul>
                    @endif
                    @error($field)<small class="checkout-error" id="error-{{ $field }}">{{ $message }}</small>@enderror
                </div>
            @endforeach
                <script type="application/json" id="delivery-areas">{!! file_get_contents(resource_path('vietnam-wards.json')) !!}</script>
                <label class="checkout-wide checkout-save-address">
                    <input type="checkbox" name="save_address" value="1" @checked(session()->hasOldInput() ? old('save_address') : $addresses->isEmpty())>
                    <span>Lưu địa chỉ này làm mặc định @if ($addresses->count() >= \App\Models\UserAddress::MAX_PER_USER)<small class="muted">(đã đủ {{ \App\Models\UserAddress::MAX_PER_USER }}/{{ \App\Models\UserAddress::MAX_PER_USER }} — chỉ áp dụng khi chọn địa chỉ đã lưu)</small>@endif</span>
                </label>
                <label class="checkout-wide">Ghi chú giao hàng (tùy chọn)
                    <textarea name="note" maxlength="1000" rows="2">{{ $previous('note') }}</textarea>
                    @error('note')<small class="checkout-error">{{ $message }}</small>@enderror
                </label>
            </div>
            <h2>Giao hàng và thanh toán</h2>
            <label>Phương thức giao hàng
                <select class="choice" name="shipping_method_id" required data-old="{{ $previous('shipping_method_id') }}" aria-describedby="{{ $errors->has('shipping_method_id') ? 'quote-message shipping-error' : 'quote-message' }}" @error('shipping_method_id') aria-invalid="true" @enderror></select>
                @error('shipping_method_id')<small id="shipping-error" class="checkout-error">{{ $message }}</small>@enderror
            </label>
            <p id="quote-message" class="muted" role="status"></p>
            <div data-payment hidden>
                <label class="checkout-cod"><input type="radio" name="payment_method" value="cod" checked required> Thanh toán khi nhận hàng (COD)</label>
            </div>
        </section>
        <aside class="checkout-summary">
            <h2>Đơn hàng của bạn</h2>
            <ul>
            @foreach ($priced['items'] as $line)
                <li>
                    <div><strong>{{ $line['product']->name }}</strong><small>{{ $line['sku']->code }} @if($line['sku']->label) · {{ $line['sku']->label }} @endif</small>
                    <small>{{ $line['quantity'] }} × {{ App\Cart::display($line['sku']->unit_price) }}</small></div>
                    <b>{{ App\Cart::display(App\Cart::decimal($line['subtotal'])) }}</b>
                </li>
            @endforeach
            </ul>
            <div class="checkout-voucher" data-voucher-box>
                <div class="checkout-voucher-head">
                    <label for="voucher-code-input">Mã giảm giá</label>
                    @if ($vouchers->isNotEmpty())
                        <span class="checkout-voucher-count">{{ $vouchers->count() }} mã khả dụng</span>
                    @endif
                </div>
                <div class="checkout-voucher-row">
                    <input
                        id="voucher-code-input"
                        type="text"
                        maxlength="50"
                        autocomplete="off"
                        autocapitalize="characters"
                        placeholder="Nhập mã ưu đãi..."
                        value="{{ $previous('voucher_code') }}"
                        data-voucher-input
                        @error('voucher_code') aria-invalid="true" aria-describedby="voucher-server-error" @enderror
                    >
                    <button type="button" class="voucher-apply-btn" data-voucher-apply>Áp dụng</button>
                    <button type="button" class="voucher-clear-btn" data-voucher-clear hidden>Gỡ</button>
                </div>
                <p class="checkout-voucher-feedback" data-voucher-feedback role="status" aria-live="polite" hidden></p>
                @error('voucher_code')
                    <p class="checkout-error" id="voucher-server-error" role="alert">{{ $message }}</p>
                @enderror

                @if ($vouchers->isNotEmpty())
                    <details class="checkout-voucher-drawer" data-voucher-drawer>
                        <summary>Chọn mã giảm giá có sẵn</summary>
                        <div class="checkout-voucher-list">
                            @foreach ($vouchers as $item)
                                <div class="voucher-option @unless ($item['eligible']) is-ineligible @endunless" data-voucher-card="{{ $item['code'] }}">
                                    <div class="voucher-option-body">
                                        <div class="voucher-option-top">
                                            <span class="voucher-code-pill">{{ $item['code'] }}</span>
                                            <span class="voucher-benefit">{{ $item['benefit'] }}</span>
                                        </div>
                                        <strong class="voucher-option-name">{{ $item['name'] }}</strong>
                                        <small class="voucher-option-meta">
                                            {{ $item['condition'] }} · {{ $item['expires_label'] }}
                                            @if ($item['remaining_uses'] !== null)
                                                · Còn {{ number_format($item['remaining_uses'], 0, ',', '.') }} lượt
                                            @endif
                                        </small>
                                        @if ($item['missing_label'])
                                            <small class="voucher-option-warn">{{ $item['missing_label'] }}</small>
                                        @endif
                                    </div>
                                    <button
                                        type="button"
                                        class="voucher-pick-btn"
                                        data-voucher-pick="{{ $item['code'] }}"
                                        @disabled(! $item['eligible'])
                                    >
                                        {{ $item['eligible'] ? 'Chọn' : 'Chưa đủ' }}
                                    </button>
                                </div>
                            @endforeach
                        </div>
                    </details>
                @endif
            </div>
            <dl>
                <div><dt>Tạm tính</dt><dd>{{ App\Cart::display(App\Cart::decimal($priced['total'])) }}</dd></div>
                <div><dt>Phí giao hàng</dt><dd data-fee>Chưa xác định</dd></div>
                <div class="checkout-discount-row" data-discount-row hidden>
                    <dt>Giảm giá <span class="voucher-tag" data-voucher-tag></span></dt>
                    <dd class="checkout-discount-val" data-discount>0 đ</dd>
                </div>
                <div><dt>Tổng thanh toán</dt><dd data-total aria-live="polite">—</dd></div>
            </dl>
            @foreach (['quoted_fee', 'quoted_discount', 'version', 'payment_method', 'checkout_key'] as $field)
                @error($field)<p class="checkout-error" role="alert">{{ $message }}</p>@enderror
            @endforeach
            <button class="button" type="submit" disabled>Xác nhận đặt hàng</button>
            <noscript>Vui lòng bật JavaScript để tính phí vận chuyển và xác nhận tổng tiền.</noscript>
        </aside>
    </form>
</section>
@endsection
