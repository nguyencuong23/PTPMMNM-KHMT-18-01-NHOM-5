@extends('layouts.owner')
@section('title', 'Phương thức giao hàng')
@push('scripts')
<link rel="stylesheet" href="{{ asset('checkout.css') }}?v={{ filemtime(public_path('checkout.css')) }}">
<script defer src="{{ asset('shipping.js') }}?v={{ filemtime(public_path('shipping.js')) }}"></script>
@endpush
@section('content')
<x-admin-shell>
    <header class="admin-header"><h1>Phương thức giao hàng</h1></header>
    <p>Thiết lập phí giao và vùng phục vụ cho đơn thanh toán khi nhận hàng.</p>
    <script type="application/json" id="delivery-areas">{!! file_get_contents(resource_path('vietnam-wards.json')) !!}</script>
    <datalist id="shipping-wards"></datalist>
    @foreach (collect([null])->concat($methods->items()) as $method)
        @php
            $bag = old('shipping_form') === (string) ($method?->id ?? 'new') ? $errors->getBag('default') : new \Illuminate\Support\MessageBag();
            $value = static function ($field, $fallback = '') use ($bag, $method) {
                $input = $bag->any() ? old($field, $fallback) : ($method?->{$field} ?? $fallback);
                return is_scalar($input) ? $input : $fallback;
            };
        @endphp
        <details class="shipping-config" @if($bag->any() || (!$method && !$methods->total())) open @endif>
            <summary>{{ $method ? $method->name.' · '.$method->province.($method->ward ? ' · '.$method->ward : '').' · '.App\Cart::display((string) $method->fee).' · '.($method->is_active ? 'Đang áp dụng' : 'Tạm ngừng') : 'Thêm phương thức giao hàng' }}</summary>
            <form method="post" action="{{ $method ? route('admin.shipping.update', $method->id) : route('admin.shipping.store') }}">
                @csrf
                @if($method) @method('PATCH') @endif
                <div class="checkout-inputs">
                    @foreach (['name'=>'Tên phương thức', 'province'=>'Tỉnh / thành phố', 'ward'=>'Phường / xã (để trống nếu giao toàn tỉnh)', 'fee'=>'Phí giao hàng (đ)'] as $field => $label)
                        <label>{{ $label }}
                            @if($field === 'province')
                                @php($selected = App\DeliveryAreas::province($value('province')))
                                <select class="choice" name="province" required>
                                    <option value="">Chọn tỉnh/thành phố</option>
                                    @foreach(App\DeliveryAreas::all() as $province => $wards)
                                        <option @selected($selected === $province)>{{ $province }}</option>
                                    @endforeach
                                </select>
                            @elseif($field === 'ward')
                                <input name="ward" value="{{ $value('ward') }}" list="shipping-wards" maxlength="120">
                            @else
                                <input name="{{ $field }}" value="{{ $value($field) }}" required @if($field === 'fee') type="number" min="0" step="0.01" max="9999999999.99" @else maxlength="120" @endif>
                            @endif
                            @if($bag->has($field))<small class="checkout-error">{{ $bag->first($field) }}</small>@endif
                        </label>
                    @endforeach
                    <label>Trạng thái
                        <select class="choice" name="is_active"><option value="1" @selected($value('is_active', 1))>Đang áp dụng</option><option value="0" @selected(!$value('is_active', 1))>Tạm ngừng</option></select>
                        @if($bag->has('is_active'))<small class="checkout-error">{{ $bag->first('is_active') }}</small>@endif
                    </label>
                </div>
                <button class="button">{{ $method ? 'Lưu thay đổi' : 'Thêm phương thức' }}</button>
            </form>
        </details>
    @endforeach
    <x-pagination :paginator="$methods" label="Phân trang phương thức giao hàng" unit="phương thức" />
</x-admin-shell>
@endsection
