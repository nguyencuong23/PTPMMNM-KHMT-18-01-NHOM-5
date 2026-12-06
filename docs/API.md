# Hợp đồng API – Đề 01: Web bán hàng gợi ý sản phẩm mua kèm

> Tệp này đặt ở `docs/API.md`. Mọi thay đổi hợp đồng phải sửa tệp này **trước** khi sửa mã, qua pull request.
> Phiên bản hợp đồng: `v1` · Cập nhật: 03/12/2026

## 1. Nguyên tắc chung

| # | Quy tắc | Lý do |
|---|---|---|
| 1 | Trình duyệt chỉ nói chuyện với **Laravel**. Không bao giờ gọi thẳng Python. | Đề yêu cầu; giữ Python ngoài tầm với của người dùng. |
| 2 | Python chỉ lắng nghe `127.0.0.1` (không `0.0.0.0`), cổng `8000`. | Không lộ ra mạng ngoài. |
| 3 | Mọi lời gọi Laravel → Python kèm header `X-Internal-Token: <INTERNAL_TOKEN>`. Sai hoặc thiếu → Python trả `401`. | Chặn tiến trình khác trên máy gọi Python. |
| 4 | Laravel coi **phản hồi của Python là dữ liệu chưa tin cậy**: kiểm tra kiểu, rồi đối chiếu với bảng `products` (chỉ giữ mã tồn tại và đang bán) trước khi hiển thị. | Python lỗi hoặc bị thay thế không được làm hỏng giao diện. |
| 5 | Địa chỉ Python lấy từ `.env` (`PYTHON_SERVICE_URL`), **không** lấy từ yêu cầu của người dùng. | Tránh SSRF. |
| 6 | Python **không nhận đường dẫn tệp tự do**. Chỉ nhận *tên tệp* nằm trong thư mục cố định do Python cấu hình. | Tránh đọc/ghi tệp ngoài ý muốn (path traversal). |
| 7 | Mọi yêu cầu Laravel → Python có `request_id` (chuỗi 1–64 ký tự `[A-Za-z0-9_-]`) để truy vết và chống tạo trùng khi thử lại. | Đề yêu cầu tránh bản ghi trùng. |
| 8 | Timeout gọi Python: `PYTHON_TIMEOUT=3` giây. Tự thử lại tối đa **1 lần**, chỉ với lỗi kết nối và chỉ với `/v1/recommend` (chỉ đọc). `/v1/rules/rebuild` **không** tự thử lại. | Tránh dồn yêu cầu; rebuild không an toàn khi lặp tự động. |

## 2. Giới hạn đầu vào

| Trường | Quy tắc |
|---|---|
| `stock_code` | Chuỗi khớp `^[A-Za-z0-9_-]{1,32}$` |
| `cart` | Mảng 0–50 mã, không trùng lặp |
| `limit` (Python) | Số nguyên 1–20, mặc định 10 |
| `items` (Laravel API) | Tối đa 50 mã, ngăn cách bằng dấu phẩy |
| `request_id` | `^[A-Za-z0-9_-]{1,64}$` |
| `baskets_name` | Khớp `^[a-z0-9_-]{1,64}\.csv$` |
| `min_pair_invoices` | Số nguyên 1–1000, mặc định 5 |
| `max_rules` | Số nguyên 1–5000, mặc định 2000 |

## 3. Python (FastAPI)

### 3.1 `POST /v1/recommend` — gợi ý theo giỏ

Yêu cầu:

```http
POST /v1/recommend
Content-Type: application/json
X-Internal-Token: <INTERNAL_TOKEN>

{"request_id":"req-001","cart":["DEMO-BC"],"limit":10}
```

Phản hồi `200 OK`:

```json
{
  "request_id": "req-001",
  "model_version": "rules-v1",
  "items": [
    {"antecedent": "DEMO-BC", "stock_code": "DEMO-KDR", "pair_invoices": 6, "cart_invoices": 8, "confidence": 0.75, "lift": 0.9375}
  ]
}
```

- Mỗi mã gợi ý xuất hiện một lần và nằm ngoài giỏ. Với nhiều luật cùng đề xuất một món, chọn luật có confidence cao nhất, sau đó số hóa đơn mua cùng lớn nhất, cuối cùng mã `antecedent` nhỏ nhất theo thứ tự từ điển. Ví dụ với giỏ A, B: nếu A→C và B→C cùng confidence nhưng B→C có nhiều hóa đơn hơn, trả C với `antecedent=B`. Hai số đếm và các chỉ số đều thuộc luật đã chọn. Trang chủ cửa hàng dùng cặp này để mở hóa đơn căn cứ.
- Xếp các ứng viên theo confidence giảm dần, số hóa đơn mua cùng giảm dần rồi mã món tăng dần. Không lọc theo lift. Python lấy tối đa `limit`; Laravel lọc sản phẩm đang bán và lấy tối đa 3 món.
- Giỏ rỗng hoặc không có ứng viên hợp lệ: trả `items: []`. Laravel hiện “Chưa có gợi ý”. Giỏ có cả mã mới và mã đã biết vẫn dùng được luật của mã đã biết.

### 3.2 `POST /v1/rules/rebuild` — tính lại luật

Yêu cầu:

```http
POST /v1/rules/rebuild
Content-Type: application/json
X-Internal-Token: <INTERNAL_TOKEN>

{"request_id":"rb-001","baskets_name":"rb-001.csv","min_pair_invoices":5,"max_rules":2000}
```

Python chỉ đọc `BASKETS_DIR/<baskets_name>`. Laravel xuất giỏ hóa đơn cũ (tập `train`) vào đúng thư mục đó trước khi gọi. Hai tiến trình cấu hình cùng một thư mục tuyệt đối. Mỗi lần tính mới dùng một tệp riêng, ghi xong mới gọi API và giữ nguyên nội dung khi thử lại. CSV UTF-8, dấu phẩy, có tiêu đề; mỗi cặp hóa đơn–mặt hàng xuất đúng một dòng. Ví dụ trích hai hóa đơn:

```csv
InvoiceNo,StockCode
D01,DEMO-BC
D01,DEMO-KDR
D02,DEMO-BC
```

Phản hồi `200 OK`:

```json
{
  "request_id": "rb-001",
  "model_version": "rules-v2",
  "rule_count": 2,
  "rules": [
    {"antecedent": "DEMO-BC", "consequent": "DEMO-KDR", "pair_invoices": 6, "antecedent_invoices": 8, "confidence": 0.75, "lift": 0.9375},
    {"antecedent": "DEMO-KDR", "consequent": "DEMO-BC", "pair_invoices": 6, "antecedent_invoices": 8, "confidence": 0.75, "lift": 0.9375}
  ]
}
```

- Python lưu bền kết quả rebuild theo `request_id`. Hai yêu cầu cùng mã và cùng đầu vào chỉ thực hiện một lần, kể cả gửi đồng thời. Khi đã hoàn tất, trả lại đúng phản hồi và phiên bản cũ, không kích hoạt lại phiên bản đó. Cùng mã nhưng đổi đầu vào trả `409`. Laravel không chuyển phiên bản hiện hành về bản cũ khi nhận lại kết quả.
- Laravel **upsert** `rules` theo khóa `(antecedent, consequent, model_version)`. Gọi lại cùng `request_id` không tạo thêm bản ghi.
- Python lưu luật vào `RULES_FILE` để khởi động lại vẫn dùng được, và nạp luật mới ngay sau khi tính xong.

### 3.3 Lỗi

| Mã | Khi nào |
|---|---|
| `401` | Thiếu hoặc sai `X-Internal-Token` |
| `422` | Dữ liệu vào sai (kể cả vi phạm giới hạn ở mục 2) |
| `404` | `baskets_name` không tồn tại trong `BASKETS_DIR` |
| `409` | Dùng lại mã rebuild với đầu vào khác |
| `500` | Lỗi nội bộ (không kèm chi tiết ngăn xếp) |

Định dạng lỗi `422` luôn chỉ ra tên trường:

```json
{"request_id":"req-002","error":"invalid_input","fields":[{"field":"cart","message":"tối đa 50 mã"}]}
```

## 4. Laravel (API công khai cho trang ví dụ dùng lại)

### `GET /api/recommendations?items=DEMO-BC`

- Chỉ đọc, không cần đăng nhập, giới hạn `throttle:60,1`.
- CORS: chỉ cho các origin trong `CORS_ALLOWED_ORIGINS` (`.env`).
- Chỉ trả sản phẩm **đang bán** và **chưa có trong `items`**. Không trả hóa đơn hay dữ liệu khách hàng.

Phản hồi `200 OK`:

```json
{
  "status": "ok",
  "items": [
    {"stock_code": "DEMO-KDR", "name": "Kem đánh răng", "unit_price": 25000, "pair_invoices": 6}
  ]
}
```

Giá trị `status`:

| `status` | Nghĩa | HTTP |
|---|---|---|
| `ok` | Có gợi ý | 200 |
| `empty` | Giỏ rỗng hoặc chưa có lịch sử hoặc không còn ứng viên hợp lệ | 200 |
| `unavailable` | Python lỗi hoặc quá thời gian chờ | 503 |
| `invalid` | `items` sai định dạng (kèm tên trường) | 422 |

Ví dụ `503`:

```json
{"status":"unavailable","items":[],"message":"Chưa có gợi ý, hãy thử lại."}
```

> Trang HTML ở `examples/` phải hiển thị `name` bằng `textContent`, không dùng `innerHTML`.

## 5. Biến môi trường liên quan

| Biến | Nơi dùng | Ví dụ |
|---|---|---|
| `PYTHON_SERVICE_URL` | Laravel | `http://127.0.0.1:8000` |
| `PYTHON_TIMEOUT` | Laravel | `3` |
| `INTERNAL_TOKEN` | Laravel + Python | chuỗi ngẫu nhiên dài, **không commit** |
| `RECOMMEND_LIMIT` | Laravel | `3` |
| `CORS_ALLOWED_ORIGINS` | Laravel | `http://localhost:8080` |
| `BASKETS_DIR` | Python (và Laravel khi xuất tệp) | `/srv/fit4111/exports` |
| `RULES_FILE` | Python | `./var/rules.json` |

## 6. Thử nhanh bằng `curl`

```bash
# Gợi ý cho giỏ chỉ có bàn chải
curl -s -X POST http://127.0.0.1:8000/v1/recommend \
  -H "Content-Type: application/json" -H "X-Internal-Token: $INTERNAL_TOKEN" \
  -d '{"request_id":"req-001","cart":["DEMO-BC"],"limit":10}'

# Thiếu token -> 401
curl -i -X POST http://127.0.0.1:8000/v1/recommend \
  -H "Content-Type: application/json" -d '{"request_id":"x","cart":[]}'

# Giỏ quá 50 mã -> 422 chỉ ra trường "cart"
```

## 7. Kết quả mong đợi với ca demo 10 hóa đơn

| Giỏ | Kết quả |
|---|---|
| `["DEMO-BC"]` | `items` có `DEMO-KDR` với `pair_invoices=6`, `cart_invoices=8` |
| `["DEMO-BC","DEMO-KDR"]` | `DEMO-KDR` không còn trong `items` |
| `["UNKNOWN-1"]` | `items: []` |
