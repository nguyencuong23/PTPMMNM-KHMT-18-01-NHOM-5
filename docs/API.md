# Gợi ý mua cùng

Laravel gọi FastAPI qua HTTP/JSON tại `RECOMMENDER_URL` (mặc định `http://127.0.0.1:8001`). Xem [cách chạy](COMMANDS.txt). Chỉ mở dịch vụ trên máy cục bộ.

## POST /train

Chỉ chủ cửa hàng có quyền gửi yêu cầu qua Laravel. Python kiểm tra header `Authorization: Bearer <RECOMMENDER_TOKEN>`. Trong invoices, mỗi khóa là InvoiceNo và giá trị là danh sách StockCode. Laravel gom theo ID hóa đơn và bỏ đơn hủy, hàng trả, mã phí. Dữ liệu gửi đi không có thông tin khách hàng.

```json
{"run_id":"951c5676-6407-40cc-b6de-ee5acddda09d","source":"all","until":"2011-11-30","sold":{"A":2,"B":2},"invoices":{"101":["A","B"],"102":["A"]}}
```

Nguồn gồm `all`, `imported` và `demo`. Laravel lọc nguồn và ngày cuối (YYYY-MM-DD, tính cả ngày đó), cộng số lượng bán theo mã vào `sold` và gửi từng mã một lần trên mỗi hóa đơn. Python lưu bản nháp SQLite và trả thống kê kèm `run_id`. Mã 403 báo sai khóa, 409 báo xung đột và 422 báo dữ liệu không hợp lệ.

## POST /publish/{run_id}

Worker kiểm tra mã lần chạy, nguồn, ngày và số hóa đơn trước khi gọi API này bằng cùng khóa Bearer. Python thay cả luật và căn cứ trong một giao dịch. Gửi lại mã đang dùng trả cùng kết quả. Nếu mất phản hồi lúc công bố, worker đối chiếu mã với GET /status.

## POST /evaluate

Worker gửi `run_id` đang dùng và `invoices` của cùng nguồn sau ngày giới hạn, với cùng khóa Bearer. Ví dụ kết quả `{"tested":10,"hits":4,"baseline":2,"skipped":1}` nghĩa là thử 10 hóa đơn, tìm đúng 4 bằng luật mua cùng và 2 bằng số lượng bán, bỏ qua 1 hóa đơn chỉ có một mã. Kết quả lưu trong cache 24 giờ theo từng bộ luật.

## GET /progress

Laravel đưa việc đọc và tính hóa đơn vào hàng đợi riêng. Trang quản trị
gọi GET /admin/recommendations/progress mỗi 2 giây. Khi worker đang chờ
Python, Laravel lấy tiến trình từ GET /progress của FastAPI.
Ví dụ `{"stage":"counting","done":400,"total":1000}` cho biết đã tính 400
trong 1.000 hóa đơn. Khi lưu, giai đoạn chuyển sang saving và đếm theo
sản phẩm. Dịch vụ trả {} khi rảnh. Chạy một tiến trình Uvicorn để các
yêu cầu đọc chung tiến trình. Worker chờ tối đa 600 giây cho POST /train.
Nếu POST /train hết giờ, bản nháp chưa được áp dụng. Lần tính tiếp theo thay bản nháp.

## GET /status

Trả `{}` khi chưa có kết quả. Ví dụ sau khi tính với hai hóa đơn trên

```json
{"run_id":"951c5676-6407-40cc-b6de-ee5acddda09d","source":"all","until":"2011-11-30","invoices":2,"pairs":1,"evidence":true,"updated_at":"2026-12-17T09:00:00+00:00"}
```

## POST /recommend

Gửi `{"codes":["A"]}` (hoặc kèm `"per_item": true` khi giỏ có nhiều món để lấy 1 gợi ý tốt nhất cho từng món theo đúng thứ tự giỏ trước, sau đó mới xếp phần còn lại từ cao xuống thấp, tối đa 100 mã đầu vào) và nhận `{"codes":["B"],"basis":{"B":"A"}}`. Mỗi mã gợi ý có một mã làm căn cứ trong giỏ. Nếu không có ứng viên, kết quả là `{"codes":[],"basis":{}}`.

Điểm A → B bằng số hóa đơn có cả A và B chia cho số hóa đơn có A. Với nhiều món trong giỏ, lấy điểm cao nhất cho từng ứng viên, ưu tiên số lần mua cùng lớn hơn khi bằng điểm, sau đó xếp theo mã. Khi luật hóa đơn (tầng 1) có dưới 10 kết quả, Python bổ sung theo thứ tự: tầng 2 bắc cầu qua hàng xóm Embedding đạt `>= max(0.75, min_score)` có trong hóa đơn (chấm `sim × confidence`), rồi tầng 3 bù trực tiếp bằng hàng xóm Embedding đạt `>= min_score` (mặc định `0.70`); cả hai đều không gán `basis` để tránh tạo liên kết hóa đơn giả. Laravel lọc mã thiếu, đã ẩn và có trong giỏ trước khi lấy tối đa ba món.

## Gợi ý ngoài hóa đơn (Embedding)

Các API này đọc/ghi bảng `embedding_neighbors` trong `model.sqlite` (tự nạp bản sẵn từ `app-python/pretrained/embeddings-default.json.gz` khi trống). Dùng chung khóa `Authorization: Bearer <RECOMMENDER_TOKEN>` trừ `GET /embeddings/status`.

- `GET /embeddings/status` trả `{model, count, top_k, min_score, updated_at}` hoặc `{}` khi chưa tạo chỉ mục.
- `POST /embeddings/train` nhận `{"items":[{"code":"EX1201","text":"Tên | Danh mục"}]}` để tính vector bằng `fastembed`, lưu top-20 cosine và giữ nguyên `min_score` hiện tại. Trả `409` nếu đang chạy.
- `GET /embeddings/similar?code=EX1201` trả danh sách gợi ý đạt ngưỡng `min_score` dạng `{"code":"EX1201","items":[{"code":"...","score":0.87}]}`.
- `POST /embeddings/threshold` nhận `{"min_score":0.55}` (`0` đến `1`) để đổi ngưỡng ngay mà không cần train lại. Trả `409` nếu chưa có chỉ mục.

## Căn cứ của bộ gợi ý đang dùng

Hai API này dùng cùng khóa Bearer với POST /train. Laravel kiểm tra quyền chủ cửa hàng.

- `GET /pairs?page=1` trả stats, page, total và items, tối đa 20 cặp mỗi trang. Với `&code=B`, chỉ lấy các cặp có mã B. Một dòng có dạng `{"first":"B","second":"A","count":1}`.
- `GET /pairs/detail?first=A&second=B` trả `{"invoices":["101"],"first_total":2,"second_total":1}`. Mã 404 cho biết cặp không có trong bộ luật, 409 yêu cầu tính lại bộ luật cũ để lưu căn cứ.

Khi nâng cấp từ phần 4, khởi động lại FastAPI và worker rồi tính lại một lần. Python lưu danh sách mã hóa đơn theo từng sản phẩm cùng giao dịch với bộ luật. CSV mới chỉ thay đổi căn cứ sau khi tính thành công. Để thử 6 lên 7, chọn Tất cả sau khi nhập thêm hóa đơn có DEMO-BC và DEMO-KDR. Nguồn 10 hóa đơn demo chỉ gồm DEMO001 đến DEMO010.

## Kiểm thử

Chạy từ thư mục gốc với môi trường Python đã cài theo COMMANDS.txt. Dùng dịch vụ và tệp mô hình riêng vì kiểm thử sẽ thay bộ gợi ý.

```powershell
.\app-python\.venv\Scripts\python.exe -m unittest discover -s app-python
$env:MODEL_DB="$env:TEMP\recommendation-test.sqlite"
$env:RECOMMENDER_TOKEN='local-test'
.\app-python\.venv\Scripts\python.exe -m uvicorn main:app --app-dir app-python --port 8491
```

Trong cửa sổ PowerShell thứ hai

```powershell
Set-Location app-php
$env:TEST_RECOMMENDER_URL='http://127.0.0.1:8491'
$env:RECOMMENDER_TOKEN='local-test'
php vendor/bin/phpunit --filter RecommendationTest
```

## Biểu mẫu Laravel cho đơn trực tuyến

Các đường dẫn sau dùng phiên đăng nhập, CSRF và phương thức giả lập PATCH của Laravel. Nội dung thành công chuyển hướng về Blade, ngoại trừ cập nhật số lượng qua AJAX.

| Phương thức và đường dẫn | Dữ liệu và kết quả |
| --- | --- |
| POST /cart/{id} | id sản phẩm, sku_id, quantity, quoted_price. Chỉ tự chọn khi đúng một SKU. Giá chốt luôn lấy từ kho |
| GET /cart/suggestions?offset=10 | Trả JSON `{html, next_offset}` cho từng đợt 10 thẻ gợi ý tiếp theo (tối đa 30 món, dùng cache 60 giây khi vừa mở `/cart`) |
| PATCH /cart/{id} | sku_id, version, action thuộc plus, minus, remove, switch, accept. switch dùng target_sku_id. accept yêu cầu phiên bản hiện tại. plus và minus nhận JSON khi gửi Accept application/json, gồm quantity, subtotal_formatted, total_formatted, total_qty và version |
| GET /checkout | Kiểm tra giỏ, hiển thị vùng giao và cấp checkout_key |
| POST /checkout | recipient_name, phone, province, ward, address, note tùy chọn, shipping_method_id, quoted_fee, payment_method=cod, version và checkout_key dạng UUID. Gửi lại cùng khóa và tài khoản trả về cùng mã đơn |
| GET /my-orders và /orders/{code} | Danh sách của tài khoản và chi tiết theo quyền |
| POST /orders/{code}/cancel | reason bắt buộc |
| /admin/skus và /admin/shipping | Chủ shop dùng GET danh sách, POST tạo, PATCH /{id} sửa. SKU yêu cầu revision khi sửa và reason khi đổi tồn |
| /admin/sales và /admin/sales/{code} | Chủ shop GET danh sách và chi tiết, PATCH chi tiết bằng `action` hoặc `status` (đổi thẳng trạng thái đơn, đồng bộ vận chuyển và hoàn tồn khi hủy; chặn hủy trực tiếp đơn đã thanh toán/hoàn tất và chặn mở lại đơn đã hủy), `tracking_code` và `event_note` khi cần |
| /admin/recommendations/embeddings | Chủ shop GET danh sách sản phẩm ngoài hóa đơn, `POST .../train` tạo chỉ mục Embedding, `POST .../threshold` lưu `min_score_pct` (0–100), `GET .../similar?code=` xem trước top-5 tương đồng (JSON) |
| PATCH /admin/cancellations/{id} | decision là approved hoặc rejected |

Xem [vòng đời đơn](ui_design/GIAI_DOAN_4.md). Hợp đồng FastAPI giữ nguyên. Giỏ chuyển tập mã sản phẩm gốc đã loại trùng cho dịch vụ gợi ý.

## Trang demo

Hai đường dẫn GET công khai trả JSON cho [demo.html](../app-php/public/demo.html). Gửi `Accept: application/json`.

- `/demo/products` trả danh sách sản phẩm đang bán có SKU mua được, gồm `id`, `stock_code` và `name`. Danh sách và gợi ý dùng tên tiếng Việt nếu có bản dịch, nếu thiếu thì dùng tên gốc.
- `/demo/products/{id}` nhận một ID từ danh sách, trả tối đa ba món khác theo thứ tự gợi ý. Ví dụ với bàn chải trong bộ demo là `[{"name":"Kem đánh răng","stock_code":"DEMO-KDR","price":"25.000 đ","together":6,"total":8}]`. Trường `together` đếm hóa đơn có cả hai món, `total` đếm hóa đơn có món đầu vào trong bộ dữ liệu đã huấn luyện. Laravel giữ khóa dịch vụ và mã hóa đơn ở phía máy chủ.
- Khi chưa có gợi ý, kết quả là `[]`. HTTP 404 báo sản phẩm không còn khả dụng, 503 báo không lấy được gợi ý hoặc số liệu, 429 báo cần chờ trước khi thử lại.

## Căn hộ 3D trên Laravel

- `GET /explore-3d` là trang Blade công khai. Query tùy chọn `sku` chỉ mở một mã trong danh sách đang hiển thị. `POST /login` nhận thêm `living` từ trang này. Với khách mua đã xác thực, mã hợp lệ chỉ dẫn về route cố định explore.3d. Không nhận URL bên ngoài.
- `GET /explore-3d/related/{id}` chỉ dành cho ID sản phẩm đã ánh xạ. Lỗi 404 nếu ngoài phạm vi, giới hạn 60 lần/phút. Trả `available` và `items` gồm name, url và code. Code null dẫn đến chi tiết thường. Dịch vụ không khả dụng trả available=false. Danh sách rỗng với available=true nghĩa là chưa có gợi ý phù hợp.
- `POST /cart/{id}` dùng form hiện tại, session đăng nhập, CSRF và Accept application/json. Gửi sku_id, quantity và quoted_price. Thành công trả ok, quantity tổng và miniCart do Blade render. Lỗi nghiệp vụ 422 có message hoặc errors. 401/419 cần đăng nhập hoặc tải lại. Không tự gửi lại khi mất mạng. Không thay đổi hợp đồng redirect của form HTML.
