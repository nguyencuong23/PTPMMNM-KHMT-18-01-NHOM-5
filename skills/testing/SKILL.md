---
name: testing
description: Hướng dẫn viết và chạy kiểm thử tự động cho dự án FIT4111 nhóm 5 (PHPUnit trong app-php/, Node test cho JS, pytest cho Python và kiểm thử tích hợp ca 10 hóa đơn PHP–Python). Dùng mỗi khi thêm tính năng, sửa lỗi hoặc trước khi mở PR vào dev/main.
---

# Kiểm thử dự án FIT4111 Nhóm 5

Đảm bảo mọi thay đổi ở Laravel, JavaScript, Python và luồng tích hợp PHP–Python đều được kiểm thử tự động trên môi trường cô lập, đáp ứng tiêu chí **Kiểm thử và sửa lỗi** trong rubric của `docs/DE_TAI_BTL_KHMT.pdf`.

Trả lời bằng tiếng Việt. Chỉ báo cáo test đã trực tiếp chạy sau lần sửa cuối cùng.

## Môi trường kiểm thử an toàn

- **Laravel (`app-php/`):** File `app-php/phpunit.xml` đã ép sẵn môi trường cô lập:
  - `APP_ENV=testing`
  - `DB_CONNECTION=sqlite` với `DB_DATABASE=:memory:` (`force="true"`)
  - `MAIL_MAILER=array`, `SESSION_DRIVER=array`, `CACHE_STORE=array`, `QUEUE_CONNECTION=sync`
  - Luôn dùng `RefreshDatabase` và factory/dữ liệu tạo ngay trong test; **không** kết nối CSDL phát triển thật hay chạy lệnh import trên file dữ liệu lớn trong test tự động.
- **Python (`service-python/` khi có):** Dùng dữ liệu giả/tập 10 hóa đơn mẫu cố định trong test, không đọc `.env` thật hay gọi mạng ngoài.
- **Dữ liệu an toàn:** Tuyệt đối không đưa `CustomerID` hoặc dữ liệu cá nhân vào fixture test.

## Lệnh chạy kiểm thử thực tế

- **Chạy toàn bộ PHPUnit** (từ `app-php/`):
  ```bash
  php artisan test
  ```
- **Chạy lọc theo file hoặc tên test** (từ `app-php/`):
  ```bash
  php artisan test --filter=ProductRequestTest
  ```
- **Chạy test JavaScript thuần** (từ `app-php/` khi có):
  ```bash
  node --test tests/JavaScript/admin-products.test.mjs
  ```
- **Chạy test Python** (từ `service-python/` khi có):
  ```bash
  pytest
  ```

## Ma trận ca kiểm thử bắt buộc theo 5 phần

Khi viết code hoặc sửa lỗi ở phần nào, phải có đủ test cho các nhóm ca dưới đây:

### 1. Phân quyền & Tài khoản (xuyên suốt Phần 1, 2, 5, DEMO)
- Khách chưa đăng nhập (`guest`) và tài khoản thường (`user`) bị từ chối khi gọi mọi route quản trị (`/admin/*`, xem lịch sử nhập CSV, chi tiết cặp mua cùng, tính lại luật) — kiểm tra cả truy cập trực tiếp URL.
- Tài khoản chủ cửa hàng (`owner`) thao tác được đầy đủ.
- Đăng ký trùng email/tên báo lỗi ngay trong form; quên mật khẩu giới hạn yêu cầu và thu hồi token đúng quy định.

### 2. Phần 1 — Quản lý gian hàng
- Tạo sản phẩm hợp lệ mặc định `is_active = true`; validate dữ liệu thiếu, trùng `stock_code`, giá biên (`0`, `0.01`, giá âm, vượt mức).
- Sửa sản phẩm: dù request POST/PUT gửi kèm `stock_code` khác, backend Laravel vẫn giữ nguyên `stock_code` cũ và chỉ cập nhật `name`, `unit_price`.
- Ẩn mềm sản phẩm (`is_active = false`): trang quản trị vẫn thấy, trang chủ và API gợi ý loại bỏ, nhưng hóa đơn cũ vẫn tra được.

### 3. Phần 2 — Nhập CSV & Lịch sử bán
- Xem trước CSV **không** ghi bản ghi vào `invoices`/`invoice_items`.
- Lọc đúng dòng lỗi, hóa đơn hủy, dòng trả hàng và mã phí (`POST`, `C2`, `DOT`, `M`, `AMAZONFEE`, `S`, `B`, `BANK CHARGES`).
- Xác nhận nhập gom đúng các dòng hợp lệ cùng `InvoiceNo` vào một hóa đơn; mở lại chi tiết hóa đơn vẫn hiển thị dòng hàng dù sản phẩm đã ẩn ở Phần 1.

### 4. Phần 3 — Giỏ hàng & Lập đơn thử
- Đổi giá trong bảng `products` trước khi xác nhận → giỏ hàng tự tính lại tổng tiền theo giá hiện hành.
- Xác nhận đơn: kiểm tra món còn `is_active = true`; lưu `orders` và `order_items` nhất quán; chỉ xóa giỏ khi lưu thành công (nếu thất bại phải giữ giỏ).
- Đổi giá trong `products` **sau** khi đã tạo đơn → trang chi tiết đơn đã lưu vẫn giữ nguyên đơn giá và tổng tiền lúc xác nhận.

### 5. Phần 4, Phần 5 & DEMO — Gợi ý PHP–Python
- Dùng `Http::fake()` kiểm tra: giỏ rỗng, mã hàng mới chưa có lịch sử (hiện *Chưa có gợi ý*), sản phẩm đã ẩn hoặc đã nằm trong giỏ bị lọc bỏ, chỉ giữ tối đa 3 món đang bán.
- Mô phỏng Python lỗi HTTP 500 hoặc timeout: giỏ hàng vẫn thao tác được bình thường, hiển thị thông báo kèm thử lại; khi tính lại luật thất bại phải giữ nguyên bộ luật cũ đang dùng.
- Phần 5: mỗi hóa đơn chỉ tính một lần, không tính đơn mô phỏng `orders` vào luật; thêm 1 hóa đơn hợp lệ rồi tính lại giúp cặp mẫu tăng từ 6 lên 7.
- **Ca tích hợp tự động 10 hóa đơn (bắt buộc để đạt rubric):** Chạy qua PHP–Python với bộ 10 hóa đơn mẫu (6 hóa đơn có cả bàn chải và kem đánh răng, 2 chỉ bàn chải, 2 chỉ kem đánh răng) → giỏ có bàn chải phải gợi ý kem đánh răng → thêm kem đánh răng thì gợi ý đó biến mất.

## Quy tắc viết test có giá trị (chống test giả)

1. **Sửa lỗi phải kèm test hồi quy:** Trước khi sửa bug, viết test tái hiện đúng ca lỗi (xem test fail), sửa code rồi chạy lại cho đến khi PASS (đặc biệt để minh chứng mục *Sửa lỗi có minh chứng* trong rubric).
2. **Không viết assertion rỗng:** Ngoài `assertOk()` / `assertRedirect()`, phải kiểm tra dữ liệu thực tế trong DB (`assertDatabaseHas` / `assertDatabaseMissing`), session/giỏ hàng, thông báo lỗi đúng trường (`assertSessionHasErrors`) hoặc nội dung trả về (`assertSee`).
3. **Không mock luôn logic cần test:** Chỉ mock ranh giới ngoài (ví dụ HTTP call tới Python trong Unit/Feature test cô lập); với ca tích hợp 10 hóa đơn cuối kỳ phải chạy qua dịch vụ Python thật.
4. **Không tự skip hoặc nới lỏng assertion** để làm test xanh.

## Mẫu báo cáo kiểm thử

```markdown
## Kết quả kiểm thử
**Phạm vi:** <Phần / PR / Bug>
**Môi trường:** <PHPUnit SQLite :memory: / Node test / pytest / Tích hợp PHP–Python>

| Thành phần | Lệnh đã chạy | Kết quả | Ghi chú |
| --- | --- | --- | --- |
| Laravel Feature | `php artisan test --filter=...` | PASS (x tests, y assertions) | ... |
| JavaScript | `node --test ...` | PASS / Chưa chạy | ... |
| Python / Tích hợp | `pytest` / script 10 hóa đơn | PASS / Chưa có service-python | ... |
```
