# Lã Anh Tuấn

Nhóm 5 · Đề tài 1 – Web bán hàng gợi ý sản phẩm mua kèm

Nhánh `tuanla/*` · [Sơ đồ kiến trúc](../../docs/kien-truc-he-thong.drawio) · Trang `Tuan-tuanla`

## Phần việc và minh chứng

| Công việc | Mã nguồn hiện tại | Commit |
|---|---|---|
| Dùng chung biểu mẫu thêm và sửa sản phẩm, khóa mã hàng khi sửa | [form.blade.php](../../app-php/resources/views/admin/products/form.blade.php) | [`cd43420`](https://github.com/nguyencuong23/PTPMMNM-KHMT-18-01-NHOM-5/commit/cd434200abec316b864f1562bed3d80168a6cd47) |
| Kiểm tra mã hàng trùng kể cả khi khác chữ hoa, chữ thường | [ProductRequest.php](../../app-php/app/Http/Requests/ProductRequest.php) | [`12b0195`](https://github.com/nguyencuong23/PTPMMNM-KHMT-18-01-NHOM-5/commit/12b0195153af938c51dbd15f4ecacc5d83ac2818) |
| Giữ điều kiện lọc khi quay lại danh sách sản phẩm | [ProductController.php](../../app-php/app/Http/Controllers/Admin/ProductController.php) | [`00e9465`](https://github.com/nguyencuong23/PTPMMNM-KHMT-18-01-NHOM-5/commit/00e946528d1c7ec7de0ed304cb2ba60084fb0c96) |

## Cách kiểm tra

1. Trong `/admin/products`, thêm mã `TEST-01` trên dữ liệu thử, sau đó thử thêm `test-01`. Kiểm tra lỗi trùng mã dưới ô nhập.
2. Lọc danh sách, mở sửa sản phẩm và kiểm tra mã hàng bị khóa. Đổi tên, lưu và kiểm tra bộ lọc vẫn được giữ.
