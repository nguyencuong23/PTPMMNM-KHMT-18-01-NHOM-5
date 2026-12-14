---
name: security
description: Đánh giá bảo mật phòng thủ cho toàn dự án FIT4111 nhóm 5 hoặc một luồng cụ thể. Áp dụng cho PHP, Python, API, giao diện, dữ liệu, mô hình, công cụ, triển khai, phát hành và thành phần mới. Dùng review cho đánh giá chất lượng chung.
---

# Đánh giá bảo mật dự án

## Chọn phạm vi

- Với câu hỏi cụ thể, tệp hoặc diff, chỉ xem luồng liên quan và trả lời trực tiếp bằng tiếng Việt.
- Khi đánh giá toàn dự án, ghi nhận commit, thay đổi cục bộ và lập danh sách các thành phần thực tế từ cây tệp, cấu hình, điểm vào web, API, lệnh, tác vụ nền, script, quy trình build và phát hành. Theo dõi cả dữ liệu đi giữa các thành phần. Đối chiếu báo cáo cũ với mã hiện tại.
- Đọc đề 1 trong `docs/DE_TAI_BTL_KHMT.pdf`, `docs/PHAN_*.txt` và hợp đồng hiện hành để hiểu quyền dự kiến. Lập bảng tác nhân, tài nguyên, kiểm soát, bằng chứng và trạng thái từng luồng. Tách đã xem, chưa xem, ngoài phạm vi và chưa triển khai. Với phần đang thiết kế, chỉ đưa khuyến nghị và tiêu chí kiểm thử.
- Mặc định giữ kết quả trong hội thoại. Chỉ ghi tệp báo cáo khi được yêu cầu. Không sửa mã ứng dụng trong quá trình đánh giá.

## Giới hạn thực thi

Ưu tiên đọc mã. Không đọc giá trị bí mật từ `.env`, sao chép token, đưa dữ liệu cá nhân vào báo cáo, gọi dịch vụ đang triển khai, gửi thư thật hoặc cài phụ thuộc.

Chỉ chạy kiểm thử cục bộ với dữ liệu giả khi hệ điều hành cô lập được mạng ngoài, môi trường, thư mục ghi và tài nguyên. Dùng môi trường rỗng chỉ thêm biến an toàn, mã nguồn và công cụ chỉ đọc, thư mục tạm riêng, giới hạn thời gian, CPU, bộ nhớ, tiến trình và dung lượng. Xác nhận từng thành phần dùng tài nguyên thử riêng. Với bộ test Laravel hiện tại, kiểm tra SQLite `:memory:` và mailer `array`. Nếu thiếu điều kiện, tiếp tục đọc mã và ghi rõ phần cần kiểm chứng. Không chạy lệnh nhập trên dữ liệu thật.

## Đối chiếu các kiểm soát

Chọn các luồng phù hợp và bổ sung mọi thành phần mới phát hiện trong phạm vi. Với mỗi luồng, theo dữ liệu từ nơi nhận đến nơi quyết định quyền, lưu trữ, ghi log và trả kết quả. Đường dẫn Laravel dưới đây tính từ `app-php/` và chỉ là ví dụ.

| Luồng | Bằng chứng cần đối chiếu |
| --- | --- |
| Phân quyền quản trị | Đọc `routes/web.php`, đăng ký middleware trong `bootstrap/app.php`, `app/Http/Middleware/EnsureOwner.php` và `tests/Feature/OwnerAuthenticationTest.php`. Phân biệt khách, người dùng thường và chủ cửa hàng. Kiểm tra cả quyền xem và ghi ở máy chủ. |
| Tài khoản | Đọc `SessionController`, `RegisterController`, `PasswordResetController` trong `app/Http/Controllers/` và các test tương ứng. Đối chiếu vòng đời phiên, quyền được cấp khi đăng ký, giới hạn yêu cầu, thời hạn và việc thu hồi mã đặt lại mật khẩu. |
| Sản phẩm | Theo route đến cả `ProductController` và `Admin/ProductController`. Đối chiếu trường được phép trong `ProductRequest` với trường được ghi vào `app/Models/Product.php` và điều kiện hiển thị sản phẩm đã ẩn. |
| Biểu mẫu và hiển thị | Theo dữ liệu từ form hoặc lệnh nhập đến `resources/views/` và JavaScript. Đối chiếu bảo vệ CSRF, cách hiển thị tên sản phẩm, thông báo lỗi và dữ liệu đưa vào toast với ngữ cảnh HTML hoặc JavaScript. |
| CSV và lịch sử bán | Đối chiếu quyền xem trước, xác nhận nhập, tra cứu hóa đơn và xử lý tệp tạm. Kiểm tra dữ liệu được xác nhận đúng với bản xem trước của người thao tác. |
| Giỏ và đơn thử | Xác định quy tắc truy cập đơn theo mã hoặc phiên từ đặc tả. Kiểm tra quyền xem đơn và việc máy chủ tự tính giá, số lượng, tổng tiền trước khi lưu. |
| PHP, Python và ứng dụng độc lập | Đối chiếu hợp đồng HTTP/JSON hai phía, dữ liệu tối thiểu được gửi, quyền gọi từng thao tác và nội dung lỗi. Phân biệt số hóa đơn mua cùng được hiển thị cho khách với danh sách mã hóa đơn dành cho chủ cửa hàng. |
| Cập nhật bộ luật | Kiểm tra ai được yêu cầu tính lại, nguồn dữ liệu được chấp nhận, quyền ghi phiên bản và tính toàn vẹn của bộ luật khi cập nhật lỗi. |
| Cài đặt và bàn giao | Xem cấu hình mẫu, script, phụ thuộc, quy trình tự động, dữ liệu mẫu và tệp phát hành. Kiểm tra phạm vi quyền và việc loại bỏ bí mật, trường khách hàng như `CustomerID` khỏi đầu ra chia sẻ. |

## Phân loại bằng chứng

1. Nêu ai thực hiện hành động, tài nguyên nào cần bảo vệ, quy tắc dự kiến và kết quả được mã nguồn chứng minh. Kiểm tra lại middleware, mặc định framework và test có thể bác bỏ nhận định. Gộp các biểu hiện cùng nguyên nhân.
2. Dùng `confirmed` khi chứng minh được hành động vượt quyền hoặc tác động bảo mật cụ thể. Chỉ nhóm này có mức độ nghiêm trọng. Xếp mức theo phạm vi thiệt hại đã chứng minh và điều kiện xảy ra.
3. Dùng `needs_validation` khi thiếu dữ kiện quyết định. Nêu chính xác cấu hình hoặc hành vi cần xác nhận và cách kiểm tra an toàn bằng dữ liệu giả. Không suy đoán cấu hình triển khai từ `.env.example`.
4. Loại nhận định đã bị bằng chứng bác bỏ. Tách khuyến nghị phòng ngừa khỏi lỗi đã xác nhận. Thiếu một test hoặc một biện pháp bổ sung chưa đủ để kết luận có lỗi bảo mật.

## Báo cáo

Ưu tiên lỗi đã xác nhận theo mức độ ảnh hưởng. Mỗi mục ghi đường dẫn từ gốc repo và số dòng, tác nhân, quy tắc bị vi phạm, bằng chứng, hậu quả, cách sửa nhỏ nhất tại nơi quyết định quyền hoặc xử lý dữ liệu và một test hồi quy. Với phân quyền, nêu cả trường hợp được phép và bị từ chối, kèm trạng thái dữ liệu mong đợi.

Liệt kê riêng phần cần xác minh. Với đánh giá toàn dự án, đính kèm bảng phạm vi và ghi rõ những kiểm thử chưa chạy. Khi không có lỗi được xác nhận, giới hạn kết luận trong phần đã xem.
