@props(['action'])
<form action="{{ $action }}" method="get" class="admin-lookup">
    <div class="field">
        <label for="order-code">Tra cứu đơn hàng</label>
        <input id="order-code" name="code" placeholder="Nhập mã DH-…" maxlength="32" required>
    </div>
    <button class="button">Xem đơn hàng</button>
</form>
