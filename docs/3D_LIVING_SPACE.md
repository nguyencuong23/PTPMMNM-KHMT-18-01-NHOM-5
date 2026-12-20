# Khám phá không gian sống 3D

[Toàn cảnh](living-space/shots/overview.webp) · [Hướng dẫn SKU](3D_PRODUCT_MAPPING.md) · [Tài sản](3D_ASSET_MANIFEST.md) · [Kiểm thử](3D_TEST_REPORT.md)

Từ app-php chạy php artisan serve với cấu hình cửa hàng theo README rồi mở /explore-3d. Dùng dịch vụ Python và kho mô hình hiện có để xem gợi ý. Khi không có dịch vụ, panel vẫn mở và cho phép mua. Không cần Vite hoặc CDN. Đăng nhập từ panel để quay về món đã chọn.

## Cấu trúc

ExploreController nạp các SKU đã ánh xạ, Blade in danh sách và dữ liệu công khai. Các module dưới public/living chỉ tải tại đây. main.js điều phối phòng, fullscreen và danh sách. panel.js gọi giỏ thật và endpoint đọc gợi ý khi chọn, lưu kết quả tối đa một phút. scene.js quản lý OrbitControls, raycast, kiểm tra che khuất và gom dấu theo khoảng cách. Camera trực giao có bán kính 18 m và giới hạn góc cực. Chạm hoặc kéo ngắt chuyển động. Escape đóng panel, trả góc trước.

|Vị trí|Trái x âm|Phải x dương|
|---|---|---|
|Sau z âm|Phòng ngủ|Phòng tắm|
|Trước z dương|Phòng khách|Bếp và bàn ăn|

Căn hộ 9 × 7,6 m, sàn y=0. Presets trong scene.js ghi tâm x,y,z, góc phương vị, góc nâng theo radian và khung rộng, cao theo mét. Tổng quan dùng vách thấp. Tường gần được ẩn theo góc nhìn. Khi chọn sản phẩm, tâm chuyển tới hộp bao của mesh.

## Mở rộng và tối ưu

Thêm mã đã kiểm chứng vào config/living.php và tọa độ cùng chỉ số trong anchors của apartment.js. Dựng hình trong models.js, tái sử dụng vật liệu và gộp chi tiết cùng loại. Đáy nằm trên mặt đặt. Cập nhật bảng mapping, kiểm tra khoảng cách, góc khuất, tên và tồn, thử giỏ trên bản sao. Giữ model minh họa khi thiếu thông số. Hình học dựng bằng mã, không có GLB để nén.

Màu vật liệu ở đầu các module dựng hình. Map màu sRGB, normal tuyến tính. daylight.js dùng môi trường phản chiếu, bóng tiếp xúc theo độ sâu và vùng sáng ước lượng từ mặt cửa sổ. Đây là mô phỏng, không phải đo ánh sáng căn hộ thực. Chế độ nhẹ hạ DPR và bỏ shadow map, hậu kỳ. Trang đứng yên không lặp render. Rời trang giải phóng tài nguyên và khởi tạo lại khi được phục hồi từ cache.

Nếu không tải được module, WebGL mất context hoặc trình duyệt thiếu hỗ trợ, dùng danh sách HTML và nút thử lại. Trang chi tiết vẫn mở trực tiếp khi JavaScript tắt. Xem [API](API.md) và phạm vi đo trong báo cáo.
