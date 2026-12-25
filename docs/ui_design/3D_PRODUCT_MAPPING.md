# Ánh xạ sản phẩm trong căn hộ 3D

## Phạm vi đã xác minh

Đợt 5A kiểm tra TiDB bằng truy vấn chỉ đọc trên `products` và `skus`. Có 3.822 sản phẩm, 3.808 sản phẩm đang hiển thị và 3.822 SKU thuộc 3.822 sản phẩm. Tại thời điểm kiểm tra, cả 30 SKU dưới đây đều thỏa `Sku::sellable()` và có sản phẩm cha đang bán. Giá và số tồn có thể thay đổi. Xem [nguồn và giới hạn của số tồn](GIAI_DOAN_4.md) trước khi vận hành bán thật.

| Chỉ số | Kết quả |
| --- | ---: |
| Sản phẩm có vị trí riêng | 30/3.822 (0,78%) |
| Tỷ lệ trên sản phẩm đang hiển thị | 30/3.808 (0,79%) |
| SKU có vị trí riêng | 30/3.822 (0,78%) |
| Mô hình minh họa nhóm sản phẩm | 30 |
| Mô hình khớp quy cách đã kiểm chứng | 0 |
| Sản phẩm đang hiển thị chưa có vị trí riêng | 3.778 |

Không SKU nào có `photo_path`, `label` hay `attributes_json` riêng tại thời điểm khảo sát. Hệ thống dùng lại ảnh danh mục. 30 mã đã chọn chỉ dùng 6 ảnh chung, gồm ảnh góc nhà và hộp đựng (mỗi ảnh 8 mã), cốc (5), đèn (4), đồ cá nhân (3) và đồng hồ (2). Ảnh vuông 1.024 × 1.024, ảnh đồ cá nhân 1.536 × 1.024 và góc nhà 1.344 × 756 đủ hiển thị thẻ. Một số ảnh chỉ phản ánh nhóm hàng rất rộng. Không suy ra quy cách, màu, kích thước hay hình dáng chính xác từ những ảnh này.

## Phân loại theo phòng

Chọn thủ công những mặt hàng có mô tả đủ rõ để nhận ra loại đồ vật. Đồ nội thất, kết cấu căn hộ và vật trang trí nằm ngoài bảng không phải điểm mua hàng. Mỗi vị trí trong bảng là một sản phẩm có thể chọn. Tên ngắn trong cột cuối chỉ mô tả hình minh họa. Tên bán hàng hiển thị theo `Product::displayName()`.

| Phòng | Vị trí từ 0 | Mã SKU | Kiểu mô hình | Minh họa |
| --- | ---: | --- | --- | --- |
| kitchen | 0 | `21527` | `teapot` | Ấm trà chấm bi đỏ |
| kitchen | 1 | `21664` | `jar` | Lọ có gân, nắp kem |
| kitchen | 2 | `23328` | `crate` | Sáu chai sữa trong khay |
| kitchen | 3 | `21843` | `stand` | Đế bánh đỏ |
| kitchen | 4 | `23243` | `tins` | Bộ ba hộp thiếc |
| kitchen | 5 | `21535` | `jug` | Bình sữa nhỏ đỏ |
| kitchen | 6 | `22963` | `jam` | Lọ nắp xanh |
| kitchen | 7 | `22063` | `bowl` | Bát dâu tây |
| kitchen | 8 | `21398` | `mug` | Cốc cà phê chấm bi đỏ |
| kitchen | 9 | `21531` | `sugar` | Bát đường đỏ |
| kitchen | 10 | `21393` | `pudding` | Bát pudding xanh chấm bi |
| kitchen | 11 | `20671` | `blueBowl` | Bát xanh dương họa tiết trà |
| living | 0 | `23089` | `candy` | Lọ đựng kẹo |
| living | 1 | `20830` | `frame` | Khung ảnh bạc |
| living | 2 | `37491C` | `greenCandle` | Đế nến gốm xanh lá và xanh dương |
| living | 3 | `22180` | `lamp` | Đèn chấm bi |
| living | 4 | `21794` | `basket` | Giỏ đan |
| living | 5 | `22216` | `lace` | Đế nến trắng dạng ren |
| living | 6 | `22098` | `tissue` | Hộp khăn giấy vuông |
| living | 7 | `37491B` | `yellowCandle` | Đế nến gốm xanh và vàng |
| bedroom | 0 | `84661B` | `clock` | Đồng hồ bàn đen |
| bedroom | 1 | `21429` | `jewelry` | Hộp trang sức kẻ ô |
| bedroom | 2 | `23408` | `linenFrame` | Khung ảnh nhỏ viền vải |
| bedroom | 3 | `22094` | `redTissue` | Hộp khăn giấy đỏ |
| bedroom | 4 | `84661C` | `pinkClock` | Đồng hồ bàn hồng |
| bathroom | 0 | `BC01` | `brush` | Bàn chải đánh răng |
| bathroom | 1 | `KDR01` | `paste` | Kem đánh răng |
| bathroom | 2 | `21774` | `catBottle` | Chai họa tiết mèo |
| bathroom | 3 | `21414` | `dish` | Đĩa xà phòng hình vỏ sò |
| bathroom | 4 | `20960` | `sponge` | Bọt biển tắm hình dưa hấu |

### Phần catalog còn lại

Sàng lọc 3.778 sản phẩm đang hiện ngoài bảng bằng tên gốc viết hoa, xét từ trên xuống và lấy nhóm đầu tiên trùng chuỗi. Đây là danh sách ứng viên để kiểm tra thủ công, không tự gán quy cách hoặc tạo thêm điểm mua hàng.

| Nhóm | Số ứng viên | Chuỗi đối chiếu |
| --- | ---: | --- |
| Tắm | 33 | BATH, SOAP, TOOTH, BÀN CHẢI, KEM ĐÁNH RĂNG |
| Ngủ | 61 | BEDROOM, CUSHION, PILLOW, JEWELLERY BOX, TABLE CLOCK |
| Bếp | 176 | KITCHEN, MUG, TEAPOT, BOWL, MILK JUG, CAKE STAND, DINNER PLATE |
| Khách | 183 | PHOTO FRAME, T-LIGHT, LAMP, WICKER, VASE, LANTERN |
| Chưa phân phòng | 3.325 | Tên chưa đủ căn cứ hoặc mặt hàng không phù hợp, chẳng hạn giấy gói quà, phụ kiện và hàng theo mùa |

Ưu tiên rà 453 ứng viên cho danh sách phụ trước khi dựng thêm mô hình. Có thể dùng lại họ đồng hồ bàn, khung ảnh, đế nến, bát hoặc hộp khăn giấy sau khi xác minh từng mã. Các bộ nhiều món cần kiểm tra số lượng và cách đóng gói trước khi dựng riêng. Sản phẩm có tên không rõ hoặc chỉ có ảnh chung vẫn có thể tìm qua danh mục thông thường. Chưa tính ứng viên vào tỷ lệ phủ 3D.

## Đường đi của dữ liệu

1. [config/living.php](../app-php/config/living.php) ánh xạ mã SKU sang kiểu hình theo thứ tự phòng. PHP có thể chuyển khóa toàn chữ số thành số nguyên. Giữ mã dưới dạng chuỗi khi đối chiếu với dữ liệu và gửi ra trình duyệt. Không dùng mã này thay cho ID.
2. [ExploreController](../app-php/app/Http/Controllers/ExploreController.php) nạp SKU và sản phẩm cha đang bán cùng các SKU đang hoạt động của sản phẩm tại `GET /explore-3d`. Chỉ số vị trí tăng cả khi mã bị ẩn hoặc mất, tránh dịch chuyển vật khác. Dữ liệu hình học không chứa giá, tồn hay trạng thái mua.
3. [apartment.js](../app-php/public/living/apartment.js) định vị theo phòng và chỉ số. [models.js](../app-php/public/living/models.js) dựng hình bằng `buildProduct(kind)`, hướng trước +Z, đáy ở Y = 0, đơn vị xuất là mét. Kiểu hình chỉ gợi ý nhóm hàng và không đổi khi chọn SKU khác nếu chưa có hình đã xác minh.
4. [panel.js](../app-php/public/living/panel.js) hiển thị thông tin SKU, kiểm tra lựa chọn và số lượng, dùng luồng giỏ hàng hiện có. Tồn bằng 0, chưa xác định hoặc thiếu giá hợp lệ phải chặn mua. Máy chủ kiểm tra lại khi ghi giỏ.
5. `GET /explore-3d/related/{id}` dùng ID sản phẩm và gọi bộ gợi ý theo mã sản phẩm gốc. Đọc bảng `rules` trong `app-python/model.sqlite` theo hàm `rank` cho thấy 21531 → 21535 đứng thứ nhất và 21527 → 21531 đứng thứ ba khi xét từng mã riêng. BC01 và KDR01 không có dòng quy tắc. Đây là mốc kiểm thử, không phải danh sách cố định. Khi huấn luyện lại hoặc dịch vụ không hoạt động, kết quả có thể khác.

## Cách mở rộng và kiểm tra

- Tra cứu mã SKU, tên gốc, trạng thái cha, ảnh riêng và quy cách. Khi chưa có ảnh nhiều góc và kích thước xác minh, giữ nhãn minh họa. Không ghép sản phẩm theo tên gần giống.
- Thêm vị trí ở cuối mảng phòng trong `apartment.js` và cặp mã – kiểu ở cùng chỉ số trong `config/living.php`. Khi đổi thứ tự phải cập nhật cả hai tệp và bảng trên.
- Nếu cần kiểu mới, thêm hình trong `models.js`. Dựng theo centimet, dùng màu tập trung ở `palette` và vật liệu PBR ở `materials`. Gộp hình học và màu đỉnh thành một mesh cho mỗi món. Cùng kiểu dùng chung geometry và vật liệu. Không thay đổi trực tiếp vật liệu dùng chung để đánh dấu một món.
- Kiểm tra hình học hữu hạn, đáy tiếp xúc bề mặt, không giao với đồ vật khác, ánh sáng, nhận diện ở góc camera thực, raycast, hotspot, danh sách HTML, ảnh và hành vi khi mã bị ẩn. Thử chọn hai SKU trong dữ liệu thử riêng vì TiDB hiện mỗi sản phẩm chỉ có một mã.
- Mốc đo riêng 30 mô hình trong Chrome WebGL với Three.js 0.180.0 là 60.612 tam giác, 30 lượt vẽ trong một lượt kết xuất không bật bóng. Không có cặp hộp bao sản phẩm giao nhau tại tọa độ gốc, trước khi áp dụng hiệu ứng. Đây không phải số đo toàn căn hộ. Mô hình tạo bằng mã, không tải texture hoặc tệp GLB riêng.
