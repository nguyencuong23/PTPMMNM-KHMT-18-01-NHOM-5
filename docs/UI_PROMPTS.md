# Viết prompt tối ưu UI/UX cho Tiệm Thiết Yếu

## Nhắn nhanh trong chat

- “Chỉ viết prompt tối ưu trang chủ 360px cho khách tìm món theo tên.”
- “Từ ảnh này, viết prompt sửa vấn đề quan trọng nhất. Giữ bố cục desktop.”
- “Chia luồng quản trị hóa đơn thành ba prompt độc lập theo mức ảnh hưởng.”
- “Đánh giá kết quả sau khi sửa theo prompt trước, chỉ ra tiêu chí chưa đạt.”

Nếu chỉ cần prompt, agent trả một khối văn bản tiếng Việt có thể sao chép cho mỗi phạm vi được yêu cầu. Khi chưa chỉ định trang, ưu tiên một nhiệm vụ xuyên suốt như tìm món → xem chi tiết → thêm giỏ và ghi rõ giả định. Nếu có ảnh, nêu đúng phần nhìn thấy. Không tự suy ra hành vi khi bấm, kích thước màn hình hoặc số liệu từ ảnh.

## Cách tạo prompt

1. Xác định vai trò, màn hình, thiết bị, việc cần hoàn thành và trở ngại. Dẫn chứng bằng ảnh, bước tái hiện hoặc đường dẫn mã. Nếu chưa quan sát trực tiếp, yêu cầu xác minh trước khi sửa.
2. Chọn trở ngại có ảnh hưởng lớn nhất theo [luồng UX](UX_FLOWS.md). Nêu thứ tự đọc, hành động chính, trạng thái liên quan, cách phục hồi và điều cần giữ nguyên. Tránh yêu cầu chung như “làm đẹp hơn”.
3. Đối chiếu tên file, component và hook với workspace. Khi xuất prompt, ghép đầy đủ yêu cầu chung vào từng ví dụ, thay các ô trống bằng ngữ cảnh thật. Nếu người dùng chỉ muốn đánh giá, thay bước sửa bằng báo cáo phát hiện, bằng chứng và đề xuất.
4. Yêu cầu kết quả kiểm chứng được. Phân biệt mục tiêu đề xuất với kết quả đã đo. Sau khi có ảnh hoặc phản hồi mới, giữ các ràng buộc còn hiệu lực và tập trung lượt tiếp theo vào tiêu chí chưa đạt.

## Khung dùng lại

```text
Tối ưu [màn hình] cho [vai trò] trên [thiết bị] để [kết quả quan sát được].
Bằng chứng hoặc giả thuyết cần kiểm tra là [vấn đề, vị trí, cách tái hiện].
Đọc AGENTS.md, docs/UI_DESIGN_SYSTEM.md, docs/UX_FLOWS.md,
app-php/design-system/tiem-thiet-yeu/MASTER.md và app-php/public/tokens.css.
Đối chiếu [view, CSS, JS và component dùng chung]. Ghi nhận hiện trạng trước khi sửa.
Ưu tiên [thứ tự nội dung và thao tác]. Khi [trạng thái], cho phép [cách phục hồi].
Chỉ sửa UI. Giữ route, quyền, field, CSRF, data-*, ID, hành vi JS và backend.
Dùng token, Be Vietnam Pro và tabular-nums. Giữ quy tắc toast và lỗi tại ô.
Chạy ứng dụng, thử [ca đúng, sai, biên] trên trình duyệt thật ở các mốc trong MASTER.
Kiểm tra 360px không tràn, vùng chạm 44px, bàn phím, focus, tương phản và giảm chuyển động.
Đạt khi [kết quả cụ thể]. Cập nhật tài liệu liên quan theo AGENTS.md.
Báo file đã sửa, bằng chứng trước và sau, kết quả từng ca, rủi ro và phần chưa thử.
```

## Ví dụ hoàn chỉnh cho giỏ hàng

```text
Tối ưu /cart để người mua dùng điện thoại kiểm tra đúng số tiền trước khi xác nhận.
Đọc AGENTS.md, docs/UI_DESIGN_SYSTEM.md, docs/UX_FLOWS.md,
app-php/design-system/tiem-thiet-yeu/MASTER.md và app-php/public/tokens.css.
Kiểm tra app-php/resources/views/cart.blade.php, app-php/public/cart.css và cart-ajax.js.
Dùng hai món tên dài ở 360px. Xác minh trước khi sửa xem giá, nút tăng giảm hoặc
tổng tiền có bị che hay khiến người mua nhầm món. Chỉ sửa vấn đề quan sát được.
Đặt tổng sát “Xác nhận đơn”, giữ gợi ý phía sau. Hộp thoại nêu đúng tên món,
focus ở “Giữ lại”. Sau khi bỏ món cuối phải có cách quay về mua hàng.
Giữ route, quyền, CSRF, version, action, ID, data-*, JS và nghiệp vụ tính tiền.
Dùng token, Be Vietnam Pro, tabular-nums và quy tắc toast hiện hành.
Chạy ứng dụng với tài khoản thử trên trình duyệt thật ở các mốc trong MASTER.
Thử tăng giảm, giữ lại, bỏ món cuối, xác nhận hợp lệ và giỏ cũ từ hai tab.
Đạt khi số lượng và tổng khớp sau mỗi lần cập nhật, giỏ cũ không tạo đơn,
giỏ hợp lệ mở đúng mã đơn. Kiểm tra bàn phím, focus, giảm chuyển động,
tương phản, vùng chạm 44px và không tràn ở 360px.
Cập nhật tài liệu theo AGENTS.md. Báo file sửa, kết quả trước và sau, phần chưa thử.
```

## Nội dung thay vào khung theo màn hình

| Phạm vi | Trọng tâm cần xác minh | Tiêu chí riêng |
|---|---|---|
| Trang chủ · `welcome`, `search-suggest.js` | Khách gõ từ khóa, chọn gợi ý hoặc nhấn Enter, đổi giá và thứ tự | Từ khóa còn đúng sau khi lọc, kết quả rỗng có cách thoát, dùng được bàn phím. Ghi riêng khác biệt truy vấn backend |
| Chi tiết · `product`, `product-detail.js` | Người mua đối chiếu mã, giá, số lượng trước khi thêm | Thử tên dài, thiếu ảnh, lượng bằng 0 và lượng hợp lệ. Không báo thêm thành công khi bị từ chối |
| Tài khoản · `layouts.auth`, `x-auth-field` | Đăng nhập sai rồi sửa, chuyển sang quên mật khẩu | Thấy lỗi ngay trong form, không toast lỗi trùng, không lộ mật khẩu, có lối về trang chủ |
| Đơn mua · `order-history`, `order` | Gửi lý do hủy rồi xem lại đơn theo trạng thái | Không nhầm gửi yêu cầu với duyệt hủy. Thử lý do trống và giới hạn 500 ký tự |
| Quản trị · `admin/products/index`, `admin/products/form` | Tìm mã, sửa đúng dòng, quay lại danh sách | Mã và hành động còn nhận biết ở 360px. Lỗi lưu chỉ đúng trường, sửa hợp lệ hiển thị đúng sản phẩm |
| Hóa đơn · `admin/invoices/import` | Phân biệt xem trước, đặt lại và xác nhận nhập | Tệp sai có hướng xử lý. Tệp hợp lệ hiển thị kết quả xem trước, chỉ xác nhận mới ghi dữ liệu |
| Gợi ý · `admin/recommendations`, `admin/pair` | Chủ shop phân biệt tiến độ và kết quả đánh giá | Không hiển thị thành công trước khi hoàn tất. Thử dữ liệu rỗng, đang chạy và lỗi trên môi trường thử |

## Kiểm tra giao diện đơn trực tuyến

Thử sản phẩm có hai quy cách ở 360px và 1440px. Đổi SKU trong giỏ, kiểm tra trường hợp hết hàng, đổi giá, lỗi mạng và tab cũ. Nhập sai điện thoại, đổi vùng giao và kiểm tra phí, tổng COD, trạng thái chờ xác nhận. Xem lại đơn sau khi chủ shop đổi giá và duyệt hủy. Đối chiếu ảnh, nhãn trạng thái và số tồn với dữ liệu trên bản sao. Không gửi đơn thật.

## Chuyển động và phản hồi

Đo tải trước và sau cùng điều kiện. Kiểm tra chuyển ảnh danh sách sang chi tiết, giỏ hàng khi mạng lỗi, phím Escape, giảm chuyển động và điều hướng không hỗ trợ View Transitions. Chỉ hiển thị thành công sau xác nhận của máy chủ. Xem [quy chuẩn chuyển động](MOTION_DESIGN_SYSTEM.md).

## Mẫu kiểm tra thay đổi

Ghi màn hình, thao tác, lỗi quan sát và điều kiện đạt. Tìm các nơi dùng chung. So sánh ảnh trước và sau ở 390 và 1440 px, thử 360 px, bàn phím, giảm chuyển động, lỗi mạng và thử lại. Nêu rõ phần đã đo và giả thuyết. Tham khảo [audit 4.6](UI_UX_AUDIT_PHASE_4_6.md).

## Kiểm tra cảnh căn hộ

Đối chiếu mã SKU với vị trí, kiểm tra che khuất từ nhiều hướng, đơn vị mét, mức phóng và khung hình trên mobile. Kiểm tra chọn bằng danh sách khi WebGL tắt, lỗi mạng và giỏ sau khi chuyển trang. Đo cả khi đứng yên và chuyển phòng.
