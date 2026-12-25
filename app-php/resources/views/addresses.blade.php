@extends('layouts.owner')
@section('title', 'Sổ địa chỉ')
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
    $isEditing = $editing !== null;
    $isFull = $addresses->count() >= \App\Models\UserAddress::MAX_PER_USER;
    $forceDefault = $addresses->isEmpty() || $editing?->is_default;
@endphp
<section class="wrap checkout-page address-page">
    <a href="{{ route('home') }}">← Quay lại cửa hàng</a>
    <h1>Sổ địa chỉ</h1>
    <div class="address-layout">
        <section class="checkout-fields">
            <div class="checkout-section-head">
                <h2>{{ $isEditing ? 'Sửa địa chỉ giao hàng' : 'Thêm địa chỉ mới' }}</h2>
                @if ($isEditing)
                    <a class="address-cancel-link" href="{{ route('addresses.index') }}">Hủy sửa</a>
                @endif
            </div>
            @if (! $isEditing && $isFull)
                <p class="muted address-default-note">Bạn đã lưu tối đa {{ \App\Models\UserAddress::MAX_PER_USER }} địa chỉ. Hãy sửa hoặc xóa bớt một địa chỉ cũ để thêm mới.</p>
            @else
            <form method="post" action="{{ $isEditing ? route('addresses.update', $editing) : route('addresses.store') }}" class="checkout-form-inner" data-address-form>
                @csrf
                @if ($isEditing)
                    @method('PUT')
                @endif
                <div class="checkout-inputs">
                    @foreach ([
                        'recipient_name' => ['Họ và tên', 'name', 120], 'phone' => ['Số điện thoại', 'tel', 22],
                        'province' => ['Tỉnh / thành phố', 'address-level1', 120], 'ward' => ['Phường / xã', 'address-level2', 120],
                        'address' => ['Địa chỉ chi tiết', 'street-address', 255],
                    ] as $field => [$label, $autocomplete, $limit])
                        @php($area = in_array($field, ['province', 'ward']))
                        @php($fallback = $editing?->{$field} ?? ($field === 'recipient_name' ? auth()->user()->name : ''))
                        <div @class(['checkout-wide'=>$field==='address', 'area-picker'=>$area])>
                            <label for="delivery-{{ $field }}">{{ $label }}</label>
                            <input id="delivery-{{ $field }}" name="{{ $field }}" type="{{ $field === 'phone' ? 'tel' : 'text' }}" autocomplete="{{ $area ? 'off' : $autocomplete }}" required maxlength="{{ $limit }}"
                                @if ($area) role="combobox" aria-autocomplete="list" aria-haspopup="listbox" aria-describedby="delivery-{{ $field }}-hint @if($errors->has($field))error-{{ $field }}@endif" aria-expanded="false" aria-controls="options-{{ $field }}" placeholder="{{ $field==='province' ? 'Tìm tỉnh, thành phố' : 'Tìm phường, xã, đặc khu' }}" @endif
                                value="{{ $previous($field, $fallback) }}" @error($field) aria-invalid="true" @unless($area) aria-describedby="error-{{ $field }}" @endunless @enderror>
                            @if ($area)
                                <small hidden class="checkout-error" id="delivery-{{ $field }}-hint" role="alert">Hãy chọn {{ $field === 'province' ? 'tỉnh hoặc thành phố' : 'phường, xã hoặc đặc khu' }} trong danh sách.</small>
                                <ul hidden id="options-{{ $field }}" role="listbox" aria-label="{{ $label }}"></ul>
                            @endif
                            @error($field)<small class="checkout-error" id="error-{{ $field }}">{{ $message }}</small>@enderror
                        </div>
                    @endforeach
                    <script type="application/json" id="delivery-areas">{!! file_get_contents(resource_path('vietnam-wards.json')) !!}</script>
                    @if ($forceDefault)
                        <p class="muted checkout-wide address-default-note">
                            {{ $isEditing ? 'Đây là địa chỉ mặc định hiện tại.' : 'Địa chỉ đầu tiên sẽ tự động được đặt làm mặc định.' }}
                        </p>
                    @else
                        <label class="checkout-wide checkout-save-address">
                            <input type="checkbox" name="is_default" value="1" @checked(old('is_default'))>
                            <span>Đặt làm địa chỉ mặc định</span>
                        </label>
                    @endif
                </div>
                <button class="button address-submit-btn" type="submit">{{ $isEditing ? 'Cập nhật địa chỉ' : 'Lưu địa chỉ' }}</button>
            </form>
            @endif
        </section>

        <section class="address-list-panel" aria-label="Địa chỉ đã lưu">
            <h2>Địa chỉ đã lưu ({{ $addresses->count() }}/{{ \App\Models\UserAddress::MAX_PER_USER }})</h2>
            @if ($addresses->isEmpty())
                <p class="muted">Bạn chưa lưu địa chỉ giao hàng nào. Thêm ở biểu mẫu bên cạnh để tự động điền khi đặt hàng.</p>
            @else
                <ul class="address-list">
                    @foreach ($addresses as $addr)
                        <li @class(['address-card', 'is-default' => $addr->is_default])>
                            <div class="address-card-head">
                                <strong>{{ $addr->recipient_name }}</strong>
                                @if ($addr->is_default)
                                    <span class="address-badge">Mặc định</span>
                                @endif
                            </div>
                            <p class="address-phone">{{ $addr->phone }}</p>
                            <p class="address-text">{{ $addr->address }}, {{ $addr->ward }}, {{ $addr->province }}</p>
                            <div class="address-actions">
                                @unless ($addr->is_default)
                                    <form method="post" action="{{ route('addresses.default', $addr) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="address-btn">Đặt mặc định</button>
                                    </form>
                                @endunless
                                <a class="address-btn" href="{{ route('addresses.index', ['edit' => $addr->id]) }}">Sửa</a>
                                <form method="post" action="{{ route('addresses.destroy', $addr) }}" onsubmit="return confirm('Xóa địa chỉ này?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="address-btn address-btn-danger">Xóa</button>
                                </form>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</section>
@endsection
