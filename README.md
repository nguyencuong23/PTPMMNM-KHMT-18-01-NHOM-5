# Cửa hàng Online — Hướng dẫn cài đặt & chạy local

Ứng dụng web quản lý gian hàng và bán hàng xây dựng bằng Laravel 12 (mã nguồn nằm trong `app-php/`).

## 1. Cài đặt môi trường

| Công cụ | Phiên bản | Link tải chính chủ |
|---|---|---|
| **PHP** | `8.2 – 8.4` | https://windows.php.net/download/ · https://www.php.net/downloads.php |
| **Composer** | `2.x (>= 2.2)` | https://getcomposer.org/download/ |
| **Git** | `2.x` | https://git-scm.com/downloads |
| **Node.js** *(tùy chọn)* | `20 – 24` | https://nodejs.org/ |
| **MySQL** | `8.0 / 8.4` | https://dev.mysql.com/downloads/mysql/ *(hoặc dùng sẵn trong Laragon/XAMPP)* |

> **Cách cài nhanh trên Windows (thay cho cài lẻ PHP/Composer):** có thể dùng **Laragon** (https://laragon.org/download/ — có sẵn PHP, Composer, MySQL) hoặc **XAMPP** (https://www.apachefriends.org/ — có sẵn PHP `8.2`, chỉ cần cài thêm Composer).
>
> **Nếu cài PHP trên Windows bằng file ZIP:** vào thư mục vừa giải nén, đổi tên `php.ini-development` thành `php.ini`, mở bằng Notepad rồi xóa dấu `;` ở đầu dòng `extension_dir = "ext"` và các dòng `extension=...` của `mbstring`, `openssl`, `fileinfo`, `zip`, `xml`, `pdo_mysql`. *(Cài qua Laragon/XAMPP/`winget` thì bỏ qua.)*

## 2. Kiểm tra phiên bản

Mở terminal mới và chạy:

```bash
php -v
composer -V
git --version
mysql --version
node -v            # nếu có cài Node.js
```

> **Lưu ý:** Nếu terminal báo không nhận lệnh (`is not recognized` hoặc `command not found`), hãy thêm đường dẫn thư mục cài đặt của **PHP**, **Composer**, **Git** vào biến môi trường **PATH** (*Environment Variables*) rồi mở lại terminal.

## 3. Chạy dự án local

**Bước 1:** Clone repo và vào thư mục mã nguồn:

```bash
git clone https://github.com/nguyencuong23/PTPMMNM-KHMT-18-01-NHOM-5.git
cd PTPMMNM-KHMT-18-01-NHOM-5/app-php
```

**Bước 2:** Cài đặt thư viện PHP:

```bash
composer install
```

**Bước 3:** Tạo file `.env` và khóa ứng dụng:

```bash
cp .env.example .env
php artisan key:generate
```

*(Trên CMD Windows thay `cp` bằng `copy`.)*

**Bước 4:** Tạo database MySQL và chạy migration:

Tạo database trống trong MySQL (vd `CREATE DATABASE shop_online;`) rồi cập nhật trong `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=shop_online
DB_USERNAME=root
DB_PASSWORD=
```

*(Mẫu trên là mặc định của XAMPP/Laragon: cổng `3306`, tài khoản `root`, không mật khẩu. Nếu bạn đặt tên DB khác, đổi cổng, dùng tài khoản khác hoặc có mật khẩu, hãy sửa lại `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` cho khớp với MySQL của bạn.)*

Sau đó chạy migration:

```bash
php artisan migrate
```

**Bước 5:** Khởi chạy server local:

```bash
php artisan serve
```

Mở trình duyệt và truy cập `http://127.0.0.1:8000`.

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

Trong **Quản trị → Gợi ý mua cùng**, chọn nguồn, nhập ngày cuối và bấm **Tính lại gợi ý**. Khi hoàn tất, bấm **Đánh giá gợi ý**. Ngày cuối thuộc tập huấn luyện. Các hóa đơn sau ngày đó của cùng nguồn thuộc tập thử. Để trống ngày sẽ dùng toàn bộ dữ liệu và không có tập thử. Hệ thống loại mã hóa đơn bắt đầu bằng C, dòng trả hàng và mã phí. Đơn mua mô phỏng nằm riêng.

Mỗi hóa đơn thử có ít nhất hai mã khác nhau được che một mã. Mã hóa đơn làm hạt giống để lần sau che đúng món đó. Hai phương pháp cùng loại các mã còn trong giỏ và thử tìm món bị che trong tối đa ba mã. Mốc so sánh dùng tổng số lượng bán trên tập huấn luyện, hòa thì xếp theo mã. Phép đo dùng mã trong lịch sử bán, trước khi lọc danh mục đang bán. Kết quả hiển thị trong 24 giờ cho bộ gợi ý đã đánh giá.

Trên bản [UCI Online Retail](https://archive.ics.uci.edu/dataset/352/online+retail) cục bộ đã lọc, chuẩn hóa mã hàng thành chữ hoa và loại demo, mốc 30/11/2011 cho 18.957 hóa đơn huấn luyện. Trong 816 hóa đơn sau mốc, 58 hóa đơn chỉ có một mã nên được bỏ qua.

| Phương pháp | Tìm lại đúng | Tỷ lệ |
|---|---:|---:|
| Thường mua cùng | 94/758 | 12,40% |
| Ba món bán chạy | 3/758 | 0,40% |

Ở hóa đơn 579899, món bị che là `23129`. Ba mã gợi ý là `22578`, `20969` và `23300`, đều sai. Kết quả phụ thuộc dữ liệu nhập và ngày chia tập.

## Bán hàng theo SKU và COD

Xem [hướng dẫn vận hành giai đoạn 4](docs/GIAI_DOAN_4.md) trước khi nâng cấp cơ sở dữ liệu. Trong quản trị, mở **Sản phẩm → SKU và tồn kho** để kiểm kê. Mở **Đơn hàng → Phương thức giao hàng** để khai báo vùng phục vụ và phí. Khi chưa có phương thức khớp địa chỉ, khách chưa thể xác nhận COD. Xử lý đơn trực tuyến tại `/admin/sales`.

## Khám phá không gian sống 3D

Sau khi chạy Laravel, mở [căn hộ](http://127.0.0.1:8000/explore-3d) trên cổng ứng dụng. Three.js nằm trong public/living. Không cần thêm bundler hoặc migration riêng cho 5A. Dịch vụ Python hiện có bổ sung gợi ý. Xem [cách chạy, mở rộng và fallback](docs/3D_LIVING_SPACE.md) và [kiểm thử](docs/3D_TEST_REPORT.md).
