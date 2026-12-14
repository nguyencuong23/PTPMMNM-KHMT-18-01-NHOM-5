# Thông báo sau khi gửi biểu mẫu

- Các trang Blade dùng component `x-toast` chung cho thông báo sau khi gửi biểu mẫu. Toast nằm ở góc trên bên phải, tự đóng sau 3 giây và tạm dừng khi người dùng rê chuột hoặc đưa focus vào.
- Nếu dữ liệu nhập không hợp lệ, layout chung hiển thị toast “Vui lòng kiểm tra các trường được báo lỗi.” Lỗi cụ thể vẫn hiển thị dưới ô tương ứng để người dùng biết cần sửa gì.
- Nếu thao tác thất bại và có thông báo cụ thể, controller chuyển hướng kèm `with('error', $message)`. Thông báo nêu vấn đề và cách xử lý nếu có.
- Nếu xác định thao tác đã thất bại nhưng chưa có thông báo cụ thể, dùng `with('error', 'Đã xảy ra lỗi. Vui lòng thử lại sau.')`. Controller phải gửi trạng thái lỗi để layout có căn cứ hiển thị toast.
- Riêng form đăng ký và đăng nhập, hiển thị lỗi ngay trong form. Thông báo thành công sau khi chuyển trang vẫn dùng toast.

# Thư mục skills/

- Thư mục `skills/` ở gốc repo chỉ là tài liệu tạm để nộp bài. KHÔNG đọc, không áp dụng và không chỉnh sửa các tệp trong `skills/` trừ khi người dùng yêu cầu trực tiếp.
