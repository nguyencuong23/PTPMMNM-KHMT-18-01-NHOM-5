# Checklist dựng base Laravel

- [x] Tạo Laravel trong `app-php/`, lưu `composer.lock`. Cấu hình MySQL qua `.env.example`, bỏ qua `.env` trong Git và tạo `APP_KEY` riêng mỗi máy.
- [ ] Tạo migration `products` gồm mã hàng duy nhất, tên, giá và trạng thái bán. Seed bàn chải, kem đánh răng và một món đã ẩn.
- [ ] Làm trang danh mục bằng Eloquent và Blade. Chỉ lấy món đang bán, hiển thị tên bằng `{{ }}`.
- [x] Làm đăng nhập, đăng xuất cho chủ cửa hàng. Băm mật khẩu, giới hạn lần thử đăng nhập, đổi session ID sau đăng nhập và hủy session khi đăng xuất.
- [x] Bảo vệ `/admin` bằng `auth` + `owner`. Giữ CSRF cho form ghi dữ liệu, dùng Form Request và chỉ lưu trường được phép. Máy chủ quyết định quyền.
- [x] Chạy `php artisan migrate` và `php artisan owner:create` trong `app-php/` trên DB dev. Mở `/admin` để thử đăng nhập.
- [ ] Viết README để bạn khác chạy được từ MySQL rỗng bằng `php artisan migrate --seed`. Khi triển khai, chỉ phục vụ `public/`, bật HTTPS và cookie Secure, đặt `APP_DEBUG=false`.
- [ ] Kiểm thử: danh mục ẩn đúng món, khách vào `/admin` được chuyển tới đăng nhập, tài khoản thiếu quyền nhận 403, chủ cửa hàng vào được.

**Khi chia việc:** giao kèm kiểm tra giá, quyền xem đơn và chống gửi trùng cho phần giỏ hàng; kiểm tra quyền, kích thước và từng dòng cho phần CSV; giữ token phía máy chủ, đặt timeout và lọc kết quả theo `docs/API.md` cho phần gợi ý.
