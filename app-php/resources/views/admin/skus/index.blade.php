@extends('layouts.owner')
@section('title', 'SKU và tồn kho')
@push('scripts')
    <link rel="stylesheet" href="{{ asset('skus.css') }}?v={{ filemtime(public_path('skus.css')) }}">
@endpush
@section('content')
<x-admin-shell>
    <section class="sku-page">
        <h1>SKU và tồn kho</h1>
        <p>Mỗi mã SKU có giá và tồn kho riêng. Chọn sản phẩm bên dưới để thêm quy cách.</p>
        <form class="sku-tools" method="get" action="{{ route('admin.skus.index') }}">
            <label>Tìm sản phẩm<input name="q" value="{{ $term }}" placeholder="Tên sản phẩm hoặc mã SKU" maxlength="100"></label>
            <label>Tình trạng
                <select class="choice" name="status">
                    @foreach ([''=>'Tất cả','unknown'=>'Chưa xác định tồn','out'=>'Hết hàng','low'=>'Sắp hết (1–5)','inactive'=>'Ngừng kinh doanh'] as $value=>$label)
                        <option value="{{ $value }}" @selected($status===$value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <button class="button" type="submit">Tìm kiếm</button>
            <a href="{{ route('admin.skus.index') }}">Xóa lọc</a>
        </form>
        <ul class="sku-list">
            @forelse ($skus as $sku)
                <li>
                    <div>
                        <strong>{{ $sku->product->displayName() }}</strong>
                        <small>Sản phẩm {{ $sku->product->stock_code }} {{ $sku->product->is_active ? '' : '· Đã ẩn' }}</small>
                    </div>
                    <div>
                        <strong>{{ $sku->code }}</strong>
                        <small>{{ $sku->label }} {{ $sku->is_primary ? ' (SKU gốc)' : '' }}</small>
                    </div>
                    <div>
                        {{ $sku->formattedUnitPrice() }}
                        <small>{{ $sku->stockSummary()['label'] }}</small>
                    </div>
                    <div class="sku-actions">
                        <a class="button" href="{{ route('admin.skus.edit',$sku) }}" aria-label="Sửa SKU {{ $sku->code }}">Sửa SKU</a>
                        <a href="{{ route('admin.skus.create',['product_id'=>$sku->product_id]) }}" aria-label="Thêm quy cách cho {{ $sku->product->displayName() }}">Thêm quy cách</a>
                    </div>
                </li>
            @empty
                <li>Không có SKU phù hợp.</li>
            @endforelse
        </ul>
        <x-pagination :paginator="$skus" label="Phân trang SKU" unit="SKU" />
    </section>
</x-admin-shell>
@endsection
