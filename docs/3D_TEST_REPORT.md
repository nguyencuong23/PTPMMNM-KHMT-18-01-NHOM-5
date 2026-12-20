# Kiểm thử căn hộ 5A

Chrome trên Windows, Playwright với WebGL2. Đọc TiDB qua :8180. Ghi giỏ và đặt hàng chỉ trên MariaDB thử. Bản sao :8187 dùng cấu hình thử ngoài repo cho cùng một sản phẩm có hai SKU, giả lập một SKU hết tồn khi đọc và ngắt dịch vụ gợi ý. Không có giao dịch bán thật.

[Trước](living-space/shots/initial.webp) · [Sau](living-space/shots/overview.webp) · [Khách](living-space/shots/living.webp) · [Bếp](living-space/shots/kitchen.webp) · [Ngủ](living-space/shots/bedroom.webp) · [Tắm](living-space/shots/bathroom.webp) · [Điện thoại](living-space/shots/mobile-panel.webp) · [Video thao tác trước khi đổi ánh sáng](living-space/tour.mp4)

|Ca|Kết quả|Bằng chứng và giới hạn|
|---|---|---|
|01–09|PASS|Tải, kéo, cuộn, thu nhỏ, reset, bốn góc, đổi đích khi đang chuyển. [Góc xoay](living-space/shots/rotate.webp)|
|10–11|PASS|Ẩn dấu rồi click trúng ấm 21527 bằng raycast, bật dấu và chọn bằng chuột hoặc chạm. [Log](living-space/evidence/interaction.json)|
|12–13|PASS mẫu|Kiểm tra ảnh nhiều góc, che dấu ngoài vùng, hộp bao 30 món không giao nhau. Sửa vách che phòng tắm và ngủ. Chưa quét mọi góc xoay.|
|14|PASS lỗi module, NOT TESTED thiếu từng texture|Chặn models.js, xuất hiện danh sách và thử lại. [Log](living-space/evidence/reentry.json)|
|15|PASS dữ liệu, BLOCKED ảnh riêng|Đối chiếu giá, tên, mã, ảnh nhóm. Chưa có ảnh riêng SKU.|
|16–20|PASS|Đổi quy cách, tăng lượng, thêm hai mã của bộ cốc thử, vô hiệu hóa mua khi hết tồn. [Dữ liệu thử](living-space/evidence/fixtures.json)|
|21–24|PASS|Đăng nhập từ panel quay về đúng SKU, gửi báo giá cũ trả 422, giỏ hiển thị đúng hai ấm và đến checkout. [Panel](living-space/shots/teapot.webp)|
|25–28|PASS|21527 gợi ý 21531, bật vị trí và chọn đúng mã. BC01 không có cặp, dịch vụ lỗi vẫn mua được. [Vị trí](living-space/evidence/highlight.json)|
|29–34|PASS|1440, 1280, 768, 390, 375, 360. Không tràn ngang. [Số đo](living-space/evidence/mobile.json)|
|35–38|PASS|Giảm chuyển động, fullscreen, offline rồi thử lại, mất context và trình duyệt tắt WebGL. [Fallback](living-space/evidence/edges.json)|
|39|PASS chức năng|Mỗi lượt một canvas và 30 dấu, Back khôi phục cảnh. [Heap sau 5 lượt](living-space/evidence/heap-cache.json)|
|40|PASS mẫu|Trang chủ không nạp JS 3D. Kiểm tra tìm, giỏ, checkout và admin trong [audit](UI_UX_AUDIT_PHASE_4_6.md).|

Một số kịch bản được thực hiện trước bước thay ánh sáng. Sau bước đó kiểm tra lại toàn cảnh, bốn phòng, chọn sản phẩm, gợi ý và các viewport. Console ghi lỗi mạng, WebGL và 422 ở các tình huống cố ý gây lỗi, cùng cảnh báo chuyển trang ở đăng nhập.

## Chi phí

[Phép đo sau tinh chỉnh](living-space/evidence/final-performance.json) đếm khung render khi chuyển bốn phòng khoảng 3 giây, DPR 1. Chrome cho phép SwiftShader. Tệp public/living khoảng 1,24 MB trên đĩa, tải 1.214.577 byte ở lượt đo. Tổng quan 123 draw calls, 151.516 tam giác ở lượt vẽ cảnh chính, chưa tính pass hậu kỳ và bóng. Không vẽ thêm trong 600 ms đứng yên. 1440×900 đạt 43,4 FPS, chế độ nhẹ 60,2. 390×844 trên máy tính đạt 60,1 và 60,3. Chưa đạt mục tiêu desktop ở chế độ đầy đủ. Chưa đo điện thoại thật.

Trước thay vật liệu, JS heap sau GC khi dùng Back/Forward cache tăng từ 7,8 lên 21,1 rồi 20,9 MB sau 5 lượt. Tắt cache còn khoảng 5,8 MB ở lượt ba. Chưa đủ để kết luận về bộ nhớ GPU dài hạn. Kiểm thử tự động đạt 113 PHP với 1.442 xác nhận, 2 Node và 2 Python.

Các file thay đổi được liệt kê trong [PR 63](https://github.com/nguyencuong23/PTPMMNM-KHMT-18-01-NHOM-5/pull/63/files).
