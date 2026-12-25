@extends('layouts.owner')
@section('title', 'Phương thức giao hàng')
@push('scripts')
<link rel="stylesheet" href="{{ asset('admin-table.css') }}?v={{ filemtime(public_path('admin-table.css')) }}">
<link rel="stylesheet" href="{{ asset('orders.css') }}?v={{ filemtime(public_path('orders.css')) }}">
<link rel="stylesheet" href="{{ asset('checkout.css') }}?v={{ filemtime(public_path('checkout.css')) }}">
<script defer src="{{ asset('admin-table.js') }}?v={{ filemtime(public_path('admin-table.js')) }}"></script>
<script defer src="{{ asset('shipping.js') }}?v={{ filemtime(public_path('shipping.js')) }}"></script>
@endpush
@section('content')
@php
    $filters = $filters ?? [];
    $hasFilters = collect($filters)->contains(fn ($value) => $value !== null && $value !== '');
    $rangeMax = max(0, (int) ($maxFee ?? 0));
    $currentMin = filled($filters['fee_min'] ?? null)
        ? max(0, min($rangeMax, (int) floor((float) $filters['fee_min'])))
        : 0;
    $currentMax = filled($filters['fee_max'] ?? null)
        ? max($currentMin, min($rangeMax, (int) ceil((float) $filters['fee_max'])))
        : $rangeMax;
@endphp
<x-admin-shell>
    <header class="admin-header"><h1>Phương thức giao hàng</h1></header>
    <form class="order-filters" method="get" action="{{ route('admin.shipping.index') }}">
        <div class="field">
            <label for="shipping-filter-name">Tên phương thức</label>
            <input name="name" id="shipping-filter-name" value="{{ old('name', $filters['name'] ?? '') }}" maxlength="120">
            @error('name') <p class="error">{{ $message }}</p> @enderror
        </div>
        <div class="field">
            <label for="shipping-filter-province">Tỉnh / thành phố</label>
            <select class="choice" name="province" id="shipping-filter-province">
                <option value="">Tất cả tỉnh/thành phố</option>
                @foreach (App\DeliveryAreas::all() as $province => $wards)
                    <option value="{{ $province }}" @selected(($filters['province'] ?? '') === $province)>{{ $province }}</option>
                @endforeach
            </select>
            @error('province') <p class="error">{{ $message }}</p> @enderror
        </div>
        <div class="field">
            <label for="shipping-filter-ward">Phường / xã</label>
            <input name="ward" id="shipping-filter-ward" value="{{ old('ward', $filters['ward'] ?? '') }}" list="shipping-wards" maxlength="120">
            @error('ward') <p class="error">{{ $message }}</p> @enderror
        </div>
        <div class="field">
            <label for="shipping-filter-active">Trạng thái</label>
            <select class="choice" name="is_active" id="shipping-filter-active">
                <option value="">Tất cả trạng thái</option>
                <option value="1" @selected(($filters['is_active'] ?? '') === '1')>Đang áp dụng</option>
                <option value="0" @selected(($filters['is_active'] ?? '') === '0')>Tạm ngừng</option>
            </select>
            @error('is_active') <p class="error">{{ $message }}</p> @enderror
        </div>
        <div class="field order-total-range">
            <span class="order-range-label" id="shipping-fee-label">Phí giao hàng</span>
            <div
                class="adt-range-filter"
                data-standalone-range
                data-range-min="0"
                data-range-max="{{ $rangeMax }}"
                role="group"
                aria-labelledby="shipping-fee-label"
            >
                <div class="adt-range-readout">
                    <span data-range-min-label>{{ number_format($currentMin, 0, ',', '.') }} đ</span>
                    <span class="adt-range-sep">–</span>
                    <span data-range-max-label>{{ number_format($currentMax, 0, ',', '.') }} đ</span>
                </div>
                <div class="adt-range-track">
                    <div class="adt-range-fill" data-range-fill></div>
                    <input
                        type="range"
                        class="adt-range-input"
                        data-range-bound="min"
                        min="0"
                        max="{{ $rangeMax }}"
                        step="1"
                        value="{{ $currentMin }}"
                        aria-label="Phí giao tối thiểu"
                        @disabled($rangeMax <= 0)
                    >
                    <input
                        type="range"
                        class="adt-range-input"
                        data-range-bound="max"
                        min="0"
                        max="{{ $rangeMax }}"
                        step="1"
                        value="{{ $currentMax }}"
                        aria-label="Phí giao tối đa"
                        @disabled($rangeMax <= 0)
                    >
                </div>
                <input type="hidden" name="fee_min" data-range-hidden="min" value="{{ $currentMin > 0 ? $currentMin : '' }}">
                <input type="hidden" name="fee_max" data-range-hidden="max" value="{{ $currentMax < $rangeMax ? $currentMax : '' }}">
            </div>
            @error('fee_min') <p class="error">{{ $message }}</p> @enderror
            @error('fee_max') <p class="error">{{ $message }}</p> @enderror
        </div>
        <button class="button">Lọc</button>
        @if ($hasFilters)
            <a class="button button-outline" href="{{ route('admin.shipping.index') }}">Bỏ lọc</a>
        @endif
    </form>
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
        <details class="shipping-config" @if($bag->any() || (!$method && !$hasFilters && !$methods->total())) open @endif>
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
    @if ($hasFilters && $methods->isEmpty())
        <div class="order-panel"><p>Không tìm thấy phương thức giao hàng phù hợp.</p></div>
    @endif
    <x-pagination :paginator="$methods" label="Phân trang phương thức giao hàng" unit="phương thức" />
</x-admin-shell>
@endsection
