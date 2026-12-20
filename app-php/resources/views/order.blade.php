@extends('layouts.owner')
@section('title', 'Đơn hàng '.$order->order_code)
@push('scripts')
    <link rel="stylesheet" href="{{ asset('catalog.css') }}?v={{ filemtime(public_path('catalog.css')) }}">
@endpush
@section('content')
<section class="wrap storefront receipt">
    <nav class="mp-breadcrumb" aria-label="Đường dẫn">
        <a href="{{ route('home') }}">Trang chủ</a>
        <span aria-hidden="true">/</span>
        @auth
            <a href="{{ route('orders.index') }}">Đơn mua</a>
            <span aria-hidden="true">/</span>
        @endauth
        <span aria-current="page">{{ $order->order_code }}</span>
    </nav>

    <header class="receipt-heading">
        <h1>Chi tiết đơn hàng</h1>
        <x-order-state :status="$cancellation?->status" />
    </header>

    {{-- Order Progress Timeline --}}
    @php
        $cancelStatus = $cancellation?->status;
        $steps = match ($cancelStatus) {
            'pending' => [
                ['label' => 'Đã đặt hàng', 'state' => 'done'],
                ['label' => 'Chờ duyệt hủy', 'state' => 'warn'],
                ['label' => 'Hoàn tất xử lý', 'state' => 'pending'],
            ],
            'approved' => [
                ['label' => 'Đã đặt hàng', 'state' => 'done'],
                ['label' => 'Đã gửi yêu cầu hủy', 'state' => 'done'],
                ['label' => 'Đơn đã được hủy', 'state' => 'error'],
            ],
            'rejected' => [
                ['label' => 'Đã đặt hàng', 'state' => 'done'],
                ['label' => 'Từ chối yêu cầu hủy', 'state' => 'warn'],
                ['label' => 'Đơn tiếp tục hiệu lực', 'state' => 'done'],
            ],
            default => [
                ['label' => 'Đã đặt hàng', 'state' => 'done'],
                ['label' => 'Đã xác nhận đơn', 'state' => 'done'],
                ['label' => 'Đang chuẩn bị giao', 'state' => 'active'],
            ],
        };
    @endphp
    <ol class="order-timeline" aria-label="Tiến trình đơn hàng">
        @foreach ($steps as $i => $step)
            <li class="order-step is-{{ $step['state'] }}">
                <span class="order-step-dot" aria-hidden="true">{{ $i + 1 }}</span>
                <span class="order-step-label">{{ $step['label'] }}</span>
            </li>
        @endforeach
    </ol>
    <dl class="receipt-meta">
        <div>
            <dt>Mã đơn hàng</dt>
            <dd>{{ $order->order_code }}</dd>
        </div>
        <div>
            <dt>Thời gian đặt hàng</dt>
            <dd>{{ $order->formattedOrderedAt() }}</dd>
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
