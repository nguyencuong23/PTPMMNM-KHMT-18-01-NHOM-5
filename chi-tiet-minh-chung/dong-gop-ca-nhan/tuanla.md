Nhóm 5
Họ tên: Lã Anh Tuấn
Đề tài: Xây dựng web bán hàng gợi ý sản phẩm mua kèm (Đề 1)

Quy tắc nhánh:
tuanla/*
tuanla/feat/*
tuanla/fix/*
tuanla/chore/*
tuanla/docs/*

Mô tả đóng góp:
- Phát triển **Phần 1 — Mục 3: Biểu mẫu thêm và sửa sản phẩm** trong khu vực quản trị:
  - Thiết kế và triển khai một biểu mẫu dùng chung cho cả hai thao tác thêm mới và chỉnh sửa sản phẩm.
  - Ở chế độ thêm mới: cho phép nhập mã hàng (`stock_code`), tên sản phẩm (`name`) và đơn giá (`unit_price`).
  - Ở chế độ sửa: chỉ hiển thị mã hàng để xem, khóa không cho chỉnh sửa trên giao diện và đảm bảo phía Laravel chỉ cập nhật `name` và `unit_price` (kể cả khi request gửi lên có kèm `stock_code`).
  - Hiển thị thông báo lỗi kiểm tra hợp lệ (thiếu dữ liệu, trùng mã hàng, đơn giá không hợp lệ) ngay dưới từng ô nhập; lưu thành công điều hướng về trang danh sách sản phẩm và chuẩn hóa `returnParams` giữ trạng thái quay về.

Vai trò trong kiến trúc hệ thống:
- Phụ trách các khối được tô **màu Xanh lá (`#D5E8D4` / viền `#82B366`)** trong sơ đồ [kien-truc-he-thong.drawio](../../docs/kien-truc-he-thong.drawio) (tab **`Tuan-tuanla`** và tab **`Tong-quan-nhom-5`**):
  - **Người dùng (Web)**: Biểu mẫu dùng chung Thêm / Sửa sản phẩm (khu vực quản trị).
  - **Ứng dụng PHP (Laravel)**: Xử lý lưu/cập nhật biểu mẫu sản phẩm, kiểm tra hợp lệ dữ liệu (`ProductRequest`) và bảo vệ trường `stock_code` khi chỉnh sửa.
