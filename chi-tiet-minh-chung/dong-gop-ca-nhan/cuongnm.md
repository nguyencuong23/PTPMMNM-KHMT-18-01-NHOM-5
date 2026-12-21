Nhóm 5
Họ tên: Nguyễn M. Cường *(cập nhật đủ tên đệm nếu cần)*
Đề tài: Xây dựng web bán hàng gợi ý sản phẩm mua kèm (Đề 1)

Quy tắc nhánh:
cuongnm/*
cuongnm/feat/*
cuongnm/fix/*
cuongnm/chore/*
cuongnm/docs/*

Mô tả đóng góp:
- Khởi tạo nền tảng dự án, xây dựng hệ thống xác thực/phân quyền (`auth`, `owner`), thông báo giao diện (`x-toast`) và thiết kế bảng `products` (Phần 1 — Mục 1).
- Phát triển **Phần 2 — Nhập và xem lịch sử bán**:
  - Tạo bảng `invoices` và `invoice_items` lưu mã hóa đơn, ngày hóa đơn, mã hàng, số lượng và đơn giá tại thời điểm bán.
  - Xây dựng màn hình tải CSV và xem trước: thống kê số hóa đơn sẽ nhập, số dòng hợp lệ và chi tiết dòng lỗi; lọc bỏ dòng thuộc hóa đơn hủy, dòng trả hàng và các mã phí/kế toán (`POST`, `C2`, `DOT`, `M`, `AMAZONFEE`, `S`, `B`, `BANK CHARGES`).
  - Triển khai nút Xác nhận nhập gom các dòng hợp lệ theo `InvoiceNo` vào CSDL, trang Lịch sử bán và trang chi tiết hóa đơn (giữ hiển thị dòng hàng cũ kể cả khi sản phẩm đã bị ẩn).
- Phát triển **Phần 4 — Gợi ý ngay trong giỏ hàng**:
  - Xây dựng dịch vụ Python khai phá luật kết hợp từ hóa đơn lịch sử (dữ liệu từ Phần 2), nhận danh sách mã hàng trong giỏ và trả về mã hàng gợi ý.
  - Kết nối giỏ hàng Laravel với dịch vụ Python qua HTTP/JSON; đối chiếu bảng `products` để giữ tối đa 3 món đang bán và chưa có trong giỏ.
  - Hiển thị khối **Thường mua cùng** trên trang giỏ hàng (tên, đơn giá, nút *Thêm vào giỏ* cập nhật lại giỏ, tổng tiền và danh sách gợi ý), xử lý rõ trạng thái *Chưa có gợi ý* và fallback/thử lại khi dịch vụ Python lỗi hoặc quá thời gian chờ.

Vai trò trong kiến trúc hệ thống:
- Phụ trách các khối được tô **màu Xanh dương (`#DAE8FC` / viền `#6C8EBF`)** trong sơ đồ [kien-truc-he-thong.drawio](../../docs/kien-truc-he-thong.drawio) (tab **`Cuong-cuongnm`** và tab **`Tong-quan-nhom-5`**):
  - **Người dùng (Web)**: Giao diện nhập CSV & Lịch sử bán; khối *Thường mua cùng* trên trang giỏ hàng.
  - **Ứng dụng PHP (Laravel)**: Xác thực & phân quyền (`auth`/`owner`), thông báo `x-toast`; Controller/Service nhập CSV & lịch sử hóa đơn; tích hợp gọi API Python & lọc tối đa 3 sản phẩm đang bán.
  - **Dịch vụ Python**: API khai phá luật kết hợp và trả gợi ý sản phẩm mua kèm.
  - **Nhập dữ liệu & CSDL**: Nạp bộ dữ liệu UCI Online Retail; bảng `products`, `invoices`, `invoice_items`.
  - **Đầu ra dùng lại**: Cung cấp khối *Thường mua cùng* qua Web / API.
