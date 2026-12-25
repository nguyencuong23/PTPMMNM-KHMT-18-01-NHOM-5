# Giai đoạn 4 · Vận hành bán hàng theo SKU

## Trạng thái bàn giao

| Hạng mục | Kết quả |
| --- | --- |
| 4.1–4.2 · Dữ liệu | TiDB có 3.822 sản phẩm và 3.822 SKU gốc. Đã so sánh mã, giá, 5 dòng giỏ cũ, 4 tài khoản, 19.783 hóa đơn và 527.805 dòng chi tiết. Trước khi nâng cấp chưa có đơn trực tuyến |
| 4.3 · Quản trị SKU | Tạo quy cách, tìm kiếm, lọc, chỉnh giá và tình trạng, kiểm kê có lý do và nhật ký. Mỗi sản phẩm cũ chỉ có một SKU nếu chưa nhập thêm |
| 4.4 · Mua hàng | Chọn SKU, gộp hoặc tách dòng, đổi quy cách, kiểm tra lại giá và tồn, đồng bộ giỏ nhỏ |
| 4.5–4.6 · Giao và thu tiền | Chủ shop tự giao. COD chỉ khả dụng khi có phương thức đang bật phù hợp địa chỉ. TiDB đã bật COD tại 34 tỉnh, thành với phí 15.000 đ cho giao tiêu chuẩn và 30.000 đ cho giao nhanh. Chưa tích hợp hãng vận chuyển hoặc thanh toán trực tuyến |
| 4.7 · Quản trị đơn | Duyệt hủy, hoàn tồn, lưu sự kiện, theo dõi giao và thu tiền riêng. Dashboard tính đơn hoàn tất đã thanh toán |
| 4.8–4.10 · Kiểm tra | Chrome, PHPUnit, JavaScript và tranh chấp khóa trên MariaDB. Hướng dẫn và giới hạn ở dưới |

**Nguồn tồn** — Theo yêu cầu chủ shop, cả TiDB và bản sao được khởi tạo cùng một bộ số ngẫu nhiên từ 1 đến 100 cho 3.822 dòng có tồn NULL, tổng 191.289 đơn vị. Cả hai nơi đã chuyển sang tồn sử dụng chính thức, cờ stock_is_demo đều tắt. Giữ 3.822 nhật ký khởi tạo theo tài khoản chủ shop, có ghi nguồn CLI. Chạy lại bước điền trên bản sao không đổi dòng nào. Số này chưa được kiểm đếm và không lấy từ cột stock_quantity ngoài nhánh. Kiểm kê trước khi mở bán. Migration không tự sinh tồn ngẫu nhiên cho SKU mới.

## Hướng dẫn chủ shop

1. Vào **Sản phẩm → SKU và tồn kho**. Mở SKU gốc để kiểm kê hoặc chọn thêm quy cách. Nhập mã duy nhất, giá, nhãn, đơn vị, thuộc tính và ảnh nếu có. Điền số lượng và lý do khi chỉnh tồn. Nếu bản ghi đã thay đổi, tải lại trước khi lưu. Tồn chưa xác định, bằng 0, không có giá hoặc ngừng bán đều chặn mua. Ngưỡng sắp hết từ 1 đến 5.
2. Mở **Đơn hàng → Phương thức giao hàng**. Nhập tên, tỉnh/thành, phường/xã, phí và trạng thái. Để trống phường/xã nếu toàn tỉnh dùng cùng mức phí. Địa chỉ được so khớp theo tên, bỏ khoảng trắng ở hai đầu và không phân biệt hoa thường. Checkout lấy danh mục địa giới trong dự án. Chưa có thời gian giao mặc định.
3. Xem **Đơn hàng trực tuyến**. Tìm mã hoặc lọc trạng thái, xác nhận, chuẩn bị, bàn giao, ghi mã vận đơn nếu có. Chỉ ghi đã thu tiền sau khi đã giao và đối soát. Ghi nhận hoàn tiền là thao tác sổ sách, không chuyển tiền.
4. Khách mở **Đơn mua** để xem lại hoặc yêu cầu hủy trước bàn giao. Chủ shop duyệt trong chi tiết đơn hoặc mục yêu cầu hủy. Chờ duyệt sẽ chặn bước xử lý tiếp theo. Từ chối không đổi tồn. Hủy hợp lệ hoàn lại đúng một lần cho đơn đã trừ kho. Đơn cũ thiếu thông tin SKU không tự cộng tồn.

## Quan hệ và giao dịch

- products 1–n skus. Giá SKU gốc đồng bộ với sản phẩm. Mã sản phẩm gốc dùng cho hóa đơn lịch sử và gợi ý. Một cặp user_id và sku_id chỉ có một dòng cart_items. quoted_price dùng để yêu cầu xác nhận lại.
- shipping_methods lưu phạm vi giao và phí. orders lưu bản chụp địa chỉ, người nhận, phương thức, phí, tổng, khóa checkout và ba trạng thái. order_items giữ mã, tên, nhãn, đơn vị, thuộc tính, giá và số lượng lúc mua.
- Cart khóa người dùng, dòng giỏ, sản phẩm và SKU trong giao dịch ghi. CheckoutService kiểm tra khóa theo người mua, phiên bản giỏ, tồn và phí. Trừ tồn có điều kiện, ghi đơn, dòng hàng, stock_movements, order_events và xóa giỏ trong cùng giao dịch. Lỗi sẽ hoàn tác. Gửi lại cùng khóa trả về đơn trước.
- Gợi ý dùng FastAPI cục bộ. Lần chạy bàn giao huấn luyện từ 19.773 hóa đơn nhập, bỏ 10 hóa đơn demo. Không đưa đơn website vào nguồn hóa đơn cũ. Không cộng doanh thu hóa đơn nhập khác đơn vị tiền vào doanh thu COD.

```mermaid
stateDiagram-v2
    [*] --> pending
    pending --> confirmed
    confirmed --> preparing
    preparing --> shipping
    shipping --> delivered
    shipping --> delivery_failed
    delivery_failed --> shipping
    delivered --> completed : đã nhận tiền
    pending --> cancelled
    confirmed --> cancelled
    preparing --> cancelled
    delivery_failed --> cancelled : chủ shop
```

Vận chuyển có các trạng thái pending, shipping, failed, delivered và cancelled. Thanh toán bắt đầu ở unpaid, có thể ghi nhận processing, failed, paid và refunded. Xem điều kiện chi tiết trong `app-php/app/Services/OrderLifecycle.php`.

## Nâng cấp và phục hồi

Từ thư mục app-php, sao lưu nhất quán trước khi thay đổi. Dừng ghi, kiểm tra phiên bản migration và đối chiếu dữ liệu trên bản sao. Hai migration đã chạy trên MariaDB trước TiDB. Chỉ chạy các đường dẫn chưa áp dụng.

```sh
php artisan migrate:status
php artisan migrate --path=database/migrations/2026_12_21_000001_enable_sku_fulfillment.php
php artisan migrate --path=database/migrations/2026_12_21_000002_mark_demo_stock.php
```

Migration đầu thêm bảng và liên kết, điền SKU gốc và chuyển khóa duy nhất của giỏ. Migration sau thêm cờ nguồn thử mặc định tắt. Kiểm tra số dòng, mã, giá, số SKU thiếu liên kết và số lượng giỏ từng người. Không chạy migrate:fresh trên dữ liệu chung. Migration đầu chủ động từ chối down để bảo vệ lịch sử. Nếu có lỗi, dừng ghi, giữ bản sao hiện trạng, khôi phục bản sao trước nâng cấp vào cơ sở riêng, đối chiếu và chuyển dữ liệu phát sinh trước khi trỏ ứng dụng về bản đã kiểm chứng. Tệp JSON đối chiếu bảng liên quan trên máy bàn giao không thay thế bản sao lưu toàn cụm.

## Kiểm thử và giới hạn

| Ca | Bằng chứng |
| --- | --- |
| TC01–07 | ShoppingTest, CheckoutTest và Chrome kiểm tra hai SKU, cộng dồn, đổi dòng, giới hạn tồn, giá giả, giá thay đổi |
| TC08–11 | CheckoutTest và tests/checkout-race.php. Hai tiến trình tranh đơn vị cuối chỉ một đơn thành công. Cùng khóa trả một mã đơn và trừ một lần |
| TC12–15 | CheckoutTest và Chrome. Ngoài vùng bị chặn, điện thoại sai có lỗi sát trường. Đơn 120.000 đ đổi phí 30.000 sang 15.000 cho tổng 135.000 đ, ban đầu chưa thu tiền |
| TC16–19 | OrderLifecycleTest, ShoppingTest và Chrome. Duyệt hủy hoàn tồn, từ chối giữ nguyên, kiểm tra quyền xem và quản trị |
| TC20–23 | CheckoutTest, ShoppingTest, RecommendationTest và Chrome. Mất gợi ý, lỗi ghi sự kiện giữa giao dịch, sửa dữ liệu gốc, tải lại trang nhận đơn và gửi lại khóa |
| TC24 | Không áp dụng webhook thanh toán. Chỉ có COD do chủ shop ghi nhận |
| TC25 | Đối chiếu trước và sau migration trên bản sao và TiDB. TiDB không có đơn cũ để thử, dữ liệu đơn cũ được kiểm bằng fixture |

109 bài PHP đạt với 1.405 xác nhận, 2 bài JavaScript đạt. Chạy PHPUnit bằng SQLite trong bộ nhớ và FastAPI kiểm thử riêng qua TEST_RECOMMENDER_URL. Chạy `php tests/checkout-race.php` với DB_CONNECTION=mysql và DB_DATABASE trùng PHASE4_TEST_DATABASE trên MariaDB cục bộ chuyên kiểm thử. Không chạy tranh chấp trên TiDB chung.

Chrome đã thử 360, 375, 390, 768, 1024, 1280 và 1440 px trên luồng mua và quản trị, không phát hiện tràn ngang ở các màn hình đã đo. Thử hai tab và chủ động ngắt request AJAX để kiểm tra thông báo. Chưa kiểm trên thiết bị vật lý, Safari, trình đọc màn hình hoặc tải lớn. Chưa phát sinh giao dịch ngân hàng, gửi email hay đặt giao vận thật.

## Chạy cục bộ

- Cửa hàng dùng TiDB tại http://127.0.0.1:8180 và quản trị tại /admin. FastAPI cổng 8001, queue recommendations. Khóa dịch vụ đặt cho phiên chạy, cần đặt cùng RECOMMENDER_TOKEN cho PHP, worker và Python khi khởi động lại. Xem [API](API.md).
- Bản sao riêng tại http://127.0.0.1:8184 có SHOP_PREVIEW bật, phiên đăng nhập riêng và nhãn kiểm thử. Thử sản phẩm UI-4-A, UI-4-B, địa chỉ Hà Nội và Ba Đình. Hai mức phí toàn quốc trùng với TiDB. Bản sao không chứa lịch sử hóa đơn TiDB hay thông tin xác thực thật. Không dùng để đối chiếu doanh thu thật.
- Sau kiểm kê, ưu tiên bổ sung quy cách và ảnh thực, xác nhận chính sách giao. Chỉ tích hợp nhà vận chuyển hoặc cổng thanh toán khi có hợp đồng và môi trường thử.

## Phạm vi giao toàn quốc

Cấu hình gồm 68 phương thức theo tỉnh trên mỗi cơ sở dữ liệu, dùng phạm vi toàn tỉnh với ward để trống. Hai dòng của Ba Đình đã mở rộng ra toàn Hà Nội để không trùng phí. Chủ shop có thể chỉnh hoặc tắt theo tỉnh tại /admin/shipping. Khi đặt mức riêng cho phường, lưu đúng tên có tiền tố như Phường Ba Đình. Không tự cộng dồn phí.

Danh mục `app-php/resources/vietnam-wards.json` là bản chụp từ [Bộ Tài chính](https://ioc.mof.gov.vn/congkhai/tra-cuu/don-vi-hanh-chinh), nguồn Cục Thống kê, cập nhật nguồn 14/12/2026. Đối chiếu 34 đơn vị cấp tỉnh và 3.321 đơn vị cấp xã theo mã tỉnh cha, gồm 2.599 xã, 709 phường và 13 đặc khu. Giữ tên đầy đủ cấp xã và lược tiền tố Tỉnh, Thành phố ở cấp tỉnh để khớp tên vùng giao. Cần cập nhật tệp khi địa giới thay đổi. Danh mục ràng buộc lựa chọn tại giao diện. Phương thức toàn tỉnh trên máy chủ vẫn kiểm tra vùng cấp tỉnh, phí và trường phường/xã bắt buộc theo hợp đồng cũ, không đối chiếu tên phường/xã với tệp khi gửi yêu cầu trực tiếp.
