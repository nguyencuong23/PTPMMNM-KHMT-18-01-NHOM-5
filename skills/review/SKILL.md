---
name: review
description: Review code, PR, commit, nhánh, tệp hoặc toàn bộ dự án FIT4111 nhóm 5. Kiểm tra nghiệp vụ, tích hợp PHP–Python, giao diện, dữ liệu, kiểm thử, hiệu năng và độ phức tạp trong mọi thành phần hiện tại và bổ sung sau này. Dùng security khi trọng tâm là bảo mật.
---

# Review thay đổi

Mặc định chỉ báo cáo bằng tiếng Việt. Giữ nguyên mã nguồn, index và nhánh hiện tại.

## Xác định phần cần đọc

- Khi được yêu cầu review toàn dự án, lập danh sách thành phần từ cây tệp, cấu hình, điểm vào, tài liệu và test hiện hành, kể cả phần mới ngoài năm luồng ban đầu. Xem cả mã không đổi và các điểm tích hợp. Ghi rõ phiên bản và phạm vi đã kiểm tra. Với yêu cầu theo thay đổi, chỉ mở rộng đến các phần chịu tác động.
- Ưu tiên phạm vi người dùng chỉ định. Với PR, dùng nhánh đích thực tế. Theo `CONTRIBUTING.md`, nhánh tính năng thường vào `dev`, còn bản phát hành đi từ `dev` vào `main`. So sánh từ tổ tiên chung bằng `git diff <base>...<head>`.
- Nếu chưa có phạm vi, xem `git status --short`, `git diff` và `git diff --cached`. Đọc cả tệp mới liên quan chưa được Git theo dõi, bỏ qua bí mật và tệp sinh tự động. Nếu cây làm việc sạch, xem commit gần nhất bằng `git show HEAD`.
- Đọc `AGENTS.md` và các kiểm thử liên quan. Tìm mọi nơi gọi khi chữ ký, dữ liệu trả về, tên route hoặc hành vi thay đổi. Phân biệt lỗi do thay đổi gây ra với lỗi đã tồn tại.

## Lần theo hành vi

Đọc đề 1 trong `docs/DE_TAI_BTL_KHMT.pdf`, các tệp `docs/PHAN_*.txt` liên quan và hợp đồng hiện hành. Phân biệt kế hoạch, phần đã triển khai và tiêu chí của PR. Chỉ nêu phần chưa làm là thiếu sót khi thuộc cam kết đang đánh giá. Nếu đánh giá tiến độ, liệt kê riêng phần còn thiếu.

Theo dữ liệu từ đầu vào qua dịch vụ, CSDL, tác vụ nền đến đầu ra và mọi bên sử dụng. Với thay đổi API, đối chiếu `docs/API.md` nếu có, phía gửi, phía nhận, kiểu dữ liệu, mã lỗi, timeout và thử lại. Với thay đổi cài đặt, đối chiếu README, script Shell, cấu hình mẫu và migration khi dựng từ CSDL rỗng trên Linux.

Dùng các tình huống sau khi phù hợp. Đường dẫn Laravel bên dưới tính từ `app-php/` và chỉ là ví dụ hiện tại.

- Từ `routes/web.php`, lần theo middleware, Form Request, controller, model, migration và nơi nhận kết quả trong Blade hoặc JavaScript. Chú ý `ProductController` xử lý tạo và sửa, còn `Admin/ProductController` xử lý danh sách, ẩn và hiện. Đối chiếu lại route hiện tại khi review.
- Với sản phẩm, so sánh quy tắc tạo và sửa trong `app/Http/Requests/ProductRequest.php` với dữ liệu thực sự được ghi. Kiểm tra giá 0, 0.01, giá tối đa và cao hơn một xu, mã hàng trùng, hai yêu cầu ghi đồng thời. Kiểm tra dữ liệu nhập lại và lỗi có trở về đúng form sau chuyển hướng hay không.
- Với Blade, đối chiếu `AGENTS.md` ở gốc repo. Kiểm tra toast chung, lỗi từng trường, trạng thái `with('error', ...)` khi thao tác thất bại và ngoại lệ hiển thị lỗi trong form đăng nhập, đăng ký.
- Với dữ liệu bán hàng, kiểm tra xem trước CSV chưa ghi dữ liệu, xác nhận đúng dòng hợp lệ, gom theo InvoiceNo, loại đơn hủy và dòng trả. Hóa đơn cũ vẫn tra được sau khi ẩn sản phẩm.
- Với giỏ và đơn thử, kiểm tra giá và trạng thái bán khi xác nhận, lưu đơn và dòng hàng nhất quán, chỉ xóa giỏ khi thành công. Đổi giá sau đó không được làm đổi đơn đã lưu.
- Với gợi ý, kiểm tra giỏ rỗng, mã mới, món đã ẩn hoặc đã có trong giỏ, giới hạn hiện tại ba món. Phân biệt không có kết quả với lỗi Python. Giỏ vẫn hoạt động khi dịch vụ quá hạn. Đối chiếu cả trang HTML độc lập nếu dùng chung đầu ra.
- Với tính lại luật, đếm mỗi hóa đơn một lần, tách tập thử và đơn mô phỏng. Thử ca mẫu 6 hóa đơn mua cùng tăng lên 7 sau khi thêm một hóa đơn hợp lệ. Kiểm tra trang quản trị và giỏ cùng dùng luật mới, giữ luật cũ nếu cập nhật lỗi.
- Với danh sách và lệnh `app/Console/Commands/ImportOnlineRetailProducts.php`, xem số truy vấn, bộ nhớ, ghi dở dang và kết quả khi chạy lại. Nêu giả định về số bản ghi hoặc người dùng đồng thời nếu kết luận phụ thuộc vào tải.
- Kiểm tra quyền ở phía máy chủ, nguy cơ mất dữ liệu và các nhánh thiếu test. Chỉ đề xuất bỏ hoặc gộp mã khi chỉ ra được phần thừa, chỗ dùng chung hoặc chi phí cụ thể.

## Kiểm chứng và trả lời

Chọn test theo hành vi bị ảnh hưởng, tìm lệnh thật trong cấu hình và tài liệu của từng thành phần. Có thể cần test Python, JavaScript, migration, script hoặc ca tích hợp PHP–Python với 10 hóa đơn. Không coi test riêng một phía là bằng chứng toàn luồng. Ghi rõ khi thiếu dịch vụ hoặc bộ dữ liệu thử.

Ví dụ cho Laravel và JavaScript hiện tại. Đối chiếu từng nhận định với một tình huống có thể xảy ra. Tìm test trong `tests/Feature/` hoặc `tests/JavaScript/`. Khi môi trường kiểm thử tách biệt và có sẵn phụ thuộc, từ `app-php/` chạy phần liên quan, chẳng hạn `php artisan test --filter=ProductRequestTest` hoặc `node --test tests/JavaScript/admin-products.test.mjs`. Kiểm tra cấu hình SQLite trong bộ nhớ trước khi chạy test ghi dữ liệu. Nếu thiếu test, mô tả đầu vào và kết quả cần khẳng định.

Tóm tắt thay đổi trong một hoặc hai câu. Đánh số liên tục theo nhóm **Phải sửa**, **Nên sửa**, **Có thể cải thiện**. Bỏ nhóm trống. Với mỗi mục, ghi đường dẫn từ gốc repo kèm số dòng (ví dụ `app-php/routes/web.php:30`), tình huống, kết quả sai, tác động và cách sửa nhỏ nhất.

Với review toàn dự án, kết luận theo từng luồng, nêu cả phần chưa triển khai hoặc chưa xem. Với PR, kết luận có thể gộp hay cần sửa mục nào trước. Nêu test đã chạy, kết quả và giới hạn kiểm chứng.
