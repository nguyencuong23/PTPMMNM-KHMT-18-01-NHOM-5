@extends('layouts.owner')
@section('title', $sku->exists ? 'Sửa SKU' : 'Thêm quy cách')
@push('scripts')
    <link rel="stylesheet" href="{{ asset('skus.css') }}?v={{ filemtime(public_path('skus.css')) }}">
@endpush
@section('content')
<x-admin-shell>
    @php
        $attributesText=collect($sku->attributes_json)->map(fn($value,$key)=>$key.': '.$value)->implode("
");
        $value=fn($field,$default=null)=>is_scalar(old($field,$default)) ? old($field,$default) : '';
    @endphp
    <section class="sku-page">
        <a href="{{ route('admin.skus.index',['q'=>$product->stock_code]) }}">← SKU của sản phẩm {{ $product->stock_code }}</a>
        <h1>{{ $sku->exists ? 'Sửa SKU '.$sku->code : 'Thêm quy cách' }}</h1>
        <p>{{ $product->displayName() }} {{ $product->is_active ? '' : '· Sản phẩm đang ẩn' }}</p>
        <form class="sku-editor" method="post" action="{{ $sku->exists ? route('admin.skus.update',$sku) : route('admin.skus.store') }}" novalidate>
            @csrf
            @error('product_id')<p class="sku-wide" role="alert">{{ $message }}</p>@enderror
            @error('revision')<p class="sku-wide" role="alert">Tải lại trang để kiểm tra thông tin mới nhất.</p>@enderror
            @if ($sku->exists)
                @method('PATCH')
                <input type="hidden" name="revision" value="{{ $value('revision',$sku->revision()) }}">
            @else
                <input type="hidden" name="product_id" value="{{ $product->id }}">
                <label>Mã SKU mới
                    <input name="code" maxlength="32" required value="{{ $value('code') }}">
                    @error('code')<span role="alert">{{ $message }}</span>@enderror
                </label>
            @endif
            <label>Trạng thái SKU
                <select class="choice" name="is_active">
                    <option value="1" @selected($value('is_active',$sku->is_active))>Đang kinh doanh</option>
                    <option value="0" @selected(!$value('is_active',$sku->is_active))>Ngừng kinh doanh</option>
                </select>
                @error('is_active')<span role="alert">{{ $message }}</span>@enderror
            </label>
            @foreach (['label'=>'Tên quy cách','unit'=>'Đơn vị tính','unit_price'=>'Giá bán (VNĐ)','stock'=>'Tồn kho thực tế','reason'=>'Lý do điều chỉnh tồn kho','photo_path'=>'Đường dẫn ảnh riêng (images/…)'] as $field=>$label)
                <label>{{ $label }}
                    <input name="{{ $field }}" value="{{ $value($field,$sku->{$field}) }}"
                        @if ($field==='unit_price') required inputmode="decimal" @endif
                        @if ($field==='stock') inputmode="numeric" @endif>
                    @error($field)<span role="alert">{{ $message }}</span>@enderror
                    @if ($field==='stock')
                        <small>{{ $sku->stock===null ? 'Chưa kiểm đếm thì để trống. ' : '' }}Nhập 0 nếu hết hàng.</small>
                    @elseif ($field==='reason')
                        <small>Bắt buộc khi nhập hoặc thay đổi số lượng tồn.</small>
                    @elseif ($field==='unit_price' && $sku->is_primary)
                        <small>Giá SKU gốc cũng là giá trên trang quản lý sản phẩm.</small>
                    @endif
                </label>
            @endforeach
            <label class="sku-wide">Thuộc tính đã xác minh
                <textarea name="attributes_text" rows="3" maxlength="1000">{{ $value('attributes_text',$attributesText) }}</textarea>
                <small>Mỗi dòng một thuộc tính theo mẫu “Tên: Giá trị”. Để trống nếu chưa xác minh.</small>
                @error('attributes_text')<span role="alert">{{ $message }}</span>@enderror
            </label>
            <div class="sku-actions sku-wide">
                <button class="button" type="submit">Lưu SKU</button>
                <a href="{{ route('admin.skus.index') }}">Quay lại danh sách</a>
            </div>
        </form>
        @if ($sku->exists)
            <h2>Lịch sử tồn kho</h2>
            <ul class="sku-list">
                @forelse ($movements as $entry)
                    <li>
                        <span>{{ $entry->created_at }}<small>{{ $entry->operator ?? 'Hệ thống' }}</small></span>
                        <strong>{{ $entry->stock_before ?? 'Chưa rõ' }} → {{ $entry->stock_after }}</strong>
                        <span>{{ $entry->stock_before===null ? 'Khởi tạo tồn' : sprintf('%+d',$entry->delta) }}</span>
                        <span>{{ match ($entry->reason) { 'checkout'=>'Đặt hàng','order_cancelled'=>'Hoàn tồn khi hủy đơn',default=>$entry->reason } }} {{ $entry->order_id ? '· Đơn #'.$entry->order_id : '' }}</span>
                    </li>
                @empty
                    <li>Chưa có điều chỉnh.</li>
                @endforelse
            </ul>
            <x-pagination :paginator="$movements" label="Phân trang lịch sử" unit="điều chỉnh" />
        @endif
    </section>
</x-admin-shell>
@endsection
