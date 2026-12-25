# Thống nhất quy tắc nhánh và phân công đóng góp — Nhóm 5

- **Lớp**: KHMT 18-01
- **Học phần**: Phát triển phần mềm mã nguồn mở (FIT4111)
- **Nhóm**: Nhóm 5
- **Đề tài**: Đề 1 — *Xây dựng web bán hàng gợi ý sản phẩm mua kèm*

---

## 1. Thống nhất quy tắc đặt tên nhánh Git

### 1.1 Nhánh chính của dự án
- `main`: Phiên bản ổn định dùng để phát hành (release tag). Chỉ nhận Pull Request (PR) từ `dev`, **không push trực tiếp**.
- `dev`: Nhánh tích hợp chính để review và gộp các thay đổi của thành viên trước khi đưa lên `main`, **không push trực tiếp**.

### 1.2 Quy tắc nhánh cá nhân (bắt buộc)
Mỗi thành viên dùng **tiền tố định danh cá nhân (`<prefix>`)** thống nhất khi tạo nhánh từ `origin/dev`:

```text
<prefix>/*
<prefix>/feat/*    # Phát triển tính năng mới
<prefix>/fix/*     # Sửa lỗi
<prefix>/chore/*   # Khởi tạo dự án, cấu hình, dữ liệu mẫu, dọn dẹp
<prefix>/docs/*    # Cập nhật tài liệu
```

---

## 2. Bảng định danh nhánh, phân công & màu sắc sơ đồ kiến trúc

| STT | Thành viên | Prefix nhánh | Nhánh mẫu | Phần phụ trách chính | Màu trên draw.io | File đóng góp cá nhân |
| :-: | --- | --- | --- | --- | --- | --- |
| 1 | **Nguyễn M. Cường** *(cập nhật đủ tên đệm nếu cần)* | `cuongnm/*` | `cuongnm/feat/*`<br>`cuongnm/fix/*`<br>`cuongnm/chore/*`<br>`cuongnm/docs/*` | Nền tảng hệ thống (xác thực/phân quyền, toast, bảng `products`), **Phần 2** (nhập CSV & lịch sử bán), **Phần 4** (gợi ý Python & khối *Thường mua cùng* trong giỏ) | Xanh dương<br>`#DAE8FC` / `#6C8EBF` | [cuongnm.md](./dong-gop-ca-nhan/cuongnm.md) |
| 2 | **La Anh Tuấn** | `tuanla/*` | `tuanla/feat/*`<br>`tuanla/fix/*`<br>`tuanla/chore/*`<br>`tuanla/docs/*` | **Phần 1 — Mục 3**: Biểu mẫu dùng chung thêm và sửa sản phẩm (validate dữ liệu, khóa sửa `stock_code` ở giao diện & backend Laravel, chuẩn hóa `returnParams`) | Xanh lá<br>`#D5E8D4` / `#82B366` | [tuanla.md](./dong-gop-ca-nhan/tuanla.md) |
| 3 | **Đặng Thế Việt** | `vietdt/*` | `vietdt/feat/*`<br>`vietdt/fix/*`<br>`vietdt/chore/*`<br>`vietdt/docs/*` | **Phần 1 — Mục 2 & 4**: Trang danh sách sản phẩm quản trị (tìm kiếm, phân trang, xem cả món đã ẩn), thao tác ẩn mềm (`is_active = false`) và đồng bộ hiển thị trang chủ | Cam nhạt<br>`#FFE6CC` / `#D79B00` | [vietdt.md](./dong-gop-ca-nhan/vietdt.md) |
| 4 | **Phạm Thị Hồng Chúc** | `chucpth/*` | `chucpth/feat/*`<br>`chucpth/fix/*`<br>`chucpth/chore/*`<br>`chucpth/docs/*` | **Phần 3**: Trang chi tiết sản phẩm, giỏ hàng (session Laravel, cập nhật số lượng, tính lại tổng theo giá hiện hành), lưu đơn mô phỏng (`orders`, `order_items`) và xem chi tiết đơn đã lưu | Tím nhạt<br>`#E1D5E7` / `#9673A6` | [chucpth.md](./dong-gop-ca-nhan/chucpth.md) |

---

## 3. Quy trình làm việc với nhánh & Pull Request

1. Cập nhật `origin/dev` mới nhất và tách nhánh theo đúng prefix cá nhân:
   ```bash
   git fetch origin
   git switch -c <prefix>/feat/<ten-tinh-nang> origin/dev
   ```
2. Viết mã, cập nhật kiểm thử (PHPUnit / pytest), kiểm tra trước khi commit.
3. Đẩy nhánh cá nhân lên GitHub:
   ```bash
   git push origin <prefix>/feat/<ten-tinh-nang>
   ```
4. Tạo Pull Request **từ `<prefix>/...` vào `dev`**, mô tả rõ thay đổi, cách kiểm thử và gắn issue liên quan (`Closes #<số>` nếu có).
5. Thành viên khác review ở tab *Files changed* và chạy thử trước khi merge vào `dev`.
6. Khi `dev` ổn định và hoàn tất kiểm thử tích hợp, mở PR từ `dev` vào `main`.

---

## 4. Hướng dẫn sử dụng sơ đồ kiến trúc (`kien-truc-he-thong.drawio`)

File [kien-truc-he-thong.drawio](../docs/kien-truc-he-thong.drawio) chứa **5 tab (diagram)** chuẩn XML của draw.io, bám sát sơ đồ kiến trúc Đề 1 trong tài liệu `docs/DE_TAI_BTL_KHMT.pdf`:

1. **`Tong-quan-nhom-5`**: Tổng quan toàn bộ kiến trúc hệ thống, tô đủ 4 màu theo phân công của cả 4 thành viên kèm bảng chú thích.
2. **`Cuong-cuongnm`**: Chỉ tô màu **Xanh dương** các khối do Cường phụ trách (các khối còn lại để xám nhạt).
3. **`Tuan-tuanla`**: Chỉ tô màu **Xanh lá** khối biểu mẫu thêm/sửa sản phẩm do Tuấn phụ trách.
4. **`Viet-vietdt`**: Chỉ tô màu **Cam nhạt** các khối danh sách sản phẩm quản trị & ẩn mềm trên trang chủ do Việt phụ trách.
5. **`Chuc-chucpth`**: Chỉ tô màu **Tím nhạt** các khối chi tiết sản phẩm, giỏ hàng và đặt hàng do Chúc phụ trách.

### Cách mở và xuất ảnh nộp bài
Mở [ảnh tổng quan](../docs/kien-truc-he-thong.png) để xem nhanh. Để chỉnh sửa, tải tệp trong mục 4, mở bằng draw.io, chọn tab rồi chọn **File → Export as → PNG**.

Bản tham khảo cũ trên Drive: https://drive.google.com/file/d/1EuLQj3R40vv10TA7FAuWuKSBqdkNJNHu/view?usp=drive_link
