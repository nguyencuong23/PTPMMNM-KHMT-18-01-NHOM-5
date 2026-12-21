Nhóm 5
Họ tên: Phạm Thị Hồng Chúc
Đề tài: Xây dựng web bán hàng gợi ý sản phẩm mua kèm (Đề 1)

Quy tắc nhánh:
chucpth/*
chucpth/feat/*
chucpth/fix/*
chucpth/chore/*
chucpth/docs/*

Mô tả đóng góp:
- Phát triển **Phần 3 — Mua hàng và lập đơn thử**:
  - Nối danh sách sản phẩm đang bán trên trang chủ (từ Phần 1) với trang chi tiết sản phẩm: hiển thị tên, đơn giá và nút *Thêm vào giỏ*.
  - Xây dựng trang giỏ hàng lưu bằng session Laravel: hiển thị tên, đơn giá, số lượng, thành tiền từng món và tổng tiền toàn giỏ; hỗ trợ tăng, giảm số lượng hoặc xóa món khỏi giỏ; mỗi lần giỏ thay đổi, Laravel lấy giá hiện hành từ bảng `products` để tính lại tổng tiền.
  - Tạo bảng `orders` (mã đơn, tổng tiền, thời điểm lập đơn) và `order_items` (mặt hàng, số lượng, đơn giá tại thời điểm xác nhận).
  - Xử lý thao tác *Xác nhận đơn* mô phỏng: kiểm tra các món còn trạng thái đang bán, tính lại tổng tiền theo giá hiện hành, lưu đơn cùng các dòng hàng, xóa giỏ và chuyển hướng sang trang chi tiết đơn vừa tạo.
  - Xây dựng trang chi tiết đơn đã lưu cho phép khách mở lại theo mã đơn; đảm bảo đơn giá và tổng tiền đã lưu trong đơn được giữ nguyên ngay cả khi giá sản phẩm thay đổi sau này.

Vai trò trong kiến trúc hệ thống:
- Phụ trách các khối được tô **màu Tím nhạt (`#E1D5E7` / viền `#9673A6`)** trong sơ đồ [kien-truc-he-thong.drawio](../../docs/kien-truc-he-thong.drawio) (tab **`Chuc-chucpth`** và tab **`Tong-quan-nhom-5`**):
  - **Người dùng (Web)**: Trang chi tiết sản phẩm, trang giỏ hàng (thêm/sửa/xóa số lượng) và trang chi tiết đơn hàng đã lưu.
  - **Ứng dụng PHP (Laravel)**: Quản lý giỏ hàng bằng session Laravel, tính lại tổng tiền theo giá hiện hành, kiểm tra trạng thái đang bán và xử lý xác nhận lưu đơn mô phỏng.
  - **CSDL / Kho tệp**: Bảng `orders` và `order_items`.
