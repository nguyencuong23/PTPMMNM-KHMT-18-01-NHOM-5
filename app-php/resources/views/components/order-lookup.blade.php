@props(['action', 'compact' => false])
<form action="{{ $action }}" method="get" class="admin-lookup">
    <div class="field">
        <label for="order-code">Tra cứu đơn hàng</label>
        <input id="order-code" name="code" placeholder="{{ $compact ? 'Tra cứu mã đơn…' : 'Nhập mã DH-…' }}" maxlength="32" required>
    </div>
    <button class="button" aria-label="Xem đơn hàng">
        @if ($compact)
            <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                <circle cx="10.5" cy="10.5" r="7.5"/><path d="m16 16 5 5"/>
            </svg>
        @else
            Xem đơn hàng
        @endif
    </button>
</form>
