@props(['status' => null])
<span class="receipt-status {{ $status }}">
    {{ match ($status) {
        'pending' => 'Chờ duyệt hủy',
        'approved' => 'Đã hủy',
        'rejected' => 'Yêu cầu hủy bị từ chối',
        default => 'Đã xác nhận',
    } }}
</span>
