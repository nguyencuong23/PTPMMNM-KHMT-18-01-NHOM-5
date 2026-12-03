# Kế hoạch thực hiện BTL FIT4111 – Đề 01: Web bán hàng gợi ý sản phẩm mua kèm

> Tài liệu này tóm tắt **các bước làm chung** cho dự án, dựa trên file đề tài (đề 01 + phần hướng dẫn chung + rubric) và file *Hướng dẫn xây dựng ứng dụng PHP và Python trên GitHub*. Mục nào ghi **[Đề xuất]** là gợi ý thiết kế, nhóm có thể đổi nhưng phải ghi lại trong README.

---

## 1. Tóm tắt đề và quyết định công nghệ

**Bài toán.** Khách thêm một sản phẩm vào giỏ → khối **"Thường mua cùng"** hiện tối đa **3 món** khác, có nút thêm vào giỏ. Chủ cửa hàng bấm vào một gợi ý để xem **bao nhiêu hóa đơn cũ chứa cả hai món**. PHP gửi mã các món trong giỏ cho Python và hiển thị danh sách mã được trả về.

**Dữ liệu.** UCI Online Retail: `InvoiceNo` = mã hóa đơn, `StockCode` = mã hàng. Loại hóa đơn hủy và dòng trả hàng. Dùng **hóa đơn cũ để tính gợi ý**, giữ **hóa đơn mới hơn để thử**.

**Công nghệ nhóm đã chọn / đề xuất:**

| Thành phần | Lựa chọn | Ghi chú |
|---|---|---|
| Backend + giao diện | **Laravel** (Blade + Bootstrap/Tailwind + ít JS thuần) | Không dùng frontend riêng (Next.js) vì đề quy định PHP xử lý giao diện và nghiệp vụ |
| CSDL | **MySQL** | Chỉ cài server, thao tác bằng `mysql` CLI, `php artisan tinker`, PDO |
| Dịch vụ mô hình | **Python + FastAPI** [Đề xuất] | Khai phá luật kết hợp (association rules) |
| Ví dụ dùng lại | **1 trang HTML riêng** gọi API của PHP | Mục 5 của đề |
| Quản lý mã | **GitHub** (issue → nhánh → PR → review → release tag) | |

**Quy tắc kiến trúc cần giữ (đề yêu cầu):**
- Trình duyệt ↔ **PHP (Laravel)** ↔ **Python** qua **HTTP/JSON**. PHP **không** để trình duyệt gọi thẳng Python.
- PHP kiểm tra dữ liệu, tính nghiệp vụ, ghi CSDL (truy vấn có tham số – Eloquent/Query Builder đã làm sẵn).
- Python lỗi/quá thời gian chờ → PHP báo trạng thái, cho thử lại, **không tạo bản ghi trùng**.

---

## 2. Sơ đồ luồng dữ liệu

```
 UCI Online Retail (CSV)
          │ nhập (artisan command / trang nhập CSV)
          ▼
   ┌─────────────┐   SQL   ┌──────────────────────────────┐
   │ Laravel     │◄───────►│ MySQL: sản phẩm, hóa đơn cũ, │
   │ (PHP)       │         │ đơn mô phỏng, luật gợi ý     │
   │ giỏ, lọc   │         └──────────────────────────────┘
   │ món, UI     │
   └──┬───────▲──┘
      │ HTTP/JSON
      ▼       │
   ┌─────────────┐
   │ Python      │  khai phá luật kết hợp, trả mã gợi ý
   │ (FastAPI)   │
   └─────────────┘

 Khối "Thường mua cùng" ── cung cấp qua web (API của Laravel) ──► trang HTML riêng (ví dụ dùng lại)
```

---

## 3. Cấu trúc repo [Đề xuất]

Hướng dẫn cho phép theo cấu trúc framework. Với Laravel, đặt cả dự án Laravel trong `app-php/` và **ghi đường dẫn thực tế vào README**.

```
repo/
├─ app-php/                  # dự án Laravel (composer.json, app/, resources/views/, routes/, tests/, database/migrations/, database/seeders/)
├─ service-python/
│   ├─ app/                  # FastAPI: main.py, mining.py, recommend.py
│   ├─ tests/
│   └─ requirements.txt
├─ data/sample/              # CSV mẫu nhỏ (kèm ca demo 10 hóa đơn)
├─ examples/                 # trang HTML "Thường mua cùng" (ví dụ dùng lại)
├─ scripts/                  # cài đặt, nạp dữ liệu mẫu, kiểm thử (.sh)
├─ docs/                     # sơ đồ, mô tả API, nguồn & giấy phép dữ liệu/thư viện
├─ .env.example  .gitignore  README.md  CONTRIBUTING.md  LICENSE
```

Lưu ý: `.env` thật **không commit** (thêm vào `.gitignore` trước commit đầu tiên); `.env.example` chỉ ghi tên biến và giá trị mẫu.

---

## 4. Hợp đồng API [Đề xuất – chốt trước khi viết mã]

### 4.1 Python: gợi ý theo giỏ

```
POST /v1/recommend
{"request_id":"req-001","cart":["DEMO-BC"],"limit":10}

200 OK
{"request_id":"req-001","model_version":"rules-v1","fallback":false,
 "items":[{"stock_code":"DEMO-KDR","pair_invoices":6,"cart_invoices":8,"confidence":0.75,"lift":1.25}]}
```

- Python trả **nhiều ứng viên (ví dụ 10)**; **Laravel lọc**: bỏ món đã ẩn, món đã có trong giỏ, rồi lấy tối đa **3** (số này để ở config, ví dụ `RECOMMEND_LIMIT=3`, để dễ đổi khi bị hỏi bảo vệ).
- Giỏ rỗng hoặc mã chưa có lịch sử → `items: []`, `fallback: true` (Laravel hiện "chưa có gợi ý" hoặc dùng **3 món bán chạy nhất** làm phương án dự phòng; phương án nào thì ghi rõ trong README).
- Lỗi đầu vào → `422` kèm mã lỗi và **tên trường** liên quan.

### 4.2 Python: tính lại luật

```
POST /v1/rules/rebuild
{"request_id":"rb-001","baskets_file":"storage/app/exports/baskets.csv","min_pair_invoices":5}
→ {"model_version":"rules-v2","rule_count":1234}
```

Laravel xuất các giỏ của hóa đơn cũ ra tệp, gọi Python, Python tính luật và trả kết quả; Laravel lưu luật vào bảng `rules` (CSDL đề cũng ghi có "luật"). Cách khác: Python đọc CSDL bằng tài khoản chỉ-đọc. Nhóm chọn một và ghi README.

### 4.3 Laravel: API công khai cho ví dụ dùng lại

```
GET /api/recommendations?items=DEMO-BC
→ {"items":[{"stock_code":"DEMO-KDR","name":"Kem đánh răng","pair_invoices":6}]}
```

Trang HTML ở `examples/` chỉ gọi API này (cần bật CORS nếu chạy khác địa chỉ).

---

## 5. Xử lý dữ liệu UCI Online Retail

1. Tải bộ dữ liệu, ghi **nguồn, phiên bản, giấy phép** (kiểm tra trên trang UCI) vào `docs/`.
2. Quy tắc làm sạch (ghi rõ trong README – được chấm 0,5 điểm):
   - Bỏ hóa đơn hủy: `InvoiceNo` bắt đầu bằng `C`.
   - Bỏ dòng trả hàng: `Quantity <= 0`.
   - Mỗi `(InvoiceNo, StockCode)` chỉ tính **một lần** trong một hóa đơn (hai dòng cùng hóa đơn = một lần mua cùng).
   - [Đề xuất] Bỏ các mã không phải sản phẩm (phí bưu điện, điều chỉnh…) và dòng thiếu mã.
3. **Tách giai đoạn:** sắp theo `InvoiceDate`, ví dụ ~80% cũ nhất để tính luật, ~20% mới nhất để thử. Lưu cờ tách trong CSDL, **cố định tập thử**.
4. **Loại trường khách hàng** (`CustomerID`) khỏi bản phát hành; dùng mã hóa đơn và mặt hàng mẫu.
5. Tạo `data/sample/` nhỏ (đủ chạy thử và demo). File đầy đủ nhập bằng lệnh `artisan` (không nhập nửa triệu dòng qua trình duyệt).

---

## 6. Thiết kế CSDL [Đề xuất]

| Bảng | Cột chính |
|---|---|
| `products` | id, `stock_code` (unique), name, unit_price, `is_active` |
| `invoices` | `invoice_no` (unique), invoice_date, `split` (train/test) |
| `invoice_items` | invoice_id, stock_code, quantity, unit_price |
| `orders` | id, `order_code` (unique), total, status, created_at |
| `order_items` | order_id, stock_code, quantity, unit_price |
| `rules` | antecedent, consequent, pair_invoices, confidence, lift, model_version |
| `import_batches` | id, file_name, valid_rows, error_rows, status |

- Sản phẩm bị ẩn: biến khỏi trang mua và gợi ý nhưng **hóa đơn cũ vẫn xem được** (không xóa sản phẩm, chỉ đổi `is_active`).
- Viết bằng **migration + seeder**; `php artisan migrate:fresh --seed` phải dựng lại được từ CSDL rỗng.

---

## 7. Cài môi trường

**PHP, Composer:** đã cài riêng. Kiểm tra:

```
php -v
composer -V
php -m        # cần: pdo_mysql, mbstring, openssl, fileinfo
```

**MySQL (chỉ server, không cần Laragon/XAMPP)** – chọn một:

- *MySQL Installer*: chọn Custom, chỉ tick **MySQL Server**, đặt mật khẩu root, chạy như dịch vụ nền.
- *Docker (chỉ cho CSDL)*:
  ```
  docker run -d --name mysql-btl -e MYSQL_ROOT_PASSWORD=matkhau -e MYSQL_DATABASE=goiy -p 3306:3306 mysql:8.4
  ```

Tạo CSDL (nếu chưa có): `mysql -u root -p` rồi `CREATE DATABASE goiy CHARACTER SET utf8mb4;`

**Tạo dự án Laravel** (chọn phiên bản theo `php -v`, xem yêu cầu tại laravel.com/docs):

```
composer create-project laravel/laravel app-php
```

Trong `.env`: `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=goiy`, `DB_USERNAME`, `DB_PASSWORD`. Thêm `PYTHON_SERVICE_URL=http://127.0.0.1:8000`.

Thao tác CSDL: `php artisan migrate`, `php artisan db:seed`, `php artisan tinker`, `php artisan db:show`.

**Python:**

```
cd service-python
python -m venv .venv
pip install fastapi uvicorn pandas pytest
uvicorn app.main:app --port 8000
```

---

## 8. Lộ trình các bước

### Phần đầu: nền tảng (đủ để báo cáo giữa kỳ – buổi 4)

| # | Việc | Kết quả cần có |
|---|---|---|
| 1 | Tạo repo GitHub, mời thành viên, dựng cấu trúc, `.gitignore`, `LICENSE`, README khung; tạo **issue** cho từng chức năng và giao người | Repo clone được; mỗi người có việc |
| 2 | Chốt hợp đồng API (mục 4) và ghi vào `docs/` | JSON mẫu cho `/v1/recommend`, `/v1/rules/rebuild`, `/api/recommendations` |
| 3 | Thiết kế CSDL + migration + seeder | `migrate:fresh --seed` chạy được |
| 4 | Xử lý dữ liệu UCI theo mục 5; tạo `data/sample/` | Script làm sạch + tách cũ/mới; số hóa đơn trước/sau lọc |
| 5 | Python: đếm cặp món cùng hóa đơn, tính support/confidence/lift, endpoint `/v1/recommend` và `/v1/rules/rebuild`; có phương án dự phòng | Gọi được bằng `curl`; có `pytest` cơ bản |
| 6 | Laravel: **quản lý gian hàng** (thêm, sửa, ẩn) và **nhập CSV** (xem trước số hóa đơn, dòng hợp lệ, lỗi theo dòng, rồi xác nhận); trang xem hóa đơn theo mã | Chức năng 1 và 2 của rubric chạy được |

### Phần sau: tích hợp, kiểm thử, bàn giao

| # | Việc | Kết quả cần có |
|---|---|---|
| 7 | **Mua hàng + gợi ý trong giỏ:** duyệt danh mục, chi tiết sản phẩm, giỏ (thêm/bớt/đổi số lượng), tính lại tổng theo giá hiện hành, xác nhận đơn mô phỏng, mã đơn, xem chi tiết đơn. Mỗi lần giỏ đổi → gọi Python → lọc → hiện tối đa 3 món (JS `fetch` để cập nhật ngay) | Chức năng 3 và 4 |
| 8 | **Trang chủ cửa hàng:** bấm một gợi ý → xem số hóa đơn mua cùng và danh sách hóa đơn căn cứ (truy vấn trực tiếp CSDL); nút **tính lại gợi ý** sau khi nhập thêm dữ liệu | Chức năng 5 |
| 9 | **Xử lý lỗi + UI/UX:** timeout/lỗi Python → báo trạng thái, cho thử lại; chống tạo trùng (mã đơn/`request_id`); giao diện chạy trên điện thoại, có nhãn, dùng được bàn phím; thông báo chữ khi đang xử lý/lỗi/chưa có kết quả | Mục 4.2 của đề |
| 10 | **Đánh giá + kiểm thử:** (a) tập thử: che một món mỗi giỏ, so khả năng tìm lại với cách gợi ý 3 món bán chạy nhất; (b) tự động hóa **ca demo 10 hóa đơn** (xem mục 9) chạy qua PHP–Python | Số liệu đánh giá + 1 ví dụ mô hình đoán sai (ghi README); test chạy bằng 1 lệnh |
| 11 | **Quy trình GitHub đầy đủ:** ít nhất một vòng issue → nhánh `fix/<số>-...` → PR (`Closes #n`) → review → merge; sửa 1 lỗi có minh chứng và chạy lại ca liên quan; gắn tag, tạo **Release** | Có issue/PR đã review; release cài chạy được |
| 12 | **Ví dụ dùng lại:** trang HTML ở `examples/` gọi API của Laravel; ghi cách dùng vào README | Nhóm nhận chọn bàn chải → thấy kem đánh răng + 6 hóa đơn |
| 13 | **Bàn giao chéo & bảo vệ:** nhờ một bạn cài lại từ CSDL rỗng theo README, bổ sung chỗ thiếu; mỗi người chuẩn bị phần mã mình phụ trách | Sẵn sàng demo + vấn đáp cá nhân |

---

## 9. Ca demo 10 hóa đơn (dùng làm test tự động)

Dữ liệu mẫu: 2 sản phẩm demo `DEMO-BC` (bàn chải), `DEMO-KDR` (kem đánh răng); 10 hóa đơn:

- 6 hóa đơn có **cả hai** món
- 2 hóa đơn chỉ có bàn chải
- 2 hóa đơn chỉ có kem đánh răng

Kiểm tra:

1. Giỏ chỉ có `DEMO-BC` → gợi ý có `DEMO-KDR`; chủ cửa hàng thấy **6** hóa đơn mua cùng (trên **8** hóa đơn có bàn chải).
2. Thêm `DEMO-KDR` vào giỏ → món này **biến khỏi gợi ý**.
3. Mã chưa có lịch sử → trạng thái "chưa có gợi ý" hoặc dự phòng đã công bố.
4. Ẩn một sản phẩm → không còn xuất hiện ở trang mua và gợi ý, nhưng hóa đơn cũ vẫn xem được.

Cách chạy: pytest cho Python; PHPUnit cho Laravel (test tích hợp gọi Python thật qua `PYTHON_SERVICE_URL`, ngoài ra có test dùng `Http::fake()` cho các nhánh lỗi). Gom lại một script trong `scripts/`.

---

## 10. Xử lý lỗi và thử lại (gợi ý cho Laravel)

- Gọi Python bằng `Http::timeout(...)->retry(...)`; bắt lỗi kết nối/timeout.
- Đơn mô phỏng **vẫn lưu và tra cứu được** khi Python lỗi; khối gợi ý hiện "Chưa có gợi ý" kèm nút **Thử lại**.
- Chống trùng: đơn có `order_code` duy nhất (hoặc token chống gửi lặp); `rules` upsert theo `(antecedent, consequent, model_version)`; nhập CSV theo `import_batches`, không nhập lại cùng `invoice_no`.
- Kiểm tra bằng cách **tắt Python → nhập đơn → bật lại → bấm thử lại** và xác nhận kết quả gắn đúng đơn.

---

## 11. Quy trình GitHub (theo hướng dẫn)

```
git switch main
git pull --ff-only
git switch -c fix/12-ten-loi
# sửa mã + thêm test, rồi:
git add <đường dẫn thực tế>
git commit -m "Mô tả ngắn thay đổi"
git push -u origin fix/12-ten-loi
```

- Mở PR vào `main`, mô tả cách chạy test, thêm `Closes #12`.
- Một bạn khác review ở tab *Files changed*, thử lại ca liên quan; xử lý góp ý rồi mới merge.
- Release: `git tag -a v1.0.0 -m "FIT4111 final submission"`, `git push origin v1.0.0`, rồi tạo Release trên GitHub, ghi chú dẫn tới README, vị trí dữ liệu mẫu, lỗi còn gặp. **Nộp đường dẫn Release.**

---

## 12. Nội dung README (đề yêu cầu)

1. **Cài và chạy:** người dùng, chức năng chính, cấu hình máy đã thử, phiên bản PHP/Python/MySQL; lệnh cài, tạo `.env`, `migrate --seed`, nhập dữ liệu, chạy Python, chạy Laravel, chạy kiểm thử; dấu hiệu từng dịch vụ đã sẵn sàng.
2. **Dữ liệu và mô hình:** nguồn, phiên bản, giấy phép của mã bên thứ ba, mô hình, dữ liệu; cách lọc đơn hủy; cách tách cũ/mới; kết quả trên tập thử so với 3 món bán chạy nhất; **một trường hợp hệ thống còn xử lý sai**.
3. **Ví dụ dùng lại:** trang HTML riêng; chọn bàn chải thấy kem đánh răng cùng số hóa đơn căn cứ với dữ liệu demo.
4. Tài khoản/mã đơn thử, link `LICENSE`, số phiên bản.

---

## 13. Đối chiếu rubric (10 điểm)

| Hạng mục | Điểm | Bám vào bước |
|---|---|---|
| 5 nhóm chức năng (mỗi nhóm 0,6) | 3,0 | 6, 7, 8 |
| Cách xử lý dữ liệu (gom theo hóa đơn, bỏ đơn hủy, 6/8 hóa đơn) | 1,0 | 4, 9 (mục 5, 9) |
| Cách xử lý trong ứng dụng (gợi ý, biến khỏi gợi ý, mã mới) | 1,0 | 7, mục 4.1 |
| Dữ liệu và an toàn (ghi cách lọc; bỏ trường khách hàng) | 1,0 | 4, 11 |
| Kiểm thử và sửa lỗi (ca 10 hóa đơn qua PHP–Python; sửa lỗi có minh chứng) | 1,0 | 10, 11 |
| Mã nguồn mở và bàn giao (README, license; release, issue/PR, ví dụ dùng lại) | 1,0 | 11, 12, 13 |
| Đóng góp cá nhân (minh chứng phần mã; giải thích + sửa yêu cầu nhỏ) | 2,0 | 13 |

Chấm chức năng: chạy đầy đủ và tích hợp 0,6; một phần 0,3; chưa làm 0. Tiểu mục 1 điểm chấm 1/0,5/0; tiểu mục 0,5 điểm chấm 0,5/0,25/0.

---

## 14. Phân công (nhóm tự điền)

| Thành viên | Phần phụ trách | Issue / PR |
|---|---|---|
| | | |
| | | |
| | | |

Gợi ý chia theo cụm: (A) dữ liệu + Python; (B) quản lý sản phẩm + nhập CSV; (C) giỏ hàng + đơn + gợi ý trong giỏ; (D) trang chủ cửa hàng + API + trang ví dụ + test/README. Mỗi người nên có ít nhất một issue và một PR do mình phụ trách để có minh chứng cá nhân.

---

## 15. Việc cần chốt

- [ ] Số thành viên, hệ điều hành đang dùng, có dùng Docker không (ảnh hưởng cách cài MySQL và script).
- [ ] Cách cài MySQL (Installer hay Docker).
- [ ] Tỉ lệ tách tập cũ/mới; ngưỡng `min_pair_invoices`.
- [ ] Phương án dự phòng khi chưa có lịch sử: hiện "chưa có gợi ý" hay 3 món bán chạy nhất.
- [ ] Python đọc dữ liệu qua tệp xuất từ Laravel hay đọc CSDL chỉ-đọc.
- [ ] Giấy phép cho mã của nhóm (`LICENSE`).

---

## 16. Tài liệu tra cứu

- UCI Machine Learning Repository – Online Retail
- Laravel Docs: Migrations, Seeding, Eloquent, HTTP Client, Testing
- FastAPI: khai báo dữ liệu đầu vào (Pydantic)
- PHP Manual: truy vấn có tham số với PDO
- GitHub Docs: làm việc theo nhánh/pull request; tạo và quản lý Releases; giấy phép cho repository
- Docker Docs: kiểm tra dịch vụ sẵn sàng trong Compose
