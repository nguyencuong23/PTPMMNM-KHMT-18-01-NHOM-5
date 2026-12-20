# Tài sản căn hộ

Vị trí dưới app-php/public/living. Không gửi dữ liệu shop cho dịch vụ tạo hình.

|Tài sản|Nguồn và quyền|Sử dụng|
|---|---|---|
|apartment.js, models.js|Tự dựng cho dự án|Kiến trúc và nội thất gộp theo vật liệu, 30 vật thể mua được, hình học tái tạo từ mã|
|lib/|Three.js 0.180.0, Three.js authors, [MIT](../app-php/public/living/lib/LICENSE)|Hai bản phân phối module và core minified, OrbitControls, RoomEnvironment, RoundedBoxGeometry và BufferGeometryUtils từ examples/jsm, thu gọn bằng esbuild 0.25.12|
|textures/oak.webp, grain.webp|[Oak Veneer 01](https://polyhaven.com/a/oak_veneer_01), Jenelle van Heerden|Vân sồi 1024 và normal 512, sàn và tủ|
|textures/stone.webp|[Marble 01](https://polyhaven.com/a/marble_01), Rob Tuytel|Sàn đá 768, giảm bão hòa|
|textures/linen.webp|[Fabric Pattern 07](https://polyhaven.com/a/fabric_pattern_07), Rob Tuytel|Normal vải 512|
|preview.webp và bằng chứng|Render trực tiếp bằng Chrome từ ứng dụng|Ảnh WebP, video H.264|
|Ảnh hàng hóa|Kho ảnh sẵn có trong cửa hàng|Dùng đường dẫn SKU hoặc ảnh nhóm, không sao chép vào thư mục 3D|

Các texture của Poly Haven dùng theo [CC0](https://polyhaven.com/license). Lưu bản WebP cục bộ. Khi thay đổi vật liệu, kiểm tra tải thiếu ảnh, độ nhám và độ sắc nét ở góc nghiêng.
