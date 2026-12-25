# Tiệm Thiết Yếu · Kế hoạch mua theo nhu cầu

**Đề xuất thực hiện theo hai lớp.** Trước tiên cho người biết rõ món cần mua đi thẳng từ tìm kiếm đến sản phẩm. Với người đang xem hàng, đặt một ảnh sinh hoạt bên cạnh những món cụ thể có trong ảnh. Giữ Blade, Be Vietnam Pro, màu xanh ngọc và hổ phách trong `public/tokens.css`, cùng các quy tắc ở `design-system/tiem-thiet-yeu/MASTER.md`. Các đường dẫn mã bên dưới tính từ `app-php/`.

Hồ sơ gồm README và bốn tài liệu đánh giá, giao diện, nghiệp vụ, triển khai. ZIP không có ảnh gốc hoặc tệp thiết kế. Bố cục và tiêu chí dưới đây là đề xuất cho dự án này. Các thay đổi thẻ, chi tiết, giỏ, logo và menu đã làm theo yêu cầu trước là mốc đầu vào. Trang chủ theo chủ đề và nghiệp vụ mới chưa triển khai.

## 1. Hiện trạng và quyết định

| Vị trí và cách kiểm tra | Bằng chứng | Hướng xử lý |
|---|---|---|
| P0 · Mở / trên Chrome rộng 390 px | 3.808 sản phẩm. Mép trên giá đầu tiên ở y ≈ 924 px. Banner, hai hàng danh mục và hai ô lọc chiếm phần lớn màn hình. | Đưa một cặp sản phẩm lên ngay dưới ảnh. Để sắp xếp và lọc sát lưới đầy đủ. Mục tiêu thấy trọn một giá ở 390 × 844 khi chưa cuộn. |
| P0 · Chọn Cốc & ly hoặc /?q=MUG#san-pham | 70 kết quả. Cốc hoa Shop 53.000 VNĐ và Cốc sữa Maids 132.000 VNĐ dùng cùng ảnh. Product::photoPath() chọn theo nhóm. | Ưu tiên ảnh thật theo mã cho các món được giới thiệu. Khi chưa có ảnh riêng, ghi rõ ảnh minh họa, không dùng ảnh nhóm để chứng minh màu hoặc quy cách. |
| P0 · Gõ mã rồi nhấn Enter | HomeController::suggest tìm cả mã và tên. index lọc theo tên. Từ khóa Bàn chải và ban chai đều trả 2 kết quả trong môi trường hiện tại. | Hướng dẫn chọn gợi ý khi tìm bằng mã. Tách việc đồng nhất truy vấn, tìm theo thương hiệu, lọc tồn thành nhiệm vụ backend. |
| P0 · /products/{id} → /cart | Product::stockSummary() tạo số lượng bằng CRC32. variants() tạo lựa chọn theo nhóm. ShopController::add và Cart::price dùng product_id. | Trước mở bán, ngừng dùng số giả để thúc giục mua. Chỉ cho chọn quy cách có thể lưu và xác nhận. Không suy ra tồn kho từ trạng thái đang bán. |
| P0 · /cart → POST /checkout → /orders/{code} | Giỏ cần đăng nhập. OrderController::store kiểm phiên bản và ghi giá đơn. Chưa có bước nhập giao hàng như tài liệu. | Giữ nút xác nhận trực tiếp và /my-orders. Xác minh chính sách miễn phí, đổi trả, địa chỉ và thanh toán trước khi hiển thị cam kết mới. |
| P1 · Tìm giặt, MUG và BOX | Chưa tìm thấy kết quả cho giặt. BOX có 152 kết quả. Nhóm nhanh đang dùng từ khóa. | Thử chủ đề “Góc bàn ăn” trước. Kiểm tra thủ công từng món, tránh tự xem mọi kết quả MUG là hàng phù hợp. |

## 2. Bố cục đề xuất

**Trang chủ trên điện thoại** · Dòng logo, tài khoản và giỏ có số đếm. Tiếp đến là ô tìm kiếm, một hàng lối tắt và ảnh ngang thấp về bàn ăn. Đặt “Góc bàn ăn” cùng liên kết “Xem cốc & ly” ngoài vùng ảnh dễ bị cắt. Ngay dưới là hai thẻ và một phần thẻ kế, cuộn riêng bằng thao tác vuốt hoặc bàn phím. Tiếp đến là danh sách đầy đủ hai cột. Khi tìm kiếm, bỏ cụm giới thiệu và đưa kết quả lên trước.

**Desktop** · Cùng thứ tự thông tin. Ảnh chủ đề chiếm khoảng hai phần năm bề ngang, ba món đặt bên cạnh, tên và giá ngoài ảnh. Bỏ carousel tự chạy ở vị trí này. Lưới chính giữ số cột theo không gian. Một màu nhấn cho hành động mua, nền sáng và chữ đậm cho giá. Không lặp nhãn tồn, mã vạch trang trí, khung lồng nhau hay thứ hạng chưa có số liệu.

**Luồng mua** · Tên, quy cách đã xác minh và giá đứng trước thông tin phụ. Thẻ một lựa chọn có nút thêm, nhiều SKU thật dẫn tới chọn quy cách. Khách chưa đăng nhập thấy hướng dẫn rõ. Chi tiết chỉ cho phóng to ảnh có ích. Giỏ cho sửa từng dòng, báo lỗi gần món liên quan và giữ tổng được máy chủ xác nhận. Trạng thái rỗng dẫn về mua sắm. Đơn mua ưu tiên mã, trạng thái, tổng và thao tác hiện có. Quản trị chỉ dùng nhận diện chung, không mở thêm quy trình nhập liệu trong đợt này.

## 3. Các đợt triển khai và điều kiện chuyển bước

1. **Kiểm kê và đo ban đầu** · Đã kiểm tra trang chủ, kết quả, chi tiết bằng dữ liệu thật và giỏ bằng tài khoản thử. Trước sửa trang chủ, chốt 3 mã đúng chủ đề, ảnh được phép dùng, giá, liên kết và ảnh cắt mobile. Ghi LCP, CLS và dung lượng ảnh ở cùng cấu hình trình duyệt. Chưa có số đo hiệu năng nền.
2. **Thử một chủ đề bằng giao diện** · Sửa resources/views/welcome.blade.php, components/market-card.blade.php trong cùng thư mục views, public/market.css và public/store-theme.css. Dùng lại liên kết ?q=MUG#san-pham. Chỉ dựng thẻ từ sản phẩm thực sự được truyền vào view. Nếu trang hiện tại thiếu hàng phù hợp, hiển thị ảnh và liên kết tới kết quả, không chép cứng giá hay truy vấn DB trong Blade. Để luôn có ba món cố định cần cấp thêm dữ liệu ngoài trang phân trang. Nghiệm thu khi thấy giá ở màn đầu, tìm kiếm không bị đẩy xuống và từng thẻ mở đúng mã.
3. **Hoàn thiện mua hàng** · Rà resources/views/product.blade.php, cart.blade.php, layouts/owner.blade.php, public/product-detail.css, cart.css và cart-ajax.js. Kiểm tra thêm lặp, tải lại, hủy xóa, ngừng bán, mất mạng, dịch vụ gợi ý lỗi và tổng tiền khi chốt. Không thêm form địa chỉ hoặc thanh toán chỉ để minh họa. Không thay tên trường, URL hoặc logic xử lý.
4. **Đợt nghiệp vụ riêng, ngoài phạm vi UI hiện tại** · Chốt nguồn SKU, ảnh, giá và tồn thực. Sau đó bổ sung giỏ theo SKU, nhóm tuyển chọn, chính sách giao, lưu thông tin nhận hàng, kiểm tồn đồng thời và chống đặt trùng. Phân biệt trạng thái thanh toán và trạng thái đơn. Kiểm thử hai quy cách tạo hai dòng, thay đổi giá trước xác nhận, ngoài vùng giao và gửi lại yêu cầu. Chỉ triển khai mua lại, yêu thích khi số liệu cho thấy nhu cầu.

## 4. Nghiệm thu và phát hành

- Chrome ở 320, 360, 390, 768 và 1440 px. Chụp cùng dữ liệu trước và sau. Không tràn ngang toàn trang, vùng chạm ≥ 44 px, tương phản chữ ≥ 4,5:1. Tab và Escape dùng được, đóng menu trả focus đúng chỗ, tôn trọng giảm chuyển động.
- Kiểm tra tên dài, ảnh lỗi, bộ lọc rỗng, từ khóa có và không dấu, đổi thứ tự, xóa lọc, quay lại trang trước. Giữ chỗ ảnh khi tải, chỉ tải trì hoãn phần dưới màn hình.
- Đặt đơn thử trong môi trường cách ly. Đối chiếu dòng hàng, giá, số lượng và mã đơn với trang quản trị. Không dùng dữ liệu khách thật để thử ghi.
- So sánh tỷ lệ tìm rỗng, thêm giỏ từ từng khu vực và đơn được máy chủ xác nhận trên số giỏ bắt đầu mua theo cùng thiết bị, khung giờ. Chưa cài đo lường mới. Không ghi dữ liệu cá nhân.
- Tách thay đổi giao diện thành từng bản có thể hoàn tác. Khi sai giá, sai mã hoặc không thể đặt đơn, quay về bộ Blade và CSS trước đó rồi kiểm tra lại tìm, giỏ và đơn. Chốt người theo dõi lỗi trước phát hành.
