# Cửa hàng Online — Hướng dẫn cài đặt & chạy local

Ứng dụng web quản lý gian hàng và bán hàng xây dựng bằng Laravel 12 (mã nguồn nằm trong `app-php/`).

## 1. Cài đặt môi trường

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

**Bước 1. Clone repository và vào thư mục mã nguồn PHP**

```bash
cd ~
git clone https://github.com/nguyencuong23/PTPMMNM-KHMT-18-01-NHOM-5.git
cd PTPMMNM-KHMT-18-01-NHOM-5/app-php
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

**Bước 5:** Khởi chạy server local:

```bash
php artisan serve
```

Mở trình duyệt và truy cập `http://127.0.0.1:8000`.

Khi nhập hóa đơn, Laravel nhận tệp tối đa 30 MiB. Lệnh [`php artisan serve`](app-php/app/Console/Commands/ServeCommand.php) của dự án đặt các giới hạn PHP sau cho máy chủ cục bộ. Nếu dùng máy chủ khác, cấu hình tương ứng trong `php.ini` của PHP phục vụ web, kiểm tra giới hạn của máy chủ web rồi khởi động lại dịch vụ.

```ini
upload_max_filesize = 40M
post_max_size = 42M
memory_limit = 512M
```

## Nguồn dữ liệu

Dự án dùng [Online Retail của Daqing Chen (2015)](https://doi.org/10.24432/C5BW33) từ UCI Machine Learning Repository theo giấy phép [CC BY 4.0](https://creativecommons.org/licenses/by/4.0/). Nhóm đã xóa cột `CustomerID` và giữ nguyên 541.909 dòng dữ liệu. Xem [hướng dẫn tải, chuẩn bị và nhập dữ liệu](dataset/README.md) để tạo danh mục hoặc nhập lịch sử hóa đơn.

## 4. Chạy gợi ý mua cùng

Dùng Python 3.12. Từ thư mục gốc, chạy PowerShell để cài thư viện và tạo khóa một lần.

```powershell
python -m venv app-python\.venv
.\app-python\.venv\Scripts\python.exe -m pip install -r app-python\requirements.txt
python -c "import secrets; print(secrets.token_hex(32))"
```

Đặt khóa vào `RECOMMENDER_TOKEN` trong `app-php/.env`. Đặt `CACHE_STORE=file`, chạy migration ở bước 4 và khởi động lại Laravel. Giữ thêm hai terminal mở từ thư mục gốc.

**Terminal Python** dùng cùng khóa với Laravel.

```powershell
Set-Location app-python
.\.venv\Scripts\python.exe main.py
```

**Terminal Laravel** chạy tiến trình nền.

```powershell
Set-Location app-php
php artisan queue:listen recommendations --timeout=0 --rest=3
```

Web và worker dùng chung thư mục trên một máy. Laravel tạo tiến trình mới cho mỗi lượt lấy việc. Nếu mất kết nối, tiến trình nghe vẫn tiếp tục. Kiểm tra kết quả trên trang quản trị và gửi lại yêu cầu đã thất bại hoặc hết hạn sau 2 phút chờ.

Hàng đợi và khóa cache gợi ý được tách theo tên máy và đường dẫn dự án. Nếu hai môi trường trùng cả hai, đặt `RECOMMENDER_INSTANCE` khác nhau trong từng file `.env`. Web và worker cùng môi trường phải dùng cùng cấu hình và dịch vụ Python.

Sau khi nâng cấp, khởi động lại Python và worker trước khi tính lại. Xem [lệnh tạo dữ liệu demo](docs/COMMANDS.txt) và [kiểm thử PHP–Python](docs/API.md).

## 5. Đánh giá gợi ý

### 5.1. Phương pháp đánh giá

Trong **Quản trị → Gợi ý mua cùng**, chọn nguồn, nhập ngày cuối và bấm **Tính lại gợi ý**. Khi hoàn tất, bấm **Đánh giá gợi ý**. Ngày cuối thuộc tập huấn luyện. Các hóa đơn sau ngày đó của cùng nguồn thuộc tập thử. Để trống ngày sẽ dùng toàn bộ dữ liệu và không có tập thử. Hệ thống loại mã hóa đơn bắt đầu bằng C, dòng trả hàng và mã phí. Đơn mua mô phỏng nằm riêng.

Mỗi hóa đơn thử có ít nhất hai mã khác nhau được che một mã. Mã hóa đơn làm hạt giống để lần sau che đúng món đó. Hai phương pháp cùng loại các mã còn trong giỏ và thử tìm món bị che trong tối đa ba mã. Mốc so sánh dùng tổng số lượng bán trên tập huấn luyện, hòa thì xếp theo mã. Phép đo dùng mã trong lịch sử bán, trước khi lọc danh mục đang bán. Kết quả hiển thị trong 24 giờ cho bộ gợi ý đã đánh giá.

### 5.2. Kết quả đánh giá

Lần kiểm tra ngày 20/12/2026 dùng toàn bộ [tệp Online Retail của nhóm](dataset/README.md) trên SQLite trống. Trong 541.909 dòng, ứng dụng bỏ qua 9.288 dòng hủy, 1.336 dòng trả hàng và 2.328 dòng phí. Có 2.014 dòng không thống nhất thời gian trong cùng hóa đơn và 1.168 dòng không đạt quy tắc đơn giá. Vì ứng dụng loại cả hóa đơn có lỗi, 4.010 dòng khác thuộc các hóa đơn đó cũng bị loại. Kết quả nhập là 521.765 dòng thuộc 19.689 hóa đơn.

Chọn **Hóa đơn đã nhập (trừ demo)** và ngày cuối **30/11/2011**. FastAPI dùng 18.874 hóa đơn để huấn luyện. Trong 815 hóa đơn sau mốc, 58 hóa đơn chỉ có một mã nên còn 757 hóa đơn để đánh giá.

| Phương pháp | Tìm lại đúng | Tỷ lệ |
|---|---:|---:|
| Thường mua cùng | 96/757 | 12,68% |
| Ba món bán chạy | 3/757 | 0,40% |

### 5.3. Dự đoán đúng ở hóa đơn 580310

Sau khi che mã `22086`, giỏ chỉ còn `22910`. Mô hình lần lượt gợi ý `22086`, `22952` và `22909`. Món bị che đứng **thứ nhất**.

Trong 726 hóa đơn huấn luyện có `22910`, có 488 hóa đơn cũng chứa `22086` (67,22%). Hai món tiếp theo chỉ xuất hiện cùng `22910` lần lượt 223 và 206 lần.

### 5.4. Dự đoán sai ở hóa đơn 579899

Sau khi che mã `23129`, giỏ còn 11 mã. Với mỗi món có thể gợi ý, [hàm xếp hạng](app-python/main.py) tính tỷ lệ mua cùng với từng món trong giỏ rồi lấy tỷ lệ cao nhất làm điểm. Bảng dưới đây cho biết cặp sản phẩm nào quyết định điểm của từng ứng viên trên tập huấn luyện.

| Hạng | Mã ứng viên | Mã trong giỏ | Số hóa đơn có cả hai / số hóa đơn có mã trong giỏ | Điểm |
|---:|---|---|---:|---:|
| 1 | `22578` | `22577` | 359/498 | 72,09% |
| 2 | `20969` | `20970` | 149/249 | 59,84% |
| 3 | `23300` | `23301` | 494/837 | 59,02% |
| 762 | `23129` (món bị che) | `23562` | 1/12 | 8,33% |

Mô hình tìm thấy `23129`, nhưng ngay cả cặp có điểm cao nhất của món này cũng chỉ xuất hiện cùng nhau một lần. Điểm 8,33% thấp hơn nhiều so với 59,02% của món thứ ba, nên `23129` không lọt vào ba gợi ý.

### 5.5. Hạn chế và hướng cải thiện

Khi giỏ có nhiều món, cách lấy điểm cao nhất chỉ dựa vào một cặp cho mỗi ứng viên. Có thể thử kết hợp thông tin từ nhiều món trong giỏ, sau đó so sánh số lần tìm đúng trên cùng 757 hóa đơn với cùng các mã bị che để kiểm tra liệu cách này có cải thiện kết quả hay không.

## Trang HTML dùng lại gợi ý

Mở [Thường mua cùng](http://127.0.0.1:8000/demo) hoặc đường dẫn `/demo` trên máy chủ Laravel của bạn. Trang [demo.html](app-php/public/demo.html) dùng JavaScript và [API công khai](docs/API.md#trang-demo), không cần đăng nhập. Mở qua HTTP để trang gọi được Laravel.

Để thử ca bảo vệ, dùng CSDL và dịch vụ Python riêng cho demo. Chạy [lệnh tạo 10 hóa đơn](docs/COMMANDS.txt), bật FastAPI và worker như hướng dẫn trên. Trong **Quản trị → Gợi ý mua cùng**, chọn **10 hóa đơn demo**, để trống ngày cuối, bấm **Tính lại gợi ý** và đợi hoàn tất. Thao tác này thay bộ gợi ý đang dùng.

Tại `/demo`, chọn **Bàn chải · DEMO-BC** rồi bấm **Xem gợi ý**. Kết quả là **Kem đánh răng** với 6/8 hóa đơn (75%). Trang hiển thị tối đa ba món. Bộ demo chỉ có một món khác để gợi ý.

## Bán hàng theo SKU và COD

Xem [hướng dẫn vận hành giai đoạn 4](docs/GIAI_DOAN_4.md) trước khi nâng cấp cơ sở dữ liệu. Trong quản trị, mở **Sản phẩm → SKU và tồn kho** để kiểm kê. Mở **Đơn hàng → Phương thức giao hàng** để khai báo vùng phục vụ và phí. Khi chưa có phương thức khớp địa chỉ, khách chưa thể xác nhận COD. Xử lý đơn trực tuyến tại `/admin/sales`.

## Khám phá không gian sống 3D

Sau khi chạy Laravel, mở [căn hộ](http://127.0.0.1:8000/explore-3d) trên cổng ứng dụng. Three.js nằm trong public/living. Không cần thêm bundler hoặc migration riêng cho 5A. Dịch vụ Python hiện có bổ sung gợi ý. Xem [cách chạy, mở rộng và fallback](docs/3D_LIVING_SPACE.md) và [kiểm thử](docs/3D_TEST_REPORT.md).
