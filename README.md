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

```
