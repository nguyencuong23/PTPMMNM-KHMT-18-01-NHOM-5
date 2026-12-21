# Nguyễn Mạnh Cường

Nhóm 5 · Đề tài 1 – Web bán hàng gợi ý sản phẩm mua kèm

Nhánh `cuongnm/*` · [Sơ đồ kiến trúc](../../docs/kien-truc-he-thong.drawio) · Trang `Cuong-cuongnm`

## Phần việc và minh chứng

| Công việc | Mã nguồn hiện tại | Commit |
|---|---|---|
| Đăng ký và đăng nhập cho khách hàng, chủ cửa hàng | [RegisterController.php](../../app-php/app/Http/Controllers/RegisterController.php) | [`e1516d1`](https://github.com/nguyencuong23/PTPMMNM-KHMT-18-01-NHOM-5/commit/e1516d16c620cdf7920481fc3690b0756b43988b), [`4a7adf3`](https://github.com/nguyencuong23/PTPMMNM-KHMT-18-01-NHOM-5/commit/4a7adf3bc474ae1fc4dd931d2c1eead211d83339) |
| Nhập hóa đơn Excel, xem chi tiết và kiểm tra dữ liệu lỗi | [InvoiceController.php](../../app-php/app/Http/Controllers/Admin/InvoiceController.php) | [`50a09ac`](https://github.com/nguyencuong23/PTPMMNM-KHMT-18-01-NHOM-5/commit/50a09acb8267783f44e686fc50fa523cb4f3f377), [`4ff0adc`](https://github.com/nguyencuong23/PTPMMNM-KHMT-18-01-NHOM-5/commit/4ff0adc37dd0b1756ca5540639029b979e68dcf4) |
| Lưu giỏ hàng vào cơ sở dữ liệu và chống đặt đơn trùng | [Cart.php](../../app-php/app/Cart.php) | [`cb3aad2`](https://github.com/nguyencuong23/PTPMMNM-KHMT-18-01-NHOM-5/commit/cb3aad2ec112c198635deebef6bc37e00c4a9333) |
| Tính gợi ý mua cùng và đánh giá mô hình | [main.py](../../app-python/main.py) | [`587c29e`](https://github.com/nguyencuong23/PTPMMNM-KHMT-18-01-NHOM-5/commit/587c29e6c4bd1fff57c580efb9f56fca53cda6c8) |
| Kết nối Laravel với Python để huấn luyện và xem kết quả | [RecommendationController.php](../../app-php/app/Http/Controllers/Admin/RecommendationController.php) | [`587c29e`](https://github.com/nguyencuong23/PTPMMNM-KHMT-18-01-NHOM-5/commit/587c29e6c4bd1fff57c580efb9f56fca53cda6c8) |
| Tạo trang demo và đóng gói mô hình có sẵn | [demo.html](../../app-php/public/demo.html) | [`fa42179`](https://github.com/nguyencuong23/PTPMMNM-KHMT-18-01-NHOM-5/commit/fa4217928aacd385cc10c00bf4ee0a776b70c085), [`8262e52`](https://github.com/nguyencuong23/PTPMMNM-KHMT-18-01-NHOM-5/commit/8262e52402073b7fbabf20dad746acffd3afd6fd) |
| Đồng bộ vùng giao hàng giữa quản trị và đặt hàng | [DeliveryAreas.php](../../app-php/app/DeliveryAreas.php) | [`44f50f4`](https://github.com/nguyencuong23/PTPMMNM-KHMT-18-01-NHOM-5/commit/44f50f4022393e723678b3afc13fa492a2a4d077) |

## Cách kiểm tra

1. Với mô hình và dữ liệu mẫu, mở `/demo`, chọn Bàn chải và kiểm tra Kem đánh răng xuất hiện với tỷ lệ 6/8 hóa đơn.
2. Để thử [bản sửa #85](https://github.com/nguyencuong23/PTPMMNM-KHMT-18-01-NHOM-5/pull/85), đặt phí giao toàn Đà Nẵng là 28.000 đ. Chọn Phường Hải Châu khi đặt hàng và kiểm tra phí.
