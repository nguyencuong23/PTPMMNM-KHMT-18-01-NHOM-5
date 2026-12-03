# Yêu cầu hệ thống – Đề 01: Web bán hàng gợi ý sản phẩm mua kèm

> Nội dung bám theo mục 4 (Các yêu cầu bắt buộc) của đề 01, học phần FIT4111. Mục ghi **[Đề xuất]** là phần nhóm bổ sung hoặc cụ thể hóa thêm, không phải đề quy định.

---

## 1. Vai trò và thành phần

| Vai trò / thành phần | Mô tả |
|---|---|
| **Khách** | Duyệt sản phẩm, quản lý giỏ, xem gợi ý "Thường mua cùng", xác nhận đơn mô phỏng |
| **Chủ cửa hàng** | Quản lý sản phẩm, nhập lịch sử bán, xem căn cứ của gợi ý, tính lại gợi ý |
| **Laravel (PHP)** | Giao diện, kiểm tra dữ liệu, nghiệp vụ, ghi CSDL, gọi Python |
| **Dịch vụ Python** | Khai phá luật mua cùng từ hóa đơn cũ, trả danh sách mã gợi ý |
| **Trang HTML riêng** | Ví dụ dùng lại khối "Thường mua cùng" qua API của PHP |

---

## 2. Yêu cầu chức năng

### 2.1 Quản lý gian hàng *(Chủ cửa hàng)*

- Thêm, sửa, ẩn sản phẩm.
- Xem danh sách gồm: mã hàng, tên, đơn giá, trạng thái bán.
- Sản phẩm đã ẩn biến khỏi trang mua và khỏi gợi ý, nhưng các hóa đơn cũ vẫn xem được.

### 2.2 Nhập và xem lịch sử bán *(Chủ cửa hàng)*

- Tải tệp CSV lên.
- Xem trước: số hóa đơn, số dòng hợp lệ, lỗi theo từng dòng; chỉ nhập sau khi xác nhận.
- Gom các dòng theo hóa đơn (`InvoiceNo`), bỏ hóa đơn hủy và dòng trả hàng theo quy tắc xử lý dữ liệu.
- Mở chi tiết hóa đơn theo mã hóa đơn.

### 2.3 Mua hàng và lập đơn thử *(Khách)*

- Duyệt danh mục và mở trang sản phẩm.
- Thêm, bớt hoặc đổi số lượng sản phẩm trong giỏ.
- Web tính lại tổng tiền theo giá hiện hành.
- Xác nhận đơn mô phỏng, nhận mã đơn.
- Mở lại được chi tiết đơn đã lưu.

### 2.4 Gợi ý ngay trong giỏ *(Khách + hệ thống)*

- Khi giỏ thay đổi, PHP gửi mã hàng trong giỏ cho Python.
- Hiển thị tối đa **3 món** đang bán và chưa có trong giỏ, trong khối "Thường mua cùng".
- Khách có thể thêm món từ khối gợi ý vào giỏ.
- Giỏ rỗng hoặc mã mới chưa có lịch sử: hiện trạng thái rõ ràng ("chưa có gợi ý") hoặc dùng phương án dự phòng đã công bố (ví dụ 3 món bán chạy nhất).

### 2.5 Kiểm tra và cập nhật gợi ý *(Chủ cửa hàng)*

- Mở một cặp món để xem số hóa đơn mua cùng và danh sách hóa đơn làm căn cứ.
- Sau khi nhập thêm giao dịch, tính lại gợi ý và kiểm tra kết quả trên trang giỏ hàng.

### 2.6 Chức năng hệ thống

- Python khai phá luật mua cùng từ hóa đơn cũ; PHP lưu và dùng kết quả.
- Đánh giá trên tập thử: che một món mỗi giỏ, so khả năng tìm lại với cách gợi ý 3 món bán chạy nhất.
- API do PHP cung cấp để một trang HTML riêng dùng lại khối "Thường mua cùng".
- **[Đề xuất]** Chủ cửa hàng đăng nhập để vào các trang quản trị (2.1, 2.2, 2.5).

### 2.7 Ca demo khi bảo vệ

Giỏ mẫu có **10 hóa đơn**: 6 hóa đơn có cả bàn chải và kem đánh răng, 2 hóa đơn chỉ có bàn chải, 2 hóa đơn chỉ có kem đánh răng.

| Tình huống | Kết quả mong đợi |
|---|---|
| Giỏ chỉ có bàn chải | Hiện kem đánh răng; chủ cửa hàng thấy **6** hóa đơn mua cùng (trên **8** hóa đơn có bàn chải) |
| Thêm kem đánh răng vào giỏ | Món này biến khỏi gợi ý |
| Mã hàng chưa có lịch sử | Hiện trạng thái chưa có gợi ý hoặc dùng phương án dự phòng đã công bố |
| Tập thử | Che một món mỗi giỏ, so khả năng tìm lại với 3 món bán chạy nhất |

---

## 3. Yêu cầu phi chức năng

### 3.1 Dữ liệu và an toàn

- Ghi rõ cách lọc đơn hủy và cách tách giai đoạn thử (hóa đơn cũ để tính gợi ý, hóa đơn mới hơn để thử).
- Dùng mã hóa đơn và mặt hàng mẫu; loại trường khách hàng khỏi bản phát hành.
- **[Đề xuất]** Ghi CSDL bằng truy vấn có tham số (Eloquent/Query Builder); kiểm tra quyền ở các trang quản trị; không commit `.env`, chỉ để `.env.example`.

### 3.2 Xử lý lỗi và tích hợp

- PHP và Python giao tiếp qua HTTP/JSON; công bố cấu trúc yêu cầu và phản hồi kèm ví dụ.
- Khi Python lỗi hoặc quá thời gian chờ, PHP báo trạng thái và cho thử lại hoặc thực hiện bước thủ công phù hợp.
- Thao tác thử lại phải giữ dữ liệu đã lưu và tránh tạo bản ghi trùng với yêu cầu cũ.
- Đơn mô phỏng vẫn lưu và tra cứu được khi Python lỗi.

### 3.3 Giao diện và trải nghiệm người dùng (UI/UX)

- Giao diện hiển thị linh hoạt trên máy tính và điện thoại.
- Nút và trường nhập có nhãn rõ, thao tác được bằng bàn phím.
- Thông báo bằng chữ khi đang xử lý, có lỗi hoặc chưa có kết quả.
- **Ca kiểm tra:** trên điện thoại, khách thấy giá, số lượng, tổng tiền và nút xác nhận đơn. Khi thêm sản phẩm mua kèm, giỏ báo đã thêm và cập nhật ngay tổng tiền.

### 3.4 Triển khai và bàn giao

- Nhóm khác dựng lại được trên Linux từ CSDL rỗng, làm theo README từ release tag.
- Có script Shell, cấu hình mẫu, `LICENSE`, hướng dẫn đóng góp (`CONTRIBUTING.md`).
- Có danh mục giấy phép riêng cho thư viện, dữ liệu và mô hình dùng lại.
- README ghi phiên bản PHP, Python, cơ sở dữ liệu, cấu hình máy đã thử, lệnh cài, tạo cấu hình mẫu, nhập dữ liệu, chạy ứng dụng và chạy kiểm thử.
- Có bản phát hành (release) cài chạy được; có minh chứng issue và pull request đã được xem xét.

### 3.5 Kiểm thử và chất lượng

- Tự động hóa ca 10 hóa đơn (mục 2.7) và chạy qua PHP–Python: kem đánh răng xuất hiện khi giỏ có bàn chải và biến khỏi gợi ý sau khi được thêm.
- Có minh chứng sửa lỗi và chạy lại ca liên quan.
- README nêu kết quả trên tập thử và một trường hợp hệ thống còn xử lý sai.

### 3.6 Hiệu năng **[Đề xuất]**

- Gợi ý trong giỏ phản hồi trong vài giây; đặt timeout gọi Python cụ thể (ví dụ 3 giây).
- Nhập CSV lớn thực hiện bằng lệnh `artisan` hoặc xử lý theo lô, không nhập toàn bộ dữ liệu UCI qua trình duyệt; web chỉ nhập tệp mẫu nhỏ.
- Số liệu cụ thể do nhóm tự quyết và ghi vào README.

---

## 4. Bảng đối chiếu với rubric

| Hạng mục rubric | Điểm | Yêu cầu liên quan |
|---|---|---|
| Năm nhóm chức năng (mỗi nhóm tối đa 0,6) | 3,0 | 2.1 – 2.5, kèm UI/UX 3.3 |
| Cách xử lý dữ liệu | 1,0 | 2.2, 3.1, ca demo 2.7 (6/8 hóa đơn) |
| Cách xử lý trong ứng dụng | 1,0 | 2.4, 2.7 |
| Dữ liệu và an toàn | 1,0 | 3.1 |
| Kiểm thử và sửa lỗi | 1,0 | 3.5 |
| Mã nguồn mở và bàn giao | 1,0 | 3.4 |
| Đóng góp cá nhân | 2,0 | Minh chứng phần mã phụ trách; giải thích và sửa một yêu cầu nhỏ (ví dụ đổi số lượng gợi ý) |
