# Thiết kế giao diện cửa hàng

## Hướng thiết kế

Giao diện bán đồ thiết yếu hằng ngày dùng nền kem, xanh lá đậm và ảnh sản phẩm sáng. Trang chủ có một ảnh lớn và nút **Xem sản phẩm** để dẫn thẳng vào danh mục. Khi khách có hàng trong giỏ, khối **Thường mua cùng** giúp họ thêm món liên quan ngay tại chỗ.

Ảnh nên thể hiện đúng món hàng, dùng chung ánh sáng và góc chụp. Dùng một ảnh chủ đạo chụp bàn chải và kem đánh răng cùng nhau để giới thiệu nhóm đồ thiết yếu. Ảnh thẻ sản phẩm dùng khung vuông với nền sáng, giữ nguyên hình dáng bao bì. Chỉ hiển thị ưu đãi, đánh giá hoặc số lượt mua khi có dữ liệu làm căn cứ.

## Màu sắc và kiểu chữ

| Token CSS | Màu | Dùng cho |
|---|---|---|
| `--color-bg` | `#F5F5EF` | Nền trang |
| `--color-surface` | `#FFFFFF` | Form, bảng, tóm tắt đơn |
| `--color-ink` | `#19291F` | Tiêu đề, tên và giá sản phẩm |
| `--color-muted` | `#526359` | Mô tả, nhãn phụ |
| `--color-primary` | `#204938` | Nút chính, chữ trắng |
| `--color-primary-hover` | `#16362A` | Trạng thái hover của nút chính |
| `--color-tint` | `#E8F1E8` | Nền khối “Thường mua cùng” |
| `--color-accent` | `#F4D4A8` | Mảng màu nhỏ trong ảnh và trang chủ, chữ xanh đậm |
| `--color-border` | `#65746A` | Viền ô nhập liệu |
| `--color-focus` | `#27634E` | Viền focus, cách điều khiển 3 px |
| `--color-error` | `#9A2727` | Chữ báo lỗi trên nền sáng |

- **Chữ.** Inter, dự phòng Segoe UI và sans-serif. Dùng bản font có ký tự tiếng Việt. Nội dung 16 px, line-height 1,5. Tiêu đề khu vực 24–32 px, tiêu đề trang chủ 32–56 px. Giá dùng số cùng độ rộng để dễ so sánh.
- **Bố cục.** Khung tối đa 1200 px. Lề ngang 16 px trên điện thoại và 32 px trên desktop. Khoảng cách theo bội số 4 px, thường dùng 8, 16, 24, 32 và 48 px. Bo góc 8 px cho điều khiển và 12 px cho ảnh.
- **Tương tác.** Mỗi màn hình có một hành động chính nổi bật. Vùng bấm tối thiểu 44 × 44 px. Giữ viền focus khi dùng bàn phím, thêm chữ cho trạng thái lỗi và hỗ trợ `prefers-reduced-motion`.

## Bố cục theo màn hình

| Màn hình | Bố cục và hành động |
|---|---|
| **Trang chủ** | Thanh đầu trang có liên kết tới danh mục và giỏ. Khu vực mở đầu gồm tiêu đề “Đồ thiết yếu mỗi ngày”, nút “Xem sản phẩm” và ảnh sản phẩm. Desktop đặt chữ cạnh ảnh. Điện thoại xếp dọc, giữ nút ngay dưới tiêu đề và giới hạn chiều cao khu vực mở đầu để khách sớm thấy những sản phẩm đầu tiên khi cuộn. |
| **Danh mục và chi tiết** | Thẻ có ảnh, tên và giá, kèm nút “Thêm vào giỏ” khi phù hợp. Lưới tự co theo chiều rộng với tối đa bốn cột. Tên dài được xuống dòng. Trang chi tiết đặt giá và nút thêm cạnh ảnh trên desktop, bên dưới ảnh trên điện thoại. |
| **Giỏ hàng** | Cho thấy tên, đơn giá, số lượng và thành tiền của từng món. Desktop đặt tóm tắt đơn cạnh danh sách. Điện thoại xếp danh sách món, tổng tiền và nút “Xác nhận đơn” trước khối “Thường mua cùng”. Khối này hiển thị tối đa ba món đang bán và chưa có trong giỏ. Khi giỏ trống, hiện “Giỏ hàng đang trống” và nút “Xem sản phẩm”. |
| **Xác nhận đơn** | Sau khi đặt đơn thành công, hiện mã đơn và liên kết “Xem chi tiết đơn” để khách mở lại đơn đã lưu. |
| **Đăng nhập và quản trị** | Giữ xanh đậm, nền kem và form một cột từ giao diện hiện tại. Mỗi ô có nhãn và lỗi ngay dưới ô. Trang quản trị dùng bảng cho sản phẩm và hóa đơn. Khi xem căn cứ gợi ý, ghi rõ cặp mặt hàng, số hóa đơn và lối mở danh sách hóa đơn. |
| **Nhập CSV** | Sau khi tải tệp lên, hiển thị bước xem trước với số hóa đơn, số dòng hợp lệ và lỗi theo từng dòng. Đặt nút “Xác nhận nhập” dưới phần xem trước để chủ cửa hàng kiểm tra trước khi ghi dữ liệu. |

## Trạng thái của khối “Thường mua cùng”

- **Đang tải.** Hiện “Đang tải gợi ý…” ở đúng vị trí của khối. Khách vẫn đổi số lượng và xác nhận đơn được.
- **Có gợi ý.** Hiện ảnh, tên, giá và nút “Thêm”. Khi thêm thành công, cập nhật giỏ, tổng tiền và danh sách gợi ý. Dùng `role="status"` để thông báo “Đã thêm kem đánh răng vào giỏ” cho trình đọc màn hình.
- **Hết ứng viên.** Hiện “Chưa có gợi ý”.
- **Dịch vụ lỗi.** Hiện “Chưa tải được gợi ý” và nút “Thử lại”. Giữ dữ liệu giỏ đang có.

## Áp dụng trong Laravel Blade

Bản demo dùng tên hiển thị “Tiệm Thiết Yếu”. Ảnh mở đầu được tạo bằng ImageGen cho bản demo và lưu tại `app-php/public/images/essentials.jpg`.

Đặt token chung trong stylesheet. Khi mẫu lặp lại giữa các trang, tách thẻ sản phẩm, nút và thông báo thành component Blade. Dùng ảnh WebP hoặc AVIF nếu có, khai báo kích thước ảnh và tải chậm ảnh dưới màn hình đầu. Trang HTML độc lập dùng lại cùng bố cục của khối gợi ý và hiển thị số hóa đơn theo dữ liệu API.

Khi triển khai, kiểm tra ở 375 px và 1440 px, thêm một lượt ở 768 px để kiểm tra lúc bố cục đổi cột. Dùng bàn phím để duyệt danh mục, đăng nhập, đổi số lượng và thêm món gợi ý. Kiểm tra ca demo bàn chải → kem đánh răng → thêm vào giỏ, rồi đối chiếu số 6 hóa đơn ở màn hình quản trị và trang HTML độc lập.

Tham khảo bộ gợi ý e-commerce và Laravel của `ui-ux-pro-max`. Bảng màu phát triển từ [giao diện quản trị hiện có](app-php/resources/views/layouts/owner.blade.php). Trạng thái gợi ý theo [hợp đồng API](docs/API.md).
