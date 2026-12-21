# Phạm Thị Hồng Chúc

Nhóm 5 · Đề tài 1 – Web bán hàng gợi ý sản phẩm mua kèm

Nhánh `chucpth/*` · [Sơ đồ kiến trúc](../../docs/kien-truc-he-thong.drawio) · Trang `Chuc-chucpth`

## Phần việc và minh chứng

| Công việc | Mã nguồn hiện tại | Commit |
|---|---|---|
| Xem chi tiết sản phẩm, thêm vào giỏ và đổi số lượng theo SKU | [ShopController.php](../../app-php/app/Http/Controllers/ShopController.php) | [`8ca5404`](https://github.com/nguyencuong23/PTPMMNM-KHMT-18-01-NHOM-5/commit/8ca540409437bbdce6a70e53a464ee46231d35be), [`d68f3af`](https://github.com/nguyencuong23/PTPMMNM-KHMT-18-01-NHOM-5/commit/d68f3af4510298e36c95c05c1146f4a9c561f494) |
| Xác nhận đơn theo giá hiện hành và kiểm tra phí giao hàng | [CheckoutService.php](../../app-php/app/Services/CheckoutService.php) | [`d6d5542`](https://github.com/nguyencuong23/PTPMMNM-KHMT-18-01-NHOM-5/commit/d6d5542f50df6985461604087a44a6f857d29cd9), [`88ca76d`](https://github.com/nguyencuong23/PTPMMNM-KHMT-18-01-NHOM-5/commit/88ca76dfae19f31b15bae8c339be1ee67fc501d2) |
| Tra cứu đơn và theo dõi trạng thái | [OrderController.php](../../app-php/app/Http/Controllers/OrderController.php) | [`7c109a6`](https://github.com/nguyencuong23/PTPMMNM-KHMT-18-01-NHOM-5/commit/7c109a687d007afff4171516a2c9f408afc58ac4), [`3f1cf77`](https://github.com/nguyencuong23/PTPMMNM-KHMT-18-01-NHOM-5/commit/3f1cf77b3c1eb5aca7111add8ed25a70e373547c) |
| Quản lý quy cách, tồn kho và lịch sử kiểm kho | [SkuController.php](../../app-php/app/Http/Controllers/Admin/SkuController.php) | [`b7c0bbb`](https://github.com/nguyencuong23/PTPMMNM-KHMT-18-01-NHOM-5/commit/b7c0bbb49a18b75e001d4f8ea8af9cfaa6e4050b) |
| Sửa lỗi tràn menu quản trị | [admin-shell.blade.php](../../app-php/resources/views/components/admin-shell.blade.php) | [`2a5650f`](https://github.com/nguyencuong23/PTPMMNM-KHMT-18-01-NHOM-5/commit/2a5650f48506798f38d080c62c01c9f108c73514) |
| Dựng căn hộ 3D, chọn sản phẩm và thêm vào giỏ | [main.js](../../app-php/public/living/main.js) | [`ff96de7`](https://github.com/nguyencuong23/PTPMMNM-KHMT-18-01-NHOM-5/commit/ff96de785d28d2d509a860a6984ad2eef949f3b7), [`8ddcf8c`](https://github.com/nguyencuong23/PTPMMNM-KHMT-18-01-NHOM-5/commit/8ddcf8c4a51dbdaea3947ae5eca7dcef29dae87e) |

## Cách kiểm tra

1. Đăng nhập, mở căn hộ 3D, chọn sản phẩm còn hàng và thêm một quy cách vào giỏ. Tăng số lượng và kiểm tra tạm tính.
2. Chọn địa chỉ có hỗ trợ giao hàng, xác nhận đơn rồi tra cứu theo mã. Đối chiếu quy cách, số lượng và tổng tiền.
