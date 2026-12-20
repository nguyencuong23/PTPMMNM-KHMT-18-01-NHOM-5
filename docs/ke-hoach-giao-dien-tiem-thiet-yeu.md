# Tiệm Thiết Yếu · Kế hoạch làm mới giao diện mua hàng

## Quyết định đề xuất

Giữ cảm giác của một tiệm gần nhà. Ảnh kể câu chuyện sử dụng sản phẩm ở đầu trang. Khi khách bắt đầu tìm, nhường chỗ cho tên hàng, giá, tồn kho và thao tác mua. Làm thử trang chủ ở hai trạng thái trước khi mở rộng sang chi tiết và giỏ hàng.

Đây là đề xuất từ mã nguồn và tài liệu giới thiệu mẫu. Chưa đo giao diện đang chạy hay tác động lên tỷ lệ mua.

## Mẫu tham khảo và cách chọn

| Mẫu | Điều có thể đối chiếu | Quyết định cho Tiệm |
|---|---|---|
| [DailyCrave · Dribbble](https://dribbble.com/shots/25605719-DailyCrave-Grocery-Website-UI-UX-Design) | Xenvo Studio đặt trọng tâm vào phân nhóm hàng, khám phá ưu đãi và thao tác trên điện thoại. Đây là concept gần nghiệp vụ nhất. | Dùng làm mẫu chính cho đường đi từ tìm kiếm đến danh mục và lưới hàng. Chỉ hiển thị ưu đãi có dữ liệu thật. |
| [Plainsman Clays · Awwwards](https://www.awwwards.com/sites/plainsman-clays) | Nhóm thiết kế trình bày hơn 1.500 sản phẩm theo phong cách tạp chí, lấy cảm hứng màu sắc từ vật liệu. | Dùng một ảnh theo ngữ cảnh, ví dụ bàn chải và kem đánh răng trên kệ sáng. Giữ ảnh thẻ nhất quán để so sánh bao bì. |
| [Designplus Xmas Edit · Awwwards](https://www.awwwards.com/sites/designplus-xmas-edit) | Trang giới thiệu riêng biểu tượng danh mục, carousel và cảnh mở tủ khi cuộn. | Học cách tạo bộ biểu tượng đồng nhất. Bỏ qua hiệu ứng cuộn vì khách mua lặp lại cần tới sản phẩm nhanh. |
| [Stereoscope Coffee · Siteinspire](https://www.siteinspire.com/website/13622-stereoscope-coffee) | Siteinspire xếp mẫu vào nhóm tối giản, đơn sắc, thực phẩm và thương mại điện tử. | Giảm nền màu và viền lồng nhau. Giữ xanh ngọc cho thao tác chính, hổ phách cho tồn thấp có chữ. |
| [Recent · Websites](https://recent.design/websites) | Bộ lọc loại website nằm ngay trên danh sách, có Ecommerce và Food & Drink. Recent có giới thiệu Icebug nhưng trang đích yêu cầu xác minh trình duyệt. | Học trực tiếp cách đặt lựa chọn sát kết quả của Recent. Giữ hai select giá và sắp xếp để tiết kiệm chiều ngang. Không suy diễn luồng mua của Icebug. |

## Bố cục thử nghiệm

Trong `app-php/resources/views/welcome.blade.php`, ba slide, hai ảnh phụ và danh mục đứng trước `#san-pham`. Ở màn hình hẹp, `public/market.css` chuyển ảnh phụ về một cột. Điều này có thể đẩy hàng xuống sâu khi mở trang từ đầu. Các liên kết đã có fragment để nhảy tới kết quả, cần giữ lại. Đo trước và sau tại cùng kích thước màn hình.

| Vùng | Desktop 1440 × 900 | Điện thoại 360 × 800 |
|---|---|---|
| Đầu trang | Logo · ô tìm kiếm rộng · tài khoản · giỏ | Logo và giỏ ở hàng đầu, tìm kiếm trọn hàng kế |
| Mở trang lần đầu | Một ảnh chính, tiêu đề “Đồ dùng mỗi ngày”, nút “Xem sản phẩm”. Hai ảnh phụ nhỏ bên phải | Một ảnh ngang, tiêu đề tối đa hai dòng. Đưa hai liên kết phụ xuống sau lưới dưới dạng liên kết chữ |
| Đang tìm hoặc lọc | Bỏ vùng quảng bá, giữ danh mục và đánh dấu lựa chọn | Từ khóa, số kết quả, lọc giá, sắp xếp và xóa lọc nằm sát lưới |
| Kệ hàng | Giữ 4 cột. Ảnh vuông, tên, giá, tồn và nút thêm | Giữ 2 cột. Giá một hàng riêng, tồn và nút thêm ở dưới. Cho xuống dòng nếu chữ lớn |

Mục tiêu ở 360 × 800 khi mở trang chủ là thấy phần đầu ảnh sản phẩm ngay trong màn hình đầu. Khi tìm kiếm, ưu tiên thấy giá của hàng đầu tiên. Nếu thiếu chỗ, thu gọn phần quảng bá trước. Không giảm cỡ chữ hay vùng chạm để đạt mục tiêu.

## Giao việc cho model nhỏ

Sao chép chỉ dẫn chung kèm **một** việc mỗi lượt. Chạy tuần tự vì nhiều trang cùng nạp CSS. Đường dẫn bên dưới tính từ `app-php/`.

> Đọc AGENTS.md, design-system/tiem-thiet-yeu/MASTER.md và public/tokens.css. Chỉ sửa giao diện trong các tệp của việc được giao. Dùng Blade và CSS thuần, màu qua token, Be Vietnam Pro qua --font-sans, số tiền dùng tabular-nums. Giữ route, field, CSRF, điều kiện đăng nhập, data-*, ID, logic tồn kho và JS hiện có. Không sửa backend, admin, auth hay thêm thư viện. Chạy ứng dụng và thử trên trình duyệt thật. Báo tệp sửa, ảnh trước/sau, kết quả từng ca, phần còn vướng. Dừng sau việc này.

### 0 · Chụp mốc ban đầu, chỉ đọc

Theo README chạy ứng dụng với dữ liệu thử. Chụp trang chủ, tìm “Kem”, tìm chuỗi vô nghĩa, chi tiết và giỏ ở hai kích thước trên. Ghi vị trí bắt đầu hàng sản phẩm đầu tiên, số lần cuộn đến giá, các phần che nội dung. Kiểm tra CSS thực tế vì welcome nạp market.css trước catalog.css, product nạp ngược lại. Ghi lỗi có sẵn riêng.

### 1 · Đầu trang và tìm kiếm

Chỉ sửa nhánh khách của `resources/views/layouts/owner.blade.php` và `public/store-theme.css`. Giữ `q`, đích `#san-pham`, gợi ý và giỏ thu nhỏ. Thử gõ, chọn bằng bàn phím, Escape, gửi tìm kiếm, mở giỏ khi đăng nhập và kiểm tra khách chưa đăng nhập. So sánh trang admin để phát hiện CSS lan sang layout chung.

### 2 · Tách trạng thái duyệt và tìm

Sửa `resources/views/welcome.blade.php` và `public/market.css`. Dùng điều kiện sẵn có của nút xóa lọc với search, priceRange và sort để thu gọn vùng quảng bá. Giữ một h1 có nghĩa khi ẩn slide. Giữ liên kết Kem, BAG, LIGHT và danh mục theo q. Kiểm tra market-slider.js khi không có slider. Thử trang mặc định, chỉ lọc giá, chỉ đổi sort, tìm có và không có kết quả, xóa lọc, phân trang và nút Back. Chụp lại để so với mục 0.

### 3 · Chuẩn hóa thẻ hàng

Đối chiếu `resources/views/welcome.blade.php` với phần liên quan của `resources/views/product.blade.php`. Dùng lại `components/catalog-photo.blade.php` và lớp mp-card trong `public/market.css`. Chỉ chia sẻ phần hiển thị trùng nhau, giữ form thêm nhanh trong đúng nhánh @auth. Thử tên dài, ảnh thiếu, giá nhiều chữ số, sắp hết, hết hàng nếu có dữ liệu. Kiểm tra nút cộng có tên truy cập theo sản phẩm và bấm một lần chỉ thêm một lần.

**Mốc duyệt** Sau việc 3, so sánh ảnh hai trạng thái với mục tiêu. Chỉ mở rộng khi bố cục trang chủ đã được duyệt.

### 4 · Chi tiết sản phẩm

Sửa `resources/views/product.blade.php` và CSS giới hạn trong `.mp-pdp` ở `public/market.css`. Đặt giá gần tên và lựa chọn biến thể. Trên điện thoại thử ghim vùng mua hiện có, tránh nhân đôi form. Kiểm tra product-detail.js, thay biến thể, số lượng 1, 0 và vượt giới hạn, bàn phím ảo, thêm thành công và lỗi. Không che thông số hay sản phẩm liên quan.

### 5 · Giỏ hàng và xác nhận

Sửa `resources/views/cart.blade.php` và `public/cart.css`. Giữ tổng và nút đặt hàng cạnh nhau, gợi ý mua cùng phía sau. Giữ version, action, dialog xóa và các mốc DOM của cart-ajax.js. Thử tăng giảm, hủy xóa, xác nhận xóa, giỏ trống, thêm gợi ý. Với dữ liệu thử, đặt đơn rồi đối chiếu tổng trên `order.blade.php`. Đây là trang chi tiết đơn, không tạo thêm bước thanh toán.

## Điều kiện nghiệm thu từng lượt

- Thử thêm chiều rộng 768px. Không tràn ngang ở 360px, vùng chạm tối thiểu 44px, tương phản chữ ≥ 4.5:1, focus rõ, điều hướng bàn phím và giảm chuyển động hoạt động.
- Thử dữ liệu đúng và sai trên form liên quan. Giữ x-toast góc trên phải, 3 giây, tạm dừng khi hover hoặc focus. Lỗi chi tiết dưới trường. Đăng nhập và đăng ký giữ lỗi trong form.
- Trên môi trường test riêng chạy `php artisan test --filter=ShoppingTest`, thêm `php artisan test --filter=RecommendationTest` khi đụng gợi ý. Báo riêng kết quả trình duyệt và tự động.
