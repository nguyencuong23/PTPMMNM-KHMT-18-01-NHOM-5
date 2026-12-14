# Thông báo sau khi gửi biểu mẫu

- Các trang Blade dùng component `x-toast` chung cho thông báo sau khi gửi biểu mẫu. Toast nằm ở góc trên bên phải, tự đóng sau 3 giây và tạm dừng khi người dùng rê chuột hoặc đưa focus vào.
- Nếu dữ liệu nhập không hợp lệ, layout chung hiển thị toast “Vui lòng kiểm tra các trường được báo lỗi.” Lỗi cụ thể vẫn hiển thị dưới ô tương ứng để người dùng biết cần sửa gì.
- Nếu thao tác thất bại và có thông báo cụ thể, controller chuyển hướng kèm `with('error', $message)`. Thông báo nêu vấn đề và cách xử lý nếu có.
- Nếu xác định thao tác đã thất bại nhưng chưa có thông báo cụ thể, dùng `with('error', 'Đã xảy ra lỗi. Vui lòng thử lại sau.')`. Controller phải gửi trạng thái lỗi để layout có căn cứ hiển thị toast.
- Riêng form đăng ký và đăng nhập, hiển thị lỗi ngay trong form. Thông báo thành công sau khi chuyển trang vẫn dùng toast.

# Thư mục skills/

- Thư mục `skills/` ở gốc repo chỉ là tài liệu tạm để nộp bài. KHÔNG đọc, không áp dụng và không chỉnh sửa các tệp trong `skills/` trừ khi người dùng yêu cầu trực tiếp.

# Kiểm thử trước khi báo xong

- Với mọi thay đổi có giao diện, biểu mẫu, luồng người dùng hoặc JS: không chỉ dựa vào file test tự động (`phpunit`, `node --test`), mà bắt buộc phải chạy ứng dụng và kiểm thử thao tác trực tiếp trên trình duyệt thật (ví dụ nhập liệu, bấm nút, chuyển trang, kiểm tra thông báo lỗi với cả dữ liệu hợp lệ lẫn dữ liệu sai/biên).
- Không được báo đã kiểm thử đầy đủ nếu mới chỉ chạy file test hoặc kiểm tra cú pháp; nếu không mở được trình duyệt hoặc bị chặn môi trường thì phải nêu rõ phần chưa kiểm thử trực tiếp được.
- Ngoại lệ: thay đổi thuần tài liệu hoặc migration/model chưa có giao diện thì không bắt buộc mở trình duyệt, nhưng cần ghi rõ phạm vi đã kiểm tra.
