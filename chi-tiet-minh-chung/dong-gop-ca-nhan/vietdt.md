# Đặng Thế Việt

Nhóm 5 · Đề tài 1 – Web bán hàng gợi ý sản phẩm mua kèm

Nhánh `vietdt/*` · [Sơ đồ kiến trúc](../../docs/kien-truc-he-thong.drawio) · Trang `Viet-vietdt`

## Phần việc và minh chứng

| Công việc | Mã nguồn hiện tại | Commit |
|---|---|---|
| Tìm kiếm, lọc theo trạng thái bán và phân trang sản phẩm quản trị | [ProductController.php](../../app-php/app/Http/Controllers/Admin/ProductController.php) | [`526ffde`](https://github.com/nguyencuong23/PTPMMNM-KHMT-18-01-NHOM-5/commit/526ffdeadd9f648277a12ffc5971de2485674a5e), [`fa39a52`](https://github.com/nguyencuong23/PTPMMNM-KHMT-18-01-NHOM-5/commit/fa39a5273379c7c08be3b12d4b898dd81df3637b) |
| Ẩn sản phẩm thay cho xóa và giữ trang danh sách khi thao tác | [index.blade.php](../../app-php/resources/views/admin/products/index.blade.php) | [`fa39a52`](https://github.com/nguyencuong23/PTPMMNM-KHMT-18-01-NHOM-5/commit/fa39a5273379c7c08be3b12d4b898dd81df3637b) |
| Phân trang và hiển thị sản phẩm đang bán trên trang chủ | [HomeController.php](../../app-php/app/Http/Controllers/HomeController.php) | [`fa39a52`](https://github.com/nguyencuong23/PTPMMNM-KHMT-18-01-NHOM-5/commit/fa39a5273379c7c08be3b12d4b898dd81df3637b) |

## Cách kiểm tra

1. Trong `/admin/products`, tìm một sản phẩm đang bán và thử lọc theo trạng thái bán.
2. Ẩn sản phẩm trên dữ liệu thử. Kiểm tra sản phẩm còn trong quản trị nhưng biến mất khỏi cửa hàng. Hiện lại và kiểm tra lần nữa.
