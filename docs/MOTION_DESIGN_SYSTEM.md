# Chuyển động của Tiệm Thiết Yếu

## Quy tắc

Mỗi hiệu ứng phải giúp xác định điểm vừa tương tác, sự thay đổi dữ liệu hoặc nơi nội dung được chuyển tới. Blade luôn hiển thị nội dung chính ngay. Không trì hoãn request, thay đổi giá, quyền truy cập, xác nhận COD hoặc xử lý tồn để đợi animation. Máy chủ xác nhận trước khi hiển thị thành công. Không thêm thư viện chuyển động.

## Token

Khai báo tại `app-php/public/tokens.css`. CSS dùng trực tiếp các biến. JavaScript lấy giá trị đã tính qua `window.shopMotion` trong `public/motion.js`.

| Token | Thời gian | Dùng cho |
| --- | ---: | --- |
| --time-step | 45 ms | Nhịp xuất hiện, tối đa hai bước cho thẻ sản phẩm |
| --time-instant | 80 ms | Lệch nhịp nút và dòng bổ trợ |
| --time-press | 100 ms | Nhấn, đóng mini cart |
| --time-fast | 150 ms | Viền, nền, focus |
| --time-base | 220 ms | Mở menu, giá, số lượng |
| --time-smooth | 300 ms | Đổi ảnh, vị trí dòng và biểu đồ |
| --time-page | 400 ms | Ảnh dùng chung giữa trang |
| --time-expressive | 520 ms | Bay vào giỏ, phản hồi phí |
| --time-success | 680 ms | Dấu kiểm |

Dùng --ease-standard cho chuyển đổi hai chiều, --ease-enter khi hiện, --ease-exit khi đóng, --ease-emphasized cho chuyển cảnh và --ease-spring cho huy hiệu. Các biến ghép --motion-fast, --motion-base, --motion-smooth dùng trong transition hoặc animation. Ưu tiên transform, translate, scale và opacity. Hủy chuyển động cũ của cùng phần tử khi số liệu cập nhật nhanh. Không chạy số tiền từ 0.

## Audit và triển khai

| Khu vực | Giữ lại | Điều chỉnh hoặc bổ sung |
| --- | --- | --- |
| Chung | Toast 3 giây, thông báo và focus sẵn có | Hai layout nạp motion.css và motion.js. Trạng thái nhấn, focus, lỗi và đang xử lý dùng cùng token |
| Điều hướng | Liên kết Blade, query, anchor, lịch sử và cuộn gốc | View Transitions nhiều tài liệu. Header độc lập, ảnh cùng mã dùng product-photo trong pageswap và pagereveal. Dọn tên tạm khi hoàn tất |
| Trang chủ | market-slider.js, điểm chọn tableware, skeleton tìm kiếm và hover ảnh | Nhịp hero, điểm chọn, danh mục, tìm kiếm và IntersectionObserver cho nhóm thẻ. Không ẩn nội dung khi chưa chạy JS |
| Chi tiết | Chọn SKU, giới hạn số lượng, trạng thái nút | product-detail.js cập nhật dữ liệu ngay, giải mã ảnh mới, bỏ kết quả cũ và làm mờ ảnh trước. Chỉ mở zoom ảnh riêng, ẩn zoom minh họa |
| Giỏ | mini-cart.js dùng xác nhận sau chuyển hướng. cart-ajax.js giữ giá máy chủ | Quỹ đạo cong, dọn ảnh, dấu kiểm, huy hiệu, panel inert khi đóng. Giữ lựa chọn an toàn trong dialog. Sau redirect xóa, chỉ di chuyển các dòng còn lại nếu mã dòng cũ đã biến mất |
| Checkout | Form POST, giữ lỗi và kiểm tra phí | Combobox lọc tỉnh và xã, hỗ trợ không dấu và bàn phím. Nhấn mạnh phí và tổng mới, không tạo giá trung gian |
| Đơn hàng | Trạng thái và quyền từ máy chủ | Dấu kiểm theo flash đặt hàng, không phát lại khi reload. Tiến trình order-details theo trạng thái thật. Hủy và giao lỗi dùng nhãn riêng |
| Auth và quản trị | Panel auth, toggle mật khẩu, drawer, submenu, Chart.js | Form loading, focus bàn phím trong drawer, biểu đồ dùng token. Không chạy lại số liệu từ 0 |

## Phương án dự phòng

Khi bật prefers-reduced-motion, bỏ bay vào giỏ, stagger, hiệu ứng dịch chuyển và biểu đồ động. Giữ giá trị cuối, toast, focus và nhãn. Khi thiếu View Transitions hoặc trình duyệt hủy chuyển cảnh, liên kết vẫn điều hướng thông thường theo [tài liệu Chrome](https://developer.chrome.com/docs/web-platform/view-transitions/cross-document). Nếu không có IntersectionObserver, thẻ vẫn hiển thị. Checkout cần JavaScript để tính phí như giai đoạn 4. Dùng Tab, mũi tên, Enter và Escape với danh sách tìm kiếm. Khi đổi tỉnh, xóa xã cũ và vô hiệu hóa xác nhận đến khi chọn lại.

## Đo và kiểm thử giai đoạn 4.5

Đo bằng PerformanceObserver trong Chrome trên bản sao Laravel cục bộ cổng 8184 ở 1440 × 900, không giới hạn CPU hay mạng. Mỗi trang tải bốn lần, loại lượt đầu, lấy trung vị ba lần còn lại. Quan sát thêm 850 ms sau load.

| Trang | LCP trước → sau | Load trước → sau | CLS trung vị |
| --- | ---: | ---: | ---: |
| Trang chủ | 516 → 524 ms | 456 → 459 ms | 0 → 0 |
| Chi tiết SKU | 564 → 516 ms | 533 → 490 ms | 0 → 0 |

Số liệu có nhiễu giữa các lần chạy. Mẫu nhỏ không kết luận tốc độ thực tế, FPS hoặc INP của người dùng. Không có dữ liệu lab cho Safari và thiết bị vật lý.

- Chrome đã thử tải, cuộn nhanh, hotspot, hover, danh mục, gợi ý, đi tới và Back/Forward. Kiểm tra trực tiếp pseudo-element product-photo và BFCache với vị trí cuộn trước và sau 617px. Tắt opt-in để thử điều hướng dự phòng.
- Thử đổi SKU liên tục, ảnh chậm và zoom với ảnh thay tạm trong DOM kiểm thử. Không sửa ảnh trên TiDB. Thử thêm giỏ thành công, giá không hợp lệ, offline, panel, tăng giảm, giữ lại, xóa và giỏ trống.
- Thử chọn địa chỉ bằng phím và chạm, đổi tỉnh, đổi phí, sửa lỗi điện thoại, xác nhận COD trên bản sao, xem đơn và tải lại. Thử đăng nhập, lỗi đăng ký, mở nhóm menu, đóng drawer bằng Escape, focus, bán hàng và giảm chuyển động.
- Đo chiều rộng tại 360, 375, 390, 768, 1024, 1280, 1440 và 1920 px trên các màn hình chính. Chưa kiểm đủ mọi tổ hợp trạng thái ở mỗi kích thước. Mạng chậm được mô phỏng ở request ảnh và tìm kiếm. Lỗi offline chủ động là một phần ca thử.
- Kiểm tra trình duyệt sau mỗi thay đổi và cập nhật tài liệu cùng lượt. Luôn thử trường hợp máy chủ từ chối thao tác. Không gửi đơn thật khi thử.

## Địa chỉ và cập nhật giỏ

Đổi hướng danh sách theo vùng nhìn thấy ngay khi mở hoặc đổi kích thước. Cuộn tới lựa chọn trong danh sách, tránh kéo trang theo focus. Khi cập nhật số lượng, kiểm tra phản hồi từ máy chủ và vị trí focus cả khi tắt chuyển động. Không phát hiệu ứng thành công cho yêu cầu lỗi.

## Chuyển động trong căn hộ

Mở đầu 1.350ms một lần mỗi phiên tab, chuyển phòng 780ms, tập trung món đồ 620ms, trở lại 560ms, zoom bằng nút 210ms. Chuyển từ tư thế hiện tại, ngắt khi kéo. Tắt chuyển cảnh tự động khi giảm chuyển động. Chỉ cho ảnh bay sau khi server xác nhận.
