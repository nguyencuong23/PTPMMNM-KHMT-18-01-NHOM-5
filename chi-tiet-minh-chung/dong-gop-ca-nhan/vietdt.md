Nhóm 5
Họ tên: Đặng Thế Việt
Đề tài: Xây dựng web bán hàng gợi ý sản phẩm mua kèm (Đề 1)

Quy tắc nhánh:
vietdt/*
vietdt/feat/*
vietdt/fix/*
vietdt/chore/*
vietdt/docs/*

Mô tả đóng góp:
- Phát triển **Phần 1 — Mục 2 & Mục 4: Danh sách sản phẩm quản trị và ẩn sản phẩm trên trang chủ**:
  - Xây dựng trang danh sách sản phẩm trong khu vực quản trị: hiển thị đầy đủ mã hàng (`stock_code`), tên, đơn giá và trạng thái bán (`is_active`), kèm tìm kiếm, lọc theo trạng thái gian hàng và phân trang.
  - Bố trí nút *Thêm sản phẩm* và các nút *Sửa*, *Ẩn* phù hợp theo từng dòng; chủ cửa hàng vẫn quan sát được cả sản phẩm đã ẩn trong danh sách quản trị.
  - Triển khai thao tác ẩn mềm (`is_active = false`), giữ nguyên bản ghi sản phẩm trong cơ sở dữ liệu để các hóa đơn cũ vẫn tra cứu được bình thường (thay vì xóa cứng).
  - Nối điều kiện trạng thái đang bán (`is_active = true`) lên trang chủ (kèm phân trang và tìm kiếm), đảm bảo sản phẩm đã ẩn biến khỏi danh sách mua hàng và làm điều kiện lọc cho khối gợi ý về sau.

Vai trò trong kiến trúc hệ thống:
- Phụ trách các khối được tô **màu Cam nhạt (`#FFE6CC` / viền `#D79B00`)** trong sơ đồ [kien-truc-he-thong.drawio](../../docs/kien-truc-he-thong.drawio) (tab **`Viet-vietdt`** và tab **`Tong-quan-nhom-5`**):
  - **Người dùng (Web)**: Trang danh sách sản phẩm quản trị (tìm kiếm, lọc, nút Thêm/Sửa/Ẩn) và danh sách sản phẩm đang bán trên trang chủ.
  - **Ứng dụng PHP (Laravel)**: Controller/Truy vấn danh sách quản trị, logic ẩn mềm (`is_active = false`) và lọc hiển thị sản phẩm đang bán trên trang chủ.
