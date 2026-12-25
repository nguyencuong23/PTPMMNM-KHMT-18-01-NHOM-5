# Checklist hoàn thiện bài tập lớn

**Đề tài 1 — Xây dựng web bán hàng gợi ý sản phẩm mua kèm**

Đối chiếu với [đề bài và rubric, trang 2–5](DE_TAI_BTL_KHMT.pdf) và [hướng dẫn kiến trúc, GitHub và bàn giao](HUONG_DAN_KIEN_TRUC_MA_NGUON_GITHUB_FIT4111.pdf). Danh sách gồm cả yêu cầu của đề và các bước nhóm cần làm để kiểm tra, bàn giao.

Đánh dấu `[x]` khi hoàn thành. Với lỗi demo, tạo issue ở mục 19 và lưu kết quả kiểm thử thất bại trước khi sửa để có minh chứng cho mục 20.

## Giai đoạn 1 — Đảm bảo demo chạy được

- [x] **01.** Đối chiếu và thống nhất nghiệp vụ tồn kho giữa `dev` và `cuongnm/dev`.
- [x] **02.** Sửa lệnh `php artisan demo:seed-invoices` để cả bàn chải và kem đánh răng đều mua được.
- [x] **03.** Loại sản phẩm hết hàng khỏi gợi ý.
- [x] **04.** Chạy lại toàn bộ kiểm thử PHP và Python, bao gồm ca tích hợp với FastAPI thật.
- [x] **05.** Kiểm tra lại ca 10 hóa đơn từ CSDL trống. Xác nhận 6/8 hóa đơn có bàn chải cũng có kem đánh răng. Khi thêm kem đánh răng vào giỏ, tổng tiền cập nhật và gợi ý đó biến mất.
- [x] **06.** Hoàn thiện [trang HTML độc lập](../app-php/public/demo.html) để nhóm khác chọn bàn chải và xem gợi ý kem đánh răng cùng số hóa đơn mua chung.

## Giai đoạn 2 — Đáp ứng yêu cầu dữ liệu và mô hình

- [x] **07.** Loại thông tin khách hàng, gồm cột `CustomerID`, khỏi dữ liệu trong bản phát hành.
- [x] **08.** Ghi rõ [nguồn, phiên bản, cách tải và giấy phép của UCI Online Retail](../dataset/README.md).
- [x] **09.** Cấu hình giới hạn tải tệp của PHP và Laravel để nhập được bộ dữ liệu đầy đủ.
- [x] **10.** Chạy lại đánh giá trên toàn bộ dữ liệu, chia tập theo thời gian và so sánh với ba sản phẩm bán chạy nhất.
- [x] **11.** Bổ sung ví dụ dự đoán đúng và phân tích một trường hợp dự đoán sai trong [mục 5 của README](../README.md#5-đánh-giá-gợi-ý).

## Giai đoạn 3 — Hoàn thiện bàn giao kỹ thuật

- [x] **12.** Viết script Shell để cài đặt, nạp dữ liệu mẫu, khởi chạy và kiểm thử (`scripts/install.sh`, `scripts/seed.sh`, `scripts/start.sh`, `scripts/test.sh`).
- [x] **13.** Viết hướng dẫn cài đặt và chạy trên Linux (mục 1–3 trong [README](../README.md), gồm cả script Shell và hướng dẫn thủ công).
- [x] **14.** Hoàn thiện [README](../README.md) với môi trường đã thử, vai trò, chức năng, lệnh chạy, kiểm thử và cách dùng trang HTML độc lập.
- [x] **15.** Lập [danh mục nguồn và giấy phép](LICENSES.md) của mã nguồn và mô hình do nhóm phát triển, dữ liệu, thư viện và tài nguyên bên thứ ba. Chưa xác định được nguồn và giấy phép của ảnh cửa hàng và biểu tượng.
- [x] **16.** Bổ sung [sơ đồ kiến trúc](kien-truc-he-thong.drawio) ([xem ảnh](kien-truc-he-thong.png)) và kiểm tra đường dẫn trong tài liệu đóng góp cá nhân.
- [x] **17.** Kiểm thử giao diện trên máy tính và điện thoại, thao tác bằng bàn phím và các trạng thái đang xử lý, lỗi, chưa có kết quả. Chưa đối chiếu báo cáo kiểm thử T17.
- [x] **18.** Dựng lại toàn bộ ứng dụng trên Linux từ CSDL trống theo README và chạy thử ca demo. Đã thử trên Ubuntu 26.04 WSL với SQLite, cặp Bàn chải và Kem đánh răng đạt 6/8 hóa đơn.

## Giai đoạn 4 — Hoàn thiện minh chứng và phát hành

- [x] **19.** Tạo issue cho lỗi demo thực tế, ghi các bước tái hiện, kết quả mong đợi và kết quả thực tế. [Issue #70 — Phí giao hàng không khớp khi chọn Đà Nẵng](https://github.com/nguyencuong23/PTPMMNM-KHMT-18-01-NHOM-5/issues/70).
- [x] **20.** Mở [PR #85](https://github.com/nguyencuong23/PTPMMNM-KHMT-18-01-NHOM-5/pull/85) sửa lỗi, liên kết issue và đính kèm kết quả kiểm thử trước và sau khi sửa.
- [x] **21.** Nhờ thành viên khác chạy thử và review [PR #85](https://github.com/nguyencuong23/PTPMMNM-KHMT-18-01-NHOM-5/pull/85) trên GitHub.
- [x] **22.** Bổ sung [minh chứng đóng góp cá nhân](../chi-tiet-minh-chung/dong-gop-ca-nhan/) cho từng thành viên.
- [x] **23.** Đồng bộ phiên bản cuối đã kiểm thử vào `main` qua [PR #88](https://github.com/nguyencuong23/PTPMMNM-KHMT-18-01-NHOM-5/pull/88).
- [x] **24.** Tạo tag và GitHub Release cho phiên bản đã kiểm tra [v1.0.0](https://github.com/nguyencuong23/PTPMMNM-KHMT-18-01-NHOM-5/releases/tag/v1.0.0) (`b167e30`).
- [ ] **25.** Bàn giao chéo và lưu minh chứng nhóm nhận tự cài từ tag, thử mô hình và dùng trang HTML độc lập.
- [ ] **26.** Chuẩn bị kịch bản demo, vấn đáp và bài tập sửa một yêu cầu nhỏ cho từng thành viên.
