@extends('layouts.owner')
@section('title', 'Đơn hàng '.$order->order_code)
@push('scripts')
    <link rel="stylesheet" href="{{ asset('catalog.css') }}?v={{ filemtime(public_path('catalog.css')) }}">
@endpush
@section('content')
<section class="wrap storefront receipt">
    <header class="receipt-heading">
        <h1>Chi tiết đơn hàng</h1>
        <x-order-state :status="$cancellation?->status" />
    </header>
    <dl class="receipt-meta">
        <div>
            <dt>Mã đơn hàng</dt>
            <dd>{{ $order->order_code }}</dd>
        </div>
        <div>
            <dt>Thời gian đặt hàng</dt>
            <dd>{{ \Illuminate\Support\Carbon::parse($order->ordered_at)->format('H:i · d/m/Y') }}</dd>
        </div>
    </dl>
    <div class="receipt-panel">
        <div class="receipt-row receipt-labels">
            <h2>Sản phẩm</h2>
            <span>Số lượng × Đơn giá</span>
            <span>Thành tiền</span>
        </div>
        <ul>
            @foreach ($items as $item)
                <li class="receipt-row">
                    <x-purchased-product :item="$item" />
                    <span>{{ $item->quantity }} × {{ App\Cart::display($item->unit_price) }}</span>
                    <strong>{{ App\Cart::display(App\Cart::decimal((int) round($item->unit_price * 100) * $item->quantity)) }}</strong>
                </li>
            @endforeach
        </ul>
        <div class="receipt-summary">
            <span>{{ $items->sum('quantity') }} sản phẩm</span>
            <h2>Tổng tiền <strong>{{ App\Cart::display($order->total_amount) }}</strong></h2>
        </div>
        @if ($cancellation)
            <div class="cancel-section">
                <strong>Lý do hủy đơn</strong>
                <p>{{ $cancellation->reason }}</p>
                @if ($cancellation->status === 'rejected')
                    <p>Đơn hàng vẫn có hiệu lực.</p>
                @endif
                @if (auth()->user()?->is_owner)
                    <a href="{{ route('admin.cancellations') }}">Quản lý yêu cầu hủy</a>
                @endif
            </div>
        @elseif ($canCancel)
            <details class="cancel-section" @if($errors->has('reason')) open @endif>
                <summary>Hủy đơn hàng</summary>
                <form method="post" action="{{ route('orders.cancel', $order->order_code) }}">
                    @csrf
                    <label for="reason">Lý do hủy đơn (bắt buộc)</label>
                    <textarea id="reason" name="reason" rows="3" maxlength="500" required placeholder="Nhập lý do hủy đơn">{{ old('reason') }}</textarea>
                    @error('reason') <p class="cancel-error">{{ $message }}</p> @enderror
                    <p class="muted">Đơn hàng chỉ được hủy khi quản trị viên duyệt yêu cầu.</p>
                    <button class="button">Gửi yêu cầu hủy</button>
                </form>
            </details>
        @endif
        <footer class="receipt-actions">
            @auth
                <a href="{{ route('orders.index') }}">Đơn mua của tôi</a>
            @endauth
            <a class="button" href="{{ route('home') }}#san-pham">Tiếp tục mua hàng</a>
        </footer>
    </div>
</section>
@endsection
