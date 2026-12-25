# Cửa hàng Online — Hướng dẫn cài đặt & chạy local

## Người dùng và chức năng chính

| Người dùng | Chức năng |
|---|---|
| Khách chưa đăng nhập | Tìm kiếm, lọc và xem chi tiết sản phẩm, thử gợi ý mua cùng tại [trang demo](http://127.0.0.1:8000/demo). |
| Khách hàng đã đăng nhập | Thêm sản phẩm vào giỏ, xem gợi ý mua cùng, đặt hàng, theo dõi và yêu cầu hủy đơn. |
| Chủ cửa hàng | Quản lý sản phẩm và đơn hàng, nhập hóa đơn, huấn luyện và đánh giá mô hình gợi ý. |

## 1. Cài đặt môi trường

**Cấu hình đã thử** gồm Ubuntu 26.04.1 LTS (x86_64) trên WSL 2, CPU Intel Core i5-12450HX và 7,6 GiB RAM trong WSL.

Trước khi bắt đầu, bạn cần cài đặt thành công **Ubuntu 26.04** và đăng nhập được vào môi trường dòng lệnh (CLI). Sau khi đăng nhập, cửa sổ terminal sẽ hiển thị dấu nhắc dạng `user@hostname:~$`.

| Công cụ | Phiên bản đã kiểm thử trên Ubuntu 26.04.1 (x86_64) |
|---|---|
| **PHP CLI** | `8.2.37` |
| **Composer** | `2.9.5` |
| **Git** | `2.53.0` |
| **MySQL Server** | `8.4.13` |
| **Python** (cài `python3` và `python3-venv` để tạo môi trường ảo có pip) | `3.14.4` |
| **Node.js** | `22.22.1` |
| **npm** | `9.2.0` |

**Lệnh cài đặt trên Ubuntu 26.04**

```bash
# Cài chứng chỉ CA và curl để tải tệp qua HTTPS
sudo apt update
sudo apt install -y ca-certificates curl

# Thêm kho DEB.SURY.ORG để cài PHP 8.2
curl -fsSLo /tmp/debsuryorg-archive-keyring.deb https://packages.sury.org/debsuryorg-archive-keyring.deb
sudo dpkg -i /tmp/debsuryorg-archive-keyring.deb
echo "deb [signed-by=/usr/share/keyrings/debsuryorg-archive-keyring.gpg] https://packages.sury.org/php/ resolute main" | sudo tee /etc/apt/sources.list.d/php.list
sudo apt update

# Cài Git, MySQL Server, Python, venv, Node.js, npm và unzip
sudo apt install -y git mysql-server python3 python3-venv nodejs npm unzip

# Cài PHP 8.2, các extension PHP và Composer
sudo apt install -y php8.2-{cli,curl,mbstring,mysql,sqlite3,xml,zip,intl} composer

# Đặt PHP 8.2 làm phiên bản mặc định
sudo update-alternatives --set php /usr/bin/php8.2

# Khởi động MySQL Server
sudo service mysql start
```

## 2. Kiểm tra phiên bản

```bash
# Kiểm tra phiên bản các công cụ chính
php -v
composer -V
git --version
mysqld --version
mysql --version
python3 --version
node -v
npm -v

# Kiểm tra phiên bản các gói hỗ trợ và extension PHP
dpkg-query -W ca-certificates curl unzip python3-venv php8.2-{curl,mbstring,mysql,sqlite3,xml,zip,intl}
```

## 3. Chạy dự án local

**Clone repository**

```bash
cd ~
git clone --branch v1.0.3 https://github.com/nguyencuong23/PTPMMNM-KHMT-18-01-NHOM-5.git
cd PTPMMNM-KHMT-18-01-NHOM-5
```

Chọn **một trong hai cách** dưới đây.

### Cách 1: Chạy nhanh bằng script Shell

Từ thư mục `~/PTPMMNM-KHMT-18-01-NHOM-5` (mặc định dùng SQLite để chạy nhanh):

**Bước 1. Cài thư viện PHP và Python, tạo `.env` và chạy migration**

```bash
bash scripts/install.sh
```

**Bước 2. Nạp dữ liệu demo**

```bash
bash scripts/seed.sh
```

Khi được hỏi, nhập `y` để tạo tài khoản chủ cửa hàng và nhập danh mục UCI. Nhấn Enter để bỏ qua.

**Bước 3. Khởi chạy FastAPI và Laravel**

```bash
bash scripts/start.sh
```

Giữ terminal này mở. Nếu cần huấn luyện lại hoặc đánh giá mô hình, thêm `--with-worker` vào cuối lệnh khi khởi chạy.

- [Trang chủ](http://127.0.0.1:8000)
- [Trang demo gợi ý](http://127.0.0.1:8000/demo)

Dự án có sẵn [mô hình hóa đơn](app-python/pretrained/online-retail-demo.gz) (19.689 hóa đơn UCI Online Retail và 10 hóa đơn demo) và [chỉ mục Embedding](app-python/pretrained/embeddings-default.json.gz) cho sản phẩm ngoài hóa đơn, tự nạp khi khởi chạy FastAPI.

**Bước 4. Chạy kiểm thử PHP, Python và JavaScript**

Nếu ứng dụng đang chạy, mở terminal Ubuntu thứ hai và vào thư mục `~/PTPMMNM-KHMT-18-01-NHOM-5` trước khi chạy lệnh sau.

```bash
bash scripts/test.sh
```

### Cách 2: Cài đặt và chạy thủ công (MySQL)

**Bước 1. Vào thư mục mã nguồn PHP**

```bash
cd ~/PTPMMNM-KHMT-18-01-NHOM-5/app-php
```

**Bước 2. Cài đặt thư viện PHP**

```bash
composer install
```

**Bước 3. Tạo file `.env` và khóa ứng dụng**

```bash
cp .env.example .env
php artisan key:generate
```

**Bước 4. Tạo cơ sở dữ liệu MySQL và chạy migration**

Trong thư mục `app-php`, mở MySQL bằng lệnh sau.

```bash
sudo mysql
```

Tại dấu nhắc `mysql>`, chạy các lệnh sau một lần để tạo database và tài khoản riêng cho Laravel. Thay `MAT_KHAU_RIENG` bằng mật khẩu mạnh của bạn trước khi chạy.

```sql
CREATE DATABASE shop_online CHARACTER SET utf8mb4;
CREATE USER 'shop_app'@'localhost' IDENTIFIED BY 'MAT_KHAU_RIENG';
GRANT ALL PRIVILEGES ON shop_online.* TO 'shop_app'@'localhost';
EXIT;
```

Quay lại terminal Ubuntu, mở tệp `.env` bằng Nano.

```bash
nano .env
```

Nhấn `Ctrl + W`, nhập `DB_CONNECTION` rồi nhấn `Enter`. Thay cả 6 dòng cấu hình database bằng nội dung dưới đây, bỏ dấu `#` ở đầu dòng và điền đúng mật khẩu vừa tạo.

```env
DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=shop_online
DB_USERNAME=shop_app
DB_PASSWORD="MAT_KHAU_RIENG"
```

Nhấn `Ctrl + O`, `Enter` để lưu rồi `Ctrl + X` để thoát. Chạy migration để tạo các bảng trong `shop_online`.

```bash
php artisan migrate
```

**Bước 5. Cài thư viện Python và tạo khóa gợi ý**

Từ thư mục `app-php`, chạy một lần.

```bash
cd ../app-python
python3 -m venv .venv
.venv/bin/python -m pip install -r requirements.txt
```

Sau khi cài xong, chạy riêng lệnh sau để tạo khóa.

```bash
python3 -c "import secrets; print('RECOMMENDER_TOKEN=' + secrets.token_hex(32))"
```

Sao chép **cả dòng bắt đầu bằng `RECOMMENDER_TOKEN=`** vừa hiện ra. Chạy `nano ../app-php/.env`, thay toàn bộ dòng `RECOMMENDER_TOKEN=` cũ bằng dòng vừa sao chép và đặt `CACHE_STORE=file`. Lưu và thoát như bước 4.

**Bước 6. Nạp sản phẩm cho mô hình có sẵn**

Từ `app-python`, chuyển sang `app-php` và tạo tài khoản chủ cửa hàng. Tự chọn username, nhập email hợp lệ và mật khẩu ít nhất 8 ký tự.

```bash
cd ../app-php
php artisan owner:create
```

Chỉ tiếp tục khi thấy **Đã tạo tài khoản chủ cửa hàng.** Nếu có lỗi, chạy lại `php artisan owner:create` trong `app-php`.

**Nhập danh mục UCI.** Chạy lệnh sau và nhập đúng username vừa tạo khi được hỏi.

```bash
php artisan products:import-online-retail
```

**Nạp 10 hóa đơn demo.** Chờ nhập danh mục thành công rồi chạy lệnh sau.

```bash
php artisan demo:seed-invoices
```

**Bước 7. Khởi chạy ứng dụng**

Mở 2 terminal Ubuntu, chạy mỗi lệnh trong một terminal và giữ cả 2 hoạt động.

| Dịch vụ | Lệnh |
|---|---|
| FastAPI | `cd ~/PTPMMNM-KHMT-18-01-NHOM-5/app-python && .venv/bin/python main.py` |
| Laravel | `cd ~/PTPMMNM-KHMT-18-01-NHOM-5/app-php && php artisan serve` |

- [Trang chủ](http://127.0.0.1:8000)
- [Trang demo gợi ý](http://127.0.0.1:8000/demo)

Dự án có sẵn [mô hình hóa đơn](app-python/pretrained/online-retail-demo.gz) (19.689 hóa đơn UCI Online Retail và 10 hóa đơn demo) và [chỉ mục Embedding](app-python/pretrained/embeddings-default.json.gz) cho sản phẩm ngoài hóa đơn, tự nạp khi khởi chạy FastAPI.

## 4. Huấn luyện và đánh giá mô hình

### 4.1. Huấn luyện lại

Để dùng dữ liệu UCI, [nhập lịch sử hóa đơn](dataset/README.md) sau khi nạp danh mục ở bước 6. Khi huấn luyện hoặc đánh giá, mở thêm một terminal và chạy hàng đợi.

```bash
cd ~/PTPMMNM-KHMT-18-01-NHOM-5/app-php
php artisan queue:listen recommendations --timeout=0 --rest=3
```

Trong **Quản trị → Gợi ý mua cùng → Trong hóa đơn**, chọn nguồn và ngày cuối rồi bấm **Tính lại gợi ý**. Để dùng cả UCI và demo, chọn **Tất cả hóa đơn** và để trống ngày cuối. Mô hình mới sẽ thay thế mô hình đang dùng.

Với sản phẩm chưa có trong hóa đơn, mở **Quản trị → Gợi ý mua cùng → Ngoài hóa đơn** (không cần worker hàng đợi). Hệ thống dùng model `sentence-transformers/paraphrase-multilingual-MiniLM-L12-v2` để gợi ý theo độ tương đồng tên và danh mục: bấm **Cập nhật chỉ mục Embedding** khi thêm/sửa sản phẩm, hoặc chỉnh **Ngưỡng tương đồng (%)** rồi bấm **Lưu ngưỡng** để lọc ngay.

### 4.2. Phương pháp và kết quả đánh giá

Để tái hiện kết quả, chọn **Hóa đơn đã nhập (trừ demo)**, đặt ngày cuối **30/11/2011** và bấm **Tính lại gợi ý**. Khi hoàn tất, bấm **Đánh giá gợi ý**. Mô hình đóng gói đã học cả tập thử nên cần huấn luyện lại theo mốc này.

Ứng dụng gom các dòng theo mã hóa đơn, loại hóa đơn có mã bắt đầu bằng `C`, dòng trả hàng và mã phí. Lần thử ngày 20/12/2026 trên SQLite thu được 19.689 hóa đơn UCI hợp lệ. Trong đó, 18.874 hóa đơn đến hết ngày 30/11/2011 dùng để huấn luyện. Trong 815 hóa đơn sau đó, 58 hóa đơn chỉ có một mã hàng nên không thể thử.

Với mỗi hóa đơn còn lại, hệ thống che một mã hàng. Cả hai phương pháp đều loại các món còn trong giỏ và được tính đúng nếu tìm lại mã bị che trong ba gợi ý đầu.

| Phương pháp | Tìm lại đúng | Tỷ lệ |
|---|---:|---:|
| Thường mua cùng | 96/757 | 12,68% |
| Ba món bán chạy nhất theo số lượng bán trong tập huấn luyện | 3/757 | 0,40% |

### 4.3. Dự đoán đúng ở hóa đơn 580310

Sau khi che `22086`, giỏ chỉ còn `22910`. Mô hình xếp `22086` đầu tiên vì mã này có tỷ lệ mua cùng `22910` cao nhất, đạt 488/726 hóa đơn (67,22%).

### 4.4. Dự đoán sai ở hóa đơn 579899

Sau khi che `23129`, giỏ còn 11 mã. Tỷ lệ mua cùng cao nhất của `23129` là 1/12 (8,33%) với `23562`, thấp hơn mức 59,02% của món đứng thứ ba. Vì vậy, `23129` chỉ xếp thứ 762.

### 4.5. Trang HTML dùng lại mô hình

Với mô hình đóng gói và dữ liệu demo ở bước 6, mở [Thường mua cùng](http://127.0.0.1:8000/demo), chọn **Bàn chải · DEMO-BC** rồi bấm **Xem gợi ý**. [Trang HTML độc lập](app-php/public/demo.html) gọi [API công khai](docs/API.md#trang-demo) và hiển thị **Kem đánh răng** vì 6/8 hóa đơn có bàn chải cũng có kem đánh răng (75%).

## 5. Nguồn và giấy phép

Xem [danh mục chi tiết](docs/LICENSES.md) để tra cứu nguồn và giấy phép của mô hình, dữ liệu, thư viện và tài nguyên giao diện.

### 5.1. UCI Online Retail

Dự án dùng [Online Retail của Daqing Chen (2015)](https://doi.org/10.24432/C5BW33) từ UCI Machine Learning Repository theo giấy phép [CC BY 4.0](https://creativecommons.org/licenses/by/4.0/). Nhóm đã xóa cột `CustomerID` và giữ nguyên 541.909 dòng dữ liệu. Xem [hướng dẫn tải, chuẩn bị và nhập dữ liệu](dataset/README.md) để tạo danh mục hoặc nhập lịch sử hóa đơn.

### 5.2. Mô hình gợi ý mua cùng

Nhóm dùng [mã Python](app-python/main.py) để tính số lần các sản phẩm xuất hiện cùng nhau. [Bản mô hình ngày 20/12/2026](app-python/pretrained/online-retail-demo.gz) được huấn luyện từ 19.689 hóa đơn UCI và [10 hóa đơn mẫu của nhóm](app-php/app/Console/Commands/SeedDemoInvoices.php).

Nhóm phát hành phần mô hình do mình tạo theo [CC BY 4.0](https://creativecommons.org/licenses/by/4.0/). Khi chia sẻ lại, hãy ghi công Nhóm 5 và Daqing Chen, dẫn liên kết giấy phép và nêu các thay đổi nếu có. Mã nguồn dự án dùng [Apache 2.0](LICENSE).

### 5.3. Thư viện chính của bên thứ ba

| Nguồn | Thư viện và phiên bản đã dùng | Giấy phép |
|---|---|---|
| [Composer](app-php/composer.lock) | Laravel Framework 12.75.0, Laravel Tinker 2.11.1, OpenSpout 4.28.5 | MIT |
| [Composer](app-php/composer.lock) | PHPUnit 11.5.58 | BSD-3-Clause |
| [PyPI](app-python/requirements.txt) | FastAPI 0.168.1, Pydantic 2.14.4 | MIT |
| [PyPI](app-python/requirements.txt) | Uvicorn 0.58.0, python-dotenv 1.2.4 | BSD-3-Clause |
| [PyPI](app-python/requirements.txt) | fastembed 0.10.0 | Apache-2.0 |
| [PyPI](app-python/requirements.txt) | numpy 2.5.5 | BSD-3-Clause |
| [Three.js](app-php/public/living/lib/three.core.min.js) | r180 | [MIT](app-php/public/living/lib/LICENSE) |
| [npm](https://www.npmjs.com/package/chart.js/v/4.4.3) | Chart.js 4.4.3 | MIT |
