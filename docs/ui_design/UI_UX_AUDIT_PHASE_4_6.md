# Kiểm tra UI/UX 4.6 · Tiệm Thiết Yếu

## Kết quả và phạm vi

Trung bình đều 19 màn hình từ 78,1 lên 82,5/100. Cải thiện lớn nhất ở giao hàng (+18), checkout (+15), giỏ (+9) và quản trị gợi ý (+9). Chưa đạt mục tiêu 90. Không phát hiện P0 trong phạm vi thử. 3 P1, 8 P2, 3 P3. Đã xử lý 11, còn 3. Không kết luận sẵn sàng phát hành. Mốc đo trước khi thêm lối vào căn hộ 5A, nền Git bc74e8b.

Windows, Chrome qua Playwright, Laravel 12.75. Trang chủ khách dùng TiDB :8180, dữ liệu còn lại trên MariaDB :8184 với SKU, tài khoản và đơn tổng hợp. :8186 đọc kết quả dịch vụ Python. Không gửi đơn thử vào TiDB. Dữ liệu hóa đơn của bản sao không tương đương kho thật. Xem [số đo gốc](ui-ux-audit/phase-4-6/evidence/). Ảnh WebP 78, cùng viewport, che thông tin tài khoản quản trị. Không so pixel ngày giờ hay toast.

## Design system, heuristic và khả năng tiếp cận

Giữ token emerald, amber, bề mặt sáng, Be Vietnam Pro và tabular-nums. Kiểm tra Blade, CSS, trạng thái hover, focus, lỗi, loading, disabled và danh sách rỗng. Ưu tiên ngăn lỗi và phục hồi theo [Nielsen](https://www.nngroup.com/articles/ten-usability-heuristics/), tăng diện tích bấm theo Fitts, nhóm trạng thái cùng đơn theo Gestalt. Thay thông điệp kỹ thuật bằng hành động thử lại, giữ lỗi cụ thể cạnh trường và toast chung. Phân biệt trạng thái giao với thu tiền. Không thay logic thu tiền.

Đo bề rộng trang ở 1920×1080, 1440×900, 1366×768, 1280×800, 1024×768, 768×1024, 390×844, 375×812, 360×800, 812×375. Không tràn toàn trang ở 18 màn hình ma trận cả hai lượt. Chi tiết đơn được xem riêng ở 360. axe-core ở 360 theo tag A/AA 2.0–2.2 từ 1 vi phạm aria-prohibited-attr về 0. [WCAG 2.2](https://www.w3.org/TR/WCAG22/) cần cả kiểm tra thủ công. 44px là quy tắc dự án. Hộp đo thô vẫn báo vài link và input con, cần xét cả nhãn và vùng click. Không chứng nhận mọi cặp tương phản hoặc mọi trạng thái. [Trước](ui-ux-audit/phase-4-6/evidence/before.json) · [Sau](ui-ux-audit/phase-4-6/evidence/after.json)

## Hành trình mô phỏng

Đếm thao tác theo bước tác vụ, một nhóm trường cùng mục đích tính một bước. Chuyển trang tính theo đường đi thành công, bỏ qua mở trang đầu và lượt chuẩn bị. Đây là các đoạn kiểm thử ghép theo vai trò, không phải nghiên cứu khách thực.

|Vai trò|Bước / chuyển|Kết quả và điểm khó|
|---|---|---|
|A mua nhanh|6 / 4|Tìm mã, mở, chọn SKU, thêm, xem giỏ, tiếp tục. PASS. Báo giá thay đổi khi gửi giá cũ, tải lại rồi thêm được.|
|B khám phá|5 / 2|Mở danh mục, so thẻ, nhập cốc, chọn gợi ý, mở chi tiết. PASS cho tìm kiếm, ảnh minh họa hạn chế so sánh.|
|C điện thoại|5 / 2|Từ giỏ, mở checkout, nhập liên hệ, chọn vùng, kiểm phí, đặt COD ở 360. PASS 80.000 đ, reload giữ đơn.|
|D quay lại|7 / 4|Đăng nhập, giỏ, tăng, giảm, checkout, đặt, lịch sử. PASS. Thẻ đơn nay có thanh toán.|
|E lỗi|6 / 2|Thử giá cũ, quá số lượng, sai vùng, mạng lỗi, thử lại, yêu cầu hủy. PASS các nhánh đã thử. Chưa thử hết tồn thật trong 4.6.|
|F chủ shop|7 / 5|Mở sản phẩm, tìm SKU, xem tồn, lọc đơn, xem chi tiết, duyệt hủy, kiểm tra trạng thái. PASS trên bản sao.|
|G quản trị gợi ý|3 / 2|Đọc trạng thái, kết quả đã tính, mở cặp. PASS 19.773 hóa đơn, 3.693.032 cặp. Thử riêng lỗi dịch vụ. Không huấn luyện lại.|

## Vấn đề và nghiệm thu

Mã dưới đây đối chiếu với cặp ảnh theo tên màn hình bên dưới và JSON cùng tên kịch bản. Q là quan sát Chrome, M từ mã, Đ nhận định thiết kế. Không suy ra tỷ lệ chuyển đổi.

|ID|Tái hiện và ảnh hưởng|Nguyên nhân → thay đổi hoặc tiêu chí còn lại|Kết quả|
|---|---|---|---|
|P1-01 Q|360 address-enter, nhấn Enter lại đổi Hà Nội sang An Giang, mất phường|Mặc định mục đầu → giữ mục đã chọn, không tự nhận nhiều kết quả|PASS giữ Ba Đình và 80.000 đ|
|P1-02 Q|360 ward-list, cuối danh sách y969 vượt 800|Chiều cao cố định → đo visualViewport và đổi hướng|PASS y651, cần thử bàn phím ảo|
|P1-03 Q|360 shipping-pagination, mũi tên lớn và link cao 20px khó đổi trang|Markup phân trang khác hệ → x-pagination|PASS axe và vùng bấm|
|P2-01 Q|360 giỏ, chặn PATCH rồi thử lại vẫn báo lỗi|Thiếu dọn lỗi → ẩn khi máy chủ xác nhận, trả focus|PASS số lượng 2, hết cảnh báo|
|P2-02 Q|360 remove, xóa nhầm quy cách cùng tên|Hộp chỉ có tên → thêm SKU, quy cách, lượng|PASS Giữ lại mặc định, Esc đóng|
|P2-03 M|Checkout nhập vùng sai hoặc tên phường rút gọn có thể thấy phí sai|So tên tắt → đối chiếu tên chuẩn, gợi ý tại chỗ|PASS vùng sai không báo giá, chưa thử mọi vùng|
|P2-04 Q|360 products, skus, sales, invoices, import và kết quả, nút 34–36px|Flex co nút → giữ 44px, tăng phân trang|PASS mẫu admin, kiểm tra thêm link nội dòng|
|P2-05 Q|360 history, tab cắt và thiếu trạng thái thu tiền|Hàng đơn → xuống dòng, thêm thanh toán|PASS xem được lịch sử|
|P2-06 Q|Admin recommendations lỗi dịch vụ, lộ thuật ngữ khó hiểu|Thông báo kỹ thuật → giải thích và thử lại|PASS trạng thái lỗi, dịch vụ tốt thử riêng|
|P2-07 Đ|390 product, thiếu căn cứ so quy cách|Ảnh nhóm → cần ảnh từng SKU có quyền dùng|MỞ, không suy diễn ảnh|
|P2-08 Q|390 product, thanh mua sát hoặc đè vùng chọn ban đầu|Sticky và chiều cao ảnh → kiểm tra trên máy thật trước khi thu gọn|MỞ, cuộn để chọn được|
|P3-01 Q|390 home, thẻ cốc dài đẩy giá xuống|Đổi bố trí ngang → giá danh sách từ y1115 lên y994|PASS còn cần cuộn|
|P3-02 Q|360 order, mã đơn lẻ hai ký tự|Cỡ tiêu đề → tách mã, số thẳng cột|PASS mã mẫu|
|P3-03 Q|Chrome đăng nhập có cảnh báo chuyển trang|Opt-in giữa layout khác nhau → kiểm tra vòng đời transition|MỞ, không chặn đăng nhập|

Dashboard có thêm đường tới đơn chờ, tồn thấp và hết hàng, kiểm tra đúng query cả ba. Giỏ nhỏ ở màn ngang 375px có CTA tại y284. Dự phòng giới hạn chiều cao khi danh sách dài, chưa đo giỏ nhiều dòng.

## Chấm điểm và ảnh

Thứ tự điểm thành phần cố định là thị giác /12, phân cấp /10, nhất quán /10, điều hướng /10, dễ dùng /15, responsive /10, tiếp cận /10, motion /8, hiệu năng /8, tin cậy /7. Điểm chuyên gia theo rủi ro còn lại, giữ điểm nền khi thiếu phép đo riêng. D là 1440, M là 390.

|Trang|Trước|Sau|Δ|Thành phần trước → sau|Nhận xét|Ảnh|
|---|---:|---:|---:|---|---|---|
|home|77|80|+3|10 7 8 8 12 7 7 7 6 5 → 10 8 8 8 12 8 8 7 6 5|Giá lên sớm hơn, vẫn dưới nếp gấp|D [trước](ui-ux-audit/phase-4-6/before/home-desktop-before.webp) [sau](ui-ux-audit/phase-4-6/after/home-desktop-after.webp) M [trước](ui-ux-audit/phase-4-6/before/home-mobile-before.webp) [sau](ui-ux-audit/phase-4-6/after/home-mobile-after.webp)|
|results|80|82|+2|10 8 9 8 12 8 7 7 6 5 → 10 8 9 8 12 9 8 7 6 5|Phân trang dễ chạm hơn, ảnh chung|D [trước](ui-ux-audit/phase-4-6/before/results-desktop-before.webp) [sau](ui-ux-audit/phase-4-6/after/results-desktop-after.webp) M [trước](ui-ux-audit/phase-4-6/before/results-mobile-before.webp) [sau](ui-ux-audit/phase-4-6/after/results-mobile-after.webp)|
|empty|86|86|+0|10 9 9 9 13 9 8 7 6 6 → 10 9 9 9 13 9 8 7 6 6|Có lối quay lại, ít hướng tìm khác|D [trước](ui-ux-audit/phase-4-6/before/empty-desktop-before.webp) [sau](ui-ux-audit/phase-4-6/after/empty-desktop-after.webp) M [trước](ui-ux-audit/phase-4-6/before/empty-mobile-before.webp) [sau](ui-ux-audit/phase-4-6/after/empty-mobile-after.webp)|
|product|79|79|+0|10 8 9 8 11 7 7 7 7 5 → 10 8 9 8 11 7 7 7 7 5|Chưa có ảnh riêng, CTA sát quy cách|D [trước](ui-ux-audit/phase-4-6/before/product-desktop-before.webp) [sau](ui-ux-audit/phase-4-6/after/product-desktop-after.webp) M [trước](ui-ux-audit/phase-4-6/before/product-mobile-before.webp) [sau](ui-ux-audit/phase-4-6/after/product-mobile-after.webp)|
|cart|76|85|+9|10 9 8 8 10 8 6 6 6 5 → 10 9 9 8 13 9 8 7 6 6|Xác nhận đúng dòng và phục hồi lỗi|D [trước](ui-ux-audit/phase-4-6/before/cart-desktop-before.webp) [sau](ui-ux-audit/phase-4-6/after/cart-desktop-after.webp) M [trước](ui-ux-audit/phase-4-6/before/cart-mobile-before.webp) [sau](ui-ux-audit/phase-4-6/after/cart-mobile-after.webp)|
|checkout|70|85|+15|10 8 8 8 8 6 5 6 6 5 → 10 9 9 8 13 9 8 7 6 6|Giữ phí, chưa thử bàn phím ảo thật|D [trước](ui-ux-audit/phase-4-6/before/checkout-desktop-before.webp) [sau](ui-ux-audit/phase-4-6/after/checkout-desktop-after.webp) M [trước](ui-ux-audit/phase-4-6/before/checkout-mobile-before.webp) [sau](ui-ux-audit/phase-4-6/after/checkout-mobile-after.webp)|
|history|77|85|+8|10 8 8 8 11 7 7 7 6 5 → 10 9 9 8 13 9 8 7 6 6|Đủ trạng thái, nhiều hàng trên mobile|D [trước](ui-ux-audit/phase-4-6/before/history-desktop-before.webp) [sau](ui-ux-audit/phase-4-6/after/history-desktop-after.webp) M [trước](ui-ux-audit/phase-4-6/before/history-mobile-before.webp) [sau](ui-ux-audit/phase-4-6/after/history-mobile-after.webp)|
|order|83|86|+3|10 8 9 9 13 8 7 7 6 6 → 10 9 9 9 13 9 8 7 6 6|Mã dễ đọc, thiếu thử mã cực dài|[trước](ui-ux-audit/phase-4-6/before/order-before.webp) [sau](ui-ux-audit/phase-4-6/after/order-after.webp)|
|login|86|86|+0|10 9 9 9 13 9 8 7 6 6 → 10 9 9 9 13 9 8 7 6 6|Lỗi tại chỗ, chưa thử đọc màn hình|D [trước](ui-ux-audit/phase-4-6/before/login-desktop-before.webp) [sau](ui-ux-audit/phase-4-6/after/login-desktop-after.webp) M [trước](ui-ux-audit/phase-4-6/before/login-mobile-before.webp) [sau](ui-ux-audit/phase-4-6/after/login-mobile-after.webp)|
|register|85|85|+0|10 9 9 9 12 9 8 7 6 6 → 10 9 9 9 12 9 8 7 6 6|Nhiều trường, chưa thử máy thật|D [trước](ui-ux-audit/phase-4-6/before/register-desktop-before.webp) [sau](ui-ux-audit/phase-4-6/after/register-desktop-after.webp) M [trước](ui-ux-audit/phase-4-6/before/register-mobile-before.webp) [sau](ui-ux-audit/phase-4-6/after/register-mobile-after.webp)|
|forgot|83|83|+0|10 9 9 9 11 9 8 7 6 5 → 10 9 9 9 11 9 8 7 6 5|Chưa xác nhận email đến|D [trước](ui-ux-audit/phase-4-6/before/forgot-desktop-before.webp) [sau](ui-ux-audit/phase-4-6/after/forgot-desktop-after.webp) M [trước](ui-ux-audit/phase-4-6/before/forgot-mobile-before.webp) [sau](ui-ux-audit/phase-4-6/after/forgot-mobile-after.webp)|
|admin-dashboard|75|82|+7|10 7 9 7 10 8 7 6 6 5 → 10 8 9 9 12 9 8 6 6 5|Đến thẳng bộ lọc, số liệu còn dày|D [trước](ui-ux-audit/phase-4-6/before/admin-dashboard-desktop-before.webp) [sau](ui-ux-audit/phase-4-6/after/admin-dashboard-desktop-after.webp) M [trước](ui-ux-audit/phase-4-6/before/admin-dashboard-mobile-before.webp) [sau](ui-ux-audit/phase-4-6/after/admin-dashboard-mobile-after.webp)|
|products|78|80|+2|10 8 8 8 12 7 6 7 6 6 → 10 8 8 8 12 8 7 7 6 6|Nút lớn hơn, bảng nhiều trường|D [trước](ui-ux-audit/phase-4-6/before/products-desktop-before.webp) [sau](ui-ux-audit/phase-4-6/after/products-desktop-after.webp) M [trước](ui-ux-audit/phase-4-6/before/products-mobile-before.webp) [sau](ui-ux-audit/phase-4-6/after/products-mobile-after.webp)|
|skus|80|82|+2|10 8 8 8 12 8 7 7 6 6 → 10 8 8 8 12 9 8 7 6 6|Đỡ co nút, cần kiểm tra tồn thực|D [trước](ui-ux-audit/phase-4-6/before/skus-desktop-before.webp) [sau](ui-ux-audit/phase-4-6/after/skus-desktop-after.webp) M [trước](ui-ux-audit/phase-4-6/before/skus-mobile-before.webp) [sau](ui-ux-audit/phase-4-6/after/skus-mobile-after.webp)|
|sales|80|82|+2|10 8 8 8 12 8 7 7 6 6 → 10 8 8 8 12 9 8 7 6 6|Đỡ co nút, nhiều trạng thái|D [trước](ui-ux-audit/phase-4-6/before/sales-desktop-before.webp) [sau](ui-ux-audit/phase-4-6/after/sales-desktop-after.webp) M [trước](ui-ux-audit/phase-4-6/before/sales-mobile-before.webp) [sau](ui-ux-audit/phase-4-6/after/sales-mobile-after.webp)|
|shipping|67|85|+18|8 7 6 6 10 6 5 7 6 6 → 10 8 9 9 13 9 8 7 6 6|Điều hướng thống nhất, nhiều dòng|D [trước](ui-ux-audit/phase-4-6/before/shipping-desktop-before.webp) [sau](ui-ux-audit/phase-4-6/after/shipping-desktop-after.webp) M [trước](ui-ux-audit/phase-4-6/before/shipping-mobile-before.webp) [sau](ui-ux-audit/phase-4-6/after/shipping-mobile-after.webp)|
|invoices|75|77|+2|10 8 8 8 10 7 6 7 6 5 → 10 8 8 8 10 8 7 7 6 5|Nút lớn hơn, thiếu lịch sử mẫu|D [trước](ui-ux-audit/phase-4-6/before/invoices-desktop-before.webp) [sau](ui-ux-audit/phase-4-6/after/invoices-desktop-after.webp) M [trước](ui-ux-audit/phase-4-6/before/invoices-mobile-before.webp) [sau](ui-ux-audit/phase-4-6/after/invoices-mobile-after.webp)|
|import|79|81|+2|10 8 8 8 11 8 7 7 6 6 → 10 8 8 8 11 9 8 7 6 6|Nút lớn hơn, CSV sai có báo lỗi|D [trước](ui-ux-audit/phase-4-6/before/import-desktop-before.webp) [sau](ui-ux-audit/phase-4-6/after/import-desktop-after.webp) M [trước](ui-ux-audit/phase-4-6/before/import-mobile-before.webp) [sau](ui-ux-audit/phase-4-6/after/import-mobile-after.webp)|
|recommendations|68|77|+9|9 7 8 7 8 8 6 6 5 4 → 9 8 8 8 11 8 8 6 5 6|Có thử lại, phụ thuộc dịch vụ|D [trước](ui-ux-audit/phase-4-6/before/recommendations-desktop-before.webp) [sau](ui-ux-audit/phase-4-6/after/recommendations-desktop-after.webp) M [trước](ui-ux-audit/phase-4-6/before/recommendations-mobile-before.webp) [sau](ui-ux-audit/phase-4-6/after/recommendations-mobile-after.webp)|

address-enter [trước](ui-ux-audit/phase-4-6/before/address-enter-before.webp) [sau](ui-ux-audit/phase-4-6/after/address-enter-after.webp) · ward-list [trước](ui-ux-audit/phase-4-6/before/ward-list-before.webp) [sau](ui-ux-audit/phase-4-6/after/ward-list-after.webp) · remove [trước](ui-ux-audit/phase-4-6/before/remove-before.webp) [sau](ui-ux-audit/phase-4-6/after/remove-after.webp) · suggestions [trước](ui-ux-audit/phase-4-6/before/suggestions-before.webp) [sau](ui-ux-audit/phase-4-6/after/suggestions-after.webp) · shipping-pagination [trước](ui-ux-audit/phase-4-6/before/shipping-pagination-before.webp) [sau](ui-ux-audit/phase-4-6/after/shipping-pagination-after.webp) · product-editor [trước](ui-ux-audit/phase-4-6/before/product-editor-before.webp) [sau](ui-ux-audit/phase-4-6/after/product-editor-after.webp)

## Motion, hiệu năng và hồi quy

Chrome 1440×900 local :8184, PerformanceObserver, bỏ lượt đầu rồi lấy trung vị 3 lượt, đọc sau load 820ms. [Trước](ui-ux-audit/phase-4-6/evidence/perf-before.json) · [Sau](ui-ux-audit/phase-4-6/evidence/perf-after.json)

|Trang|TTFB ms|FCP / LCP ms|CLS / long task|Requests|KiB CSS / JS / ảnh|
|---|---|---|---|---|---|
|Trang chủ|409 → 445|544 / 544 → 576 / 576|0 / 0 cả hai|35|113 / 30 / 2466|
|Chi tiết|416 → 487|524 / 524 → 608 / 608|0 / 0 cả hai|34|120 → 121 / 31 / 400|

LCP tăng, TTFB cũng tăng. Chưa tách được tải máy chủ. Ảnh chủ chiếm phần lớn byte, cần đánh giá kích thước responsive và ưu tiên ảnh đầu. CSS tải trước render, chưa có coverage để loại bỏ. Không thấy shift trong cửa sổ đo, chưa chứng minh cho mọi animation. Không có INP thực địa hay TBT Lighthouse. Không suy rộng sang production theo [Web Vitals](https://web.dev/articles/vitals).

- PASS 109 PHP, 1.405 assertions, 2 Node, view:cache. Chrome thử login sai và đúng, SKU, truy vấn có dấu và không dấu, chuỗi 120 ký tự, rỗng, mũi tên và Enter, Esc, số điện thoại sai, CSV sai, Back/Forward, reload, giảm chuyển động không có ảnh bay, lỗi mạng và phục hồi. Đọc [shop](ui-ux-audit/phase-4-6/evidence/shop-after.json), [checkout](ui-ux-audit/phase-4-6/evidence/journeys-after.json), [admin](ui-ux-audit/phase-4-6/evidence/admin-after.json), [mua](ui-ux-audit/phase-4-6/evidence/purchase.json), [cặp](ui-ux-audit/phase-4-6/evidence/pair.json). URL đọc tức thời ở journeys chưa đổi, shop đợi điều hướng đã mở đúng chi tiết. Xóa truy vấn còn danh sách mặc định.
- FAIL còn cảnh báo ViewTransition. Network ERR_FAILED và offline do chủ động chặn. Không thấy ngoại lệ JS nghiêm trọng. BLOCKED một số lượt chạy đồng thời quá timeout, chạy lại tuần tự thành công.
- NOT TESTED thiết bị vật lý, zoom trình duyệt thực, trình đọc màn hình, gửi mail, ảnh hỏng, giá cực dài, mọi trạng thái hàng nghìn SKU, toàn bộ chuỗi giao và hoàn trả.

## Backlog và điều kiện cho giai đoạn 5

Có thể thử nghiệm giới hạn. Trước phát hành cần kiểm kê thực tế vì tồn đã từng khởi tạo ngẫu nhiên, xác nhận phí và địa bàn với chủ shop, thử hết tồn đồng thời và đối soát hủy. Các việc này thuộc nghiệp vụ riêng. Cần thu thập ảnh SKU, rà vùng sticky và kiểm tra máy thật.

Dùng cặp từ hóa đơn trên chi tiết, giỏ và panel khám phá. Tái sử dụng thẻ, chọn quy cách, toast và giỏ. Đối chiếu mã chính xác, lọc hàng ngừng bán, tồn trống hoặc hết, kiểm tra lại khi thêm. Chỉ giải thích “mua cùng” khi có cặp thật. Tải theo nhu cầu và cho phép dịch vụ lỗi. Chưa kiểm chứng đủ dữ liệu xem, nhấp và chuyển đổi. Đề xuất đo impression thực trong viewport, click, thêm, đơn hoàn tất theo vị trí và SKU, chống đếm lặp, giới hạn thời gian lưu và quyền truy cập, tránh tên, điện thoại và địa chỉ. Chưa triển khai tracking hay cá nhân hóa.
