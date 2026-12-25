# UI/UX Tiệm Thiết Yếu

**Để nhận prompt**, hãy nhắn “Tối ưu giỏ hàng trên điện thoại” kèm ảnh hoặc mô tả nếu có. Thêm “chỉ viết prompt” khi cần tách rõ bước lên ý tưởng và triển khai. Xem [mẫu prompt và ví dụ](UI_PROMPTS.md).

## Tra cứu và cập nhật

| Khi thay đổi | Cập nhật cùng lượt | Đối chiếu |
|---|---|---|
| Màu, chữ, khoảng cách, bố cục chung, chuyển động | [MASTER.md](../app-php/design-system/tiem-thiet-yeu/MASTER.md) quy định cách dùng, [tokens.css](../app-php/public/tokens.css) lưu giá trị | Hai theme, layout xác thực và trạng thái tương tác |
| Component, nội dung phản hồi, cách dùng chung | Bảng component bên dưới | [Blade dùng chung](../app-php/resources/views/components) và nơi gọi |
| Quyền, màn hình, bước, lỗi, cách phục hồi | [Luồng và kiểm thử UX](UX_FLOWS.md) | [Route](../app-php/routes/web.php), middleware, controller, view và JS |
| Cách giao việc, mẫu prompt hoặc ví dụ hết hiệu lực | [Thư viện prompt](UI_PROMPTS.md) | Thử ghép một prompt với màn hình thực |
| Quy tắc làm việc lâu dài của agent | [AGENTS.md](../AGENTS.md) | Tránh lặp quy chuẩn ở nhiều nơi |

Một thay đổi có thể ảnh hưởng nhiều dòng. Ví dụ khi đổi cách xác nhận bỏ món, sửa mô tả hộp thoại, luồng giỏ và prompt giỏ nếu ví dụ đã cũ. Khi chỉ căn lại khoảng cách theo chuẩn hiện có, kiểm tra lại giao diện và giữ nguyên tài liệu. Các kế hoạch trong `docs/` là đề xuất theo thời điểm. Kiểm tra lại trước khi áp dụng.

## Định hướng “Gọn – Tươi – Tin cậy”

Cửa hàng, trang xác thực và quản trị dùng nền kem, chữ than và nút xanh rêu. Thanh điều hướng quản trị dùng nền sáng, đánh dấu mục hiện tại bằng màu đất nung nhạt. Dùng Lora cho tiêu đề bộ sưu tập và phần giới thiệu lúc đăng nhập, Be Vietnam Pro cho nội dung và điều khiển. Khối cốc dùng ảnh từ danh mục hiện hành, với cùng cách chọn ảnh như gợi ý tìm kiếm.

- **Sản phẩm:** sàn đồ thiết yếu, gia dụng. Ưu tiên người cần tìm và mua nhanh.
- **Khung hệ thống theo Google Material 3:** màu chia theo vai trò (primary / on-primary / container), mặt nền phân tầng bằng sắc độ thay vì bóng đổ đậm, nút và chip dạng pill, trạng thái hover/pressed rõ ràng.
- **Tinh thần Apple HIG:** rõ ràng (chữ dễ đọc), nhường chỗ cho sản phẩm, phân cấp bằng cỡ chữ, độ đậm và khoảng trắng thay vì khung viền dày.
- **Không dùng:** Liquid Glass / glassmorphism (nền trong suốt có chữ), gradient nặng, neon, animation trang trí, parallax.


## Component và hành vi mong đợi

| Thành phần | Quy tắc thiết kế | Ca dễ bỏ sót |
|---|---|---|
| Header và footer cửa hàng | Đặt tìm kiếm ở vị trí dễ thấy, tách giỏ và tài khoản. Footer chứa liên kết phụ | Từ khóa dài, giỏ nhiều món, menu mở bằng bàn phím |
| Nút `.button` | Một hành động nổi bật trong mỗi nhóm. Dùng động từ cụ thể, nút phụ dùng `.button-outline` | Nút chỉ có biểu tượng cần tên truy cập. Khi chờ phải ngăn gửi lặp và phục hồi sau lỗi |
| `x-auth-field` và ô nhập | Nhãn luôn thấy, hướng dẫn trước khi nhập, lỗi dưới ô. Nối thông báo bằng `aria-describedby`, đánh dấu `aria-invalid` khi sai | Giữ dữ liệu an toàn sau lỗi, không điền lại mật khẩu |
| `x-market-card`, `x-catalog-photo` | Ưu tiên ảnh, tên, giá và mã. Tên dài tối đa hai dòng trên thẻ, đọc đủ ở chi tiết. Tách link sản phẩm và nút thêm nhanh | Thiếu ảnh, tên gần giống nhau, giá dài, khách chưa đăng nhập |
| Giỏ và hộp thoại bỏ món | Nêu tên món, phân biệt “Giữ lại” và “Bỏ khỏi giỏ”. Focus ban đầu ở lựa chọn an toàn | Escape đóng, trả focus về nút mở hoặc dòng kế tiếp khi món đã bị bỏ |
| `x-order-state`, chip, badge | Viết trạng thái bằng chữ, phân biệt yêu cầu đang chờ và kết quả cuối | Vẫn hiểu khi bỏ màu hoặc khi toast biến mất |
| `x-admin-shell`, `x-admin-data-table`, `x-pagination` | Hiện mục đang mở, tiêu đề cột và bộ lọc. Căn phải số, giữ mã và thao tác cùng bản ghi | Phân trang khi lọc, không có kết quả, màn hình hẹp |
| `x-editor-dialog` | Tiêu đề nêu rõ đối tượng, Tab ở trong hộp thoại khi mở, cho phép đóng bằng bàn phím | Lỗi lưu vẫn đọc được trong ngữ cảnh |
| `x-toast` | Theo [quy tắc biểu mẫu](../AGENTS.md). Viết kết quả hoặc vấn đề và bước sửa | Thử hover, focus và chờ tự đóng. Tránh báo lỗi hai lần ở đăng nhập và đăng ký |

## Khi triển khai

- Xem thứ tự nạp CSS trong [owner](../app-php/resources/views/layouts/owner.blade.php) và [auth](../app-php/resources/views/layouts/auth.blade.php). Sửa ở phạm vi nhỏ nhất. Nếu đổi `shop.css` hoặc component dùng chung, kiểm tra cả các trang gọi khác.
- Giữ `lang="vi"`, liên kết “Đến nội dung”, `aria-current` cho mục đang mở. Ảnh có kích thước và alt mô tả mục đích, ảnh trang trí dùng `alt=""`.
- Khi màn hình hẹp, ưu tiên nội dung và hành động chính. Cho bộ lọc xuống dòng, giữ vùng chạm tối thiểu 44 × 44px, tránh để thanh cố định che ô đang nhập. Kiểm tra các mốc trong MASTER.
- Dùng dữ liệu thử và ghi kết quả theo [kịch bản UX](UX_FLOWS.md). Không đưa email, mã đặt lại mật khẩu hay thông tin đơn thật vào prompt và ảnh minh chứng.

## Quy cách, giỏ và thanh toán

- Hiện giá theo SKU, khoảng giá khi có nhiều mức. Phân biệt tồn chưa xác định, hết, sắp hết và ngừng bán bằng chữ. Ảnh danh mục phải ghi rõ tính minh họa.
- Dùng select gốc với lớp `choice` và quy tắc picker chung trong `public/pages.css`. Giữ điều khiển bàn phím, focus, vùng chạm tối thiểu 44px và phương án trình duyệt dùng select mặc định.
- Giỏ hiển thị tạm tính. Checkout tách phí giao và tổng COD. Số tiền dùng chữ số có độ rộng cố định. Đơn hàng, vận chuyển và thanh toán có nhãn riêng. Kiểm tra toast chung và lỗi sát trường.

## Chuyển động và phản hồi

Dùng token thời gian và easing chung. Chuyển động dẫn mắt đến trạng thái vừa thay đổi. Duy trì nhãn chữ, focus và phương án giảm chuyển động. Xem [quy chuẩn chuyển động](MOTION_DESIGN_SYSTEM.md).

## Vùng tương tác và lựa chọn địa chỉ

Dùng x-pagination cả ở quản trị giao hàng. Giữ vùng bấm tối thiểu 44 × 44 px khi thanh công cụ co lại. Chỉ cuộn bên trong danh sách dài. Đặt danh sách địa chỉ phía có đủ chỗ giữa header và cạnh viewport hiển thị. Khi mở lại, đồng bộ mục đang chọn, aria-activedescendant và vị trí cuộn. Dùng mã đơn nguyên khối nếu còn chỗ và cho phép ngắt mã quá dài.

## Căn hộ 3D

Dùng layouts.owner và token cửa hàng. Dấu cộng có vùng chạm 44px. Màu hổ phách đánh dấu món mua cùng. Trên màn hình đến 760px dùng bảng dưới có nút mở rộng. Giữ danh sách liên kết theo phòng ngay dưới cảnh. Ghi rõ ảnh nhóm và mô hình minh họa.
