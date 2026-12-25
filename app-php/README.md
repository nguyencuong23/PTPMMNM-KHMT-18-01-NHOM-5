<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## Đăng ký khách hàng

Khách tạo tài khoản tại `/register`. Form báo lỗi ngay dưới ô email nếu địa chỉ đã được sử dụng.

## Quên mật khẩu

Link đặt lại mật khẩu được gửi qua email và dùng URL từ `APP_URL`. Để gửi email, cấu hình `MAIL_MAILER=smtp`, máy chủ SMTP và địa chỉ gửi trong `.env`. Khi chạy local, có thể dùng SMTP thử nghiệm để nhận thư nội bộ. Nếu đang dùng `MAIL_MAILER=log`, form báo tính năng chưa sẵn sàng để tránh ghi link đặt lại vào log.

## Nhập sản phẩm Online Retail

Trong thư mục `app-php`, chạy `composer install` nếu chưa cài các thư viện rồi chạy lệnh sau.

```powershell
php artisan products:import-online-retail
```

Lệnh sẽ hỏi username của chủ cửa hàng. Có thể truyền trực tiếp bằng `php artisan products:import-online-retail cuong`.

Chạy `php artisan migrate` trước lần nhập đầu tiên. Lệnh đọc `dataset/Online Retail VI.xlsx`, lấy tên tiếng Việt (`NameVI`, dự phòng `Description`), danh mục (`Category`) và giá từ lần bán hợp lệ gần nhất của mỗi mã rồi quy đổi GBP sang VNĐ. Sản phẩm mới ở trạng thái Đang bán.

```powershell
php artisan products:import-online-retail cuong --mode=append
php artisan products:import-online-retail cuong --mode=overwrite
php artisan products:import-online-retail cuong --mode=overwrite --stock=100
```

- `append` là chế độ mặc định, chỉ thêm mã mới.
- SKU gốc của sản phẩm mới có tồn mẫu ngẫu nhiên từ 10 đến 100. Dùng `--stock=100` để đặt số lượng cố định cho mã mới.
- `overwrite` thêm mã mới và cập nhật tên và đơn giá của mã trùng, giữ nguyên tồn kho của mọi SKU. Sản phẩm giữ trạng thái bán hiện tại và các mã ngoài Excel được giữ lại.

## Cấu hình production

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://shop.example.com
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax
CACHE_STORE=database
QUEUE_CONNECTION=database
```

- Dùng HTTPS tại máy chủ hoặc reverse proxy. Chuyển các lượt mở trang HTTP sang HTTPS và chỉ trỏ web root vào thư mục `public`.
- Mọi instance dùng chung kho session và cache.
- Thiết lập reverse proxy và công cụ giám sát để bỏ nội dung form xác thực, cookie và địa chỉ URL của trang `/reset-password/{token}` khỏi log.
- Sau khi cấu hình môi trường, chạy `php artisan config:cache`. Trên staging, kiểm tra cookie có `Secure` và `HttpOnly`, và form bị từ chối khi thiếu CSRF.

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

You may also try the [Laravel Bootcamp](https://bootcamp.laravel.com), where you will be guided through building a modern Laravel application from scratch.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com/)**
- **[Tighten Co.](https://tighten.co)**
- **[WebReinvent](https://webreinvent.com/)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel/)**
- **[Cyber-Duck](https://cyber-duck.co.uk)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Jump24](https://jump24.co.uk)**
- **[Redberry](https://redberry.international/laravel/)**
- **[Active Logic](https://activelogic.com)**
- **[byte5](https://byte5.de)**
- **[OP.GG](https://op.gg)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
