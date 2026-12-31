<section class="order-panel" aria-labelledby="order-status-title">
    <h2 id="order-status-title">Trạng thái hiện tại</h2>
    @php
        $steps = ['pending'=>'Đã đặt', 'confirmed'=>'Xác nhận', 'preparing'=>'Chuẩn bị', 'shipping'=>'Đang giao', 'delivered'=>'Đã giao', 'completed'=>'Hoàn tất'];
        $current = array_search($order->status, array_keys($steps), true);
    @endphp
    @if ($current !== false)
        <ol class="order-steps" aria-label="Tiến trình đơn hàng">
            @foreach($steps as $state => $label)
                <li @class(['done'=>$loop->index < $current]) @if ($state===$order->status) aria-current="step" @endif>{{ $label }}</li>
            @endforeach
        </ol>
    @elseif(in_array($order->status, ['cancelled','delivery_failed'], true))
        <strong class="order-error">{{ $order->statusLabel($cancellation?->status) }}</strong>
    @endif
    <dl class="order-details-grid">
        <div><dt>Đơn hàng</dt><dd>{{ $order->statusLabel($cancellation?->status) }}</dd></div>
        <div><dt>Vận chuyển</dt><dd>{{ $order->shippingLabel() }}</dd></div>
        <div><dt>Thanh toán</dt><dd>{{ $order->paymentLabel() }}</dd></div>
        @if ($order->tracking_code)
            <div><dt>Mã vận đơn</dt><dd>{{ $order->tracking_code }}</dd></div>
        @endif
    </dl>
    @if ($cancellation)
        <div class="order-cancel-status">
            <x-order-state :status="$cancellation->status" />
            <p>{{ $cancellation->reason }}</p>
            @if ($cancellation->status === 'pending')
                <p class="muted">Cửa hàng sẽ xem xét yêu cầu trước khi hủy đơn.</p>
            @endif
        </div>
    @endif
</section>

@if ($order->recipient_name !== null)
    <section class="order-panel" aria-labelledby="order-recipient-title">
        <h2 id="order-recipient-title">Thông tin nhận hàng</h2>
        <dl class="order-details-grid">
            <div><dt>Người nhận</dt><dd>{{ $order->recipient_name }}</dd></div>
            <div><dt>Điện thoại</dt><dd>{{ $order->phone }}</dd></div>
            <div><dt>Địa chỉ</dt><dd>{{ $order->address }}, {{ $order->ward }}, {{ $order->province }}</dd></div>
            <div><dt>Phương thức giao</dt><dd>{{ $order->shipping_method }}</dd></div>
            <div><dt>Phương thức thanh toán</dt><dd>{{ $order->paymentMethodLabel() }}</dd></div>
            @if ($order->note)
                <div><dt>Ghi chú giao hàng</dt><dd>{{ $order->note }}</dd></div>
            @endif
        </dl>
    </section>
@endif

<section class="order-panel" aria-labelledby="order-products-title">
    <h2 id="order-products-title">Sản phẩm đã đặt</h2>
    <ul class="order-product-list">
        @foreach ($items as $item)
            <li class="order-product-line">
                <div>
                    <strong>{{ $item->product_name }}</strong>
                    <p class="muted">SKU {{ $item->stock_code }} @if($item->variant_label) · {{ $item->variant_label }} @endif</p>
                </div>
                <div class="order-product-amount">
                    <p>{{ trim($item->quantity." ".$item->unit) }} × {{ App\Cart::display($item->unit_price) }}</p>
                    <strong>{{ App\Cart::display($item->lineTotal()) }}</strong>
                </div>
            </li>
        @endforeach
    </ul>
    <dl class="order-totals">
        @if ($order->shipping_fee !== null)
            <div><dt>Tạm tính</dt><dd>{{ App\Cart::display($items->sum(fn ($item) => $item->lineTotal())) }}</dd></div>
            <div><dt>Phí vận chuyển</dt><dd>{{ App\Cart::display($order->shipping_fee) }}</dd></div>
        @endif
        @if ((float) ($order->discount_amount ?? 0) > 0)
            <div>
                <dt>Giảm giá @if ($order->voucher_code)<span class="order-voucher-code">({{ $order->voucher_code }})</span>@endif</dt>
                <dd class="order-discount-amount">-{{ App\Cart::display((string) $order->discount_amount) }}</dd>
            </div>
        @endif
        <div class="order-grand-total"><dt>Tổng tiền</dt><dd>{{ App\Cart::display($order->total_amount) }}</dd></div>
    </dl>
</section>
