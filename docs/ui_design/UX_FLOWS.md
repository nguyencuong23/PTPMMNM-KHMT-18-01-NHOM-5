# Hành trình và kiểm thử UX

[Tra cứu UI/UX](UI_DESIGN_SYSTEM.md) · [Viết prompt](UI_PROMPTS.md) · [Route hiện hành](../app-php/routes/web.php)

## Người dùng và mục tiêu

Đây là giả thuyết thiết kế dựa trên tính năng. Cần quan sát người dùng để xác nhận nhu cầu và mức độ khó.

| Vai trò và bối cảnh | Hành trình | Điểm cần quan sát |
|---|---|---|
| Khách đang so sánh vài món trên điện thoại | Tìm theo tên → lọc giá → xem chi tiết → đăng nhập khi cần mua | Có phân biệt được hai món tên gần nhau và hiểu vì sao phải đăng nhập? |
| Người mua đã đăng nhập, cần sửa đơn | Kiểm tra giỏ → xác nhận → xem mã đơn → theo dõi yêu cầu hủy | Có nhận ra tổng mới và phân biệt gửi yêu cầu với hủy thành công? |
| Chủ shop xử lý nhiều bản ghi | Xem tổng quan → tra mã → kiểm tra dữ liệu → thực hiện → xác minh kết quả | Có chọn nhầm hàng, nhập trùng hoặc bỏ qua lỗi không? |

## Bản đồ màn hình

Hai cột đầu tóm tắt luồng từ mã. Cột cuối là tiêu chí cần thử trên trình duyệt. Đường dẫn view tính từ [resources/views](../app-php/resources/views). Các trang quản trị yêu cầu đăng nhập và quyền chủ shop.

| Điểm vào và view | Thao tác và kết quả | Ca biên và đường phục hồi |
|---|---|---|
| `/` · `welcome` | Chọn danh mục từ thanh carousel vòng tròn (lọc theo `category=<slug>` từ bảng `categories`, 2 nút tròn `<` `>` trôi tiếp vô hạn), gõ từ khóa, chọn gợi ý hoặc gửi tìm kiếm, bấm `Mọi mức giá` để kéo thanh khoảng giá (`0` đến giá cao nhất của SKU đang bán, hỗ trợ tương thích tham số `price` cũ), sắp xếp, xem khối `Sản phẩm đã xem gần đây` (tối đa 8 món gần nhất kèm nút `Xóa lịch sử xem`) và mở sản phẩm | Gợi ý và Enter cùng tìm theo tên gốc, tên tiếng Việt hoặc một phần mã SKU. Giữ `category` khi lọc giá, sắp xếp và phân trang; slug không hợp lệ được bỏ qua. Khi rỗng, thấy từ khóa hoặc danh mục và cách bỏ lọc. Thử gõ nhanh rồi xóa; thử xóa lịch sử đã xem |
| `/products/{id}` · `product` | Xem tên, mã, giá, số lượng và đánh giá người mua (lọc theo số sao). Khi đăng nhập: hàng đầu `Mua ngay` toàn chiều rộng (đi thẳng `/checkout?mode=buy_now` chỉ cho món đang chọn, không đụng giỏ hàng và có nút quay lại trang sản phẩm); hàng dưới `Thêm vào giỏ hàng` (2/3) và `Yêu thích` (1/3). Đánh giá yêu cầu đã đặt mua (đơn chưa bị hủy/giao thất bại) và cho phép sửa/xóa đánh giá của mình | Thử 0 và vượt giới hạn hiện trên ô. Kiểm tra `Mua ngay` chỉ hiện món vừa chọn, link `Quay lại sản phẩm`, không đổi `cart_items`; `Thêm vào giỏ hàng` hiện thông báo/huy hiệu giỏ, `Yêu thích` đổi `Đã thích`. Thử gửi đánh giá khi chưa mua, đơn đã hủy, thiếu sao, nhận xét dưới 10 ký tự hoặc chỉ có dấu cách, sửa và xóa đánh giá có xác nhận 2 bước |
| `/login`, `/register` · `auth/login`, `auth/register` | Khách nhập thông tin, gửi form và theo chuyển hướng | Sai thông tin, email đã dùng. Lỗi trong form, không toast lỗi trùng. Thử lại với tài khoản thử |
| `/forgot-password` → `/reset-password/{token}` · `auth/forgot-password`, `auth/reset-password` | Xin liên kết qua email, mở liên kết và đặt lại mật khẩu | Email sai định dạng, token hết hạn, xác nhận không khớp. Kiểm tra cách xin lại liên kết |
| `/cart` · `cart` | Đổi SKU, kiểm tra giá và tạm tính → “Tiếp tục đặt hàng” → `GET /checkout` | Đối chiếu tên tiếng Việt trong gợi ý, giỏ và đơn hàng. Thử giữ lại, bỏ món cuối, lỗi gợi ý. Mở hai tab, sửa giỏ ở tab B rồi xác nhận bản cũ ở A. Phải xem lại giỏ trước khi gửi lại |
| `/profile` · `profile` | Mở từ menu tài khoản (`Tài khoản của tôi`). Bố cục 2 cột gồm sidebar điều hướng và **1 bảng nội dung duy nhất** theo 3 tab (`overview`: thông tin tài khoản, `points`: điểm thưởng & hạng Thành viên/Bạc/Vàng + lịch sử biến động, `password`: đổi mật khẩu có nút hiện/ẩn và đo độ mạnh). Banner đầu trang hiện vai trò, điểm khả dụng và thanh tiến độ lên hạng | Khách chưa đăng nhập chuyển về đăng nhập. Chặn trùng username/email không phân biệt hoa thường, sai mật khẩu hiện tại, mật khẩu mới trùng mật khẩu cũ hoặc dưới 8 ký tự; lỗi mật khẩu luôn mở lại đúng tab `password`. Đơn hoàn tất & đã thanh toán tích `1 điểm / 10.000 VNĐ` (không cộng lặp); đơn hoàn tiền/hủy tự thu hồi điểm. Không đổi vai trò `is_owner`; kiểm tra `360px` không tràn ngang và chế độ giảm chuyển động |
| `/addresses` · `addresses` | Mở từ menu tài khoản (`Sổ địa chỉ`) hoặc link `Xem chi tiết` trong dropdown tại `/checkout`. Thêm (tối đa 3 địa chỉ), sửa, xóa hoặc đặt mặc định địa chỉ nhận hàng (họ tên, SĐT, tỉnh/thành, phường/xã, địa chỉ chi tiết) | Địa chỉ đầu tiên tự động mặc định; đủ 3/3 sẽ ẩn form thêm mới và yêu cầu sửa hoặc xóa bớt; xóa mặc định tự chọn địa chỉ khác làm mặc định; sửa địa chỉ mặc định giữ nguyên mặc định. Kiểm tra lỗi SĐT, phường không thuộc tỉnh và cô lập tài khoản |
| `/wishlist` · `wishlist` | Bấm tim lưu/bỏ lưu ở Trang chủ hoặc Chi tiết SP, mở `/wishlist`, thêm nhanh vào giỏ hoặc chọn quy cách | Khách chưa đăng nhập chuyển về đăng nhập. Món bị chủ shop ẩn hoặc hết tồn báo rõ bằng chữ và khóa nút mua nhưng vẫn cho bỏ lưu. Xóa món cuối ở trang 2 quay gọn về trang 1 |
| `/my-orders` → `/orders/{code}` · `order-history`, `order` | Lọc trạng thái, mở mã đơn, bấm `Mua lại` (`POST /orders/{code}/reorder` để thêm các món còn bán/còn tồn vào giỏ theo giá hiện tại), gửi lý do hủy nếu được phép | Đơn trống, lý do trống, 500 và 501 ký tự. Phân biệt chờ duyệt, được duyệt, bị từ chối sau khi tải lại. Khi mua lại: món đã ẩn/hết hàng bị bỏ qua và báo rõ, số lượng vượt tồn được giới hạn theo tồn hiện tại |
| `/notifications` · `notifications` | Mở từ chuông thông báo trên Header (popover xem nhanh 5 tin mới nhất), menu tài khoản hoặc sidebar `/profile`. Tự sinh khi đặt đơn, cập nhật trạng thái/mã vận đơn/thanh toán/hoàn tất cộng điểm hoặc duyệt/từ chối hủy đơn. Lọc `Tất cả` / `Chưa đọc`, mở đơn tự đánh dấu đã đọc hoặc bấm `Đánh dấu tất cả đã đọc` | Khách chưa đăng nhập chuyển về đăng nhập. Cô lập tài khoản (không đọc/đánh dấu thông báo người khác → `404`). Chặn chuyển hướng URL ngoài (`//...`). Ở `360px`, kiểm tra 5 nút Header `[Brand] [Avatar] [Bell] [Wishlist] [Cart]` đủ `44px`, không đè nhau và `0px` cuộn ngang |
| Trợ lý AI Chatbot · `components/chatbot-widget` (`/chatbot/history`, `/chatbot/messages`) | Nút nổi góc dưới bên phải trên các trang cửa hàng. Tải lịch sử hội thoại từ DB (`chat_conversations`, `chat_messages`), 4 chip hỏi nhanh, gọi Gemini API qua proxy backend (ẩn `GEMINI_API_KEY` trong `.env`) kèm ngữ cảnh sản phẩm thật, voucher đang hoạt động và chính sách; tự chuyển sang fallback cục bộ từ DB khi thiếu key hoặc lỗi API. Render thẻ sản phẩm còn bán mới nhất và cho phép làm mới hội thoại | Kiểm tra câu hỏi rỗng / `>500` ký tự (`422`), giới hạn tốc độ (`429`), cô lập lịch sử giữa các tài khoản và phiên khách, payload `<script>` hiển thị dạng văn bản thuần (`textContent`), đóng bằng phím `Escape` trả focus về nút nổi. Ở `360px` trên `/products/{id}`, nút nổi nằm cao hơn thanh mua cố định `.mp-pdp-mobile-bar` và không tràn ngang |
| `/admin` · `admin/index` → `/admin/orders` | Chủ shop tra mã để mở chi tiết đơn | Thử xem biểu đồ khi mất Internet. Mã sai quay về quản trị với lỗi. Mã đúng phải khớp đơn đang xem |
| `/admin/cancellations` · `admin/cancellations` | Đọc lý do, duyệt hủy hoặc từ chối | Dùng hai đơn thử riêng, đối chiếu trạng thái phía khách. Không áp quyết định sang dòng khác |
| `/admin/products` · `admin/products/index`, `admin/products/form` | Tìm, lọc trạng thái bằng tab trong trang, tạo, sửa (có tìm nhanh danh mục theo mã hoặc tên), ẩn hoặc hiện lại và xuất danh sách. Trong mục `Sản phẩm` ở sidebar gồm `Tất cả sản phẩm`, `Danh mục` (kèm số lượng) và `SKU và tồn kho` | Thử trường sai, tên dài. Xác minh đúng mã hàng, danh mục và kết quả phía cửa hàng |
| `/admin/categories` · `admin/categories/index`, `admin/categories/form` | Tìm theo mã hoặc tên, tạo, sửa (kèm mã danh mục), xóa danh mục và tải ảnh đại diện danh mục lên Cloudinary (hoặc nhập URL ảnh) | Thử trùng mã hoặc trùng tên không phân biệt hoa thường, tệp sai định dạng. Xóa danh mục thì sản phẩm chuyển về chưa phân loại và vẫn hiển thị ảnh fallback |
| `/admin/shipping` · `admin/shipping` | Chọn tỉnh/thành phố theo danh mục đặt hàng. Chọn phường/xã hoặc để trống để giao toàn tỉnh | Thử Đà Nẵng với Phường Hải Châu. Đổi tỉnh và kiểm tra hệ thống báo lỗi nếu phường cũ không thuộc tỉnh mới. Phương thức cũ ghi “Thành phố Đà Nẵng” vẫn áp dụng tại Đà Nẵng |
| `/admin/vouchers` · `admin/vouchers/index`, `admin/vouchers/form` | Quản lý mã giảm giá (giảm %, giảm tiền cố định, miễn/giảm phí vận chuyển): lọc trạng thái, tìm kiếm, tạo, sửa, bật/tắt và xóa mã chưa có lượt dùng | Thử trùng mã không phân biệt hoa thường, phần trăm > 100, ngày kết thúc trước ngày bắt đầu, giảm tổng lượt thấp hơn số lượt đã dùng, và chặn xóa mã đã phát sinh đơn |
| `/admin/invoices` · `admin/invoices/index`, `admin/invoices/show`, `admin/invoices/import` | Mở chi tiết hoặc vào `/admin/invoices/import` → xem trước → xác nhận hoặc đặt lại | Tệp lỗi phải có cách sửa. Xem trước và đặt lại không được ghi hóa đơn. Kiểm tra số bản ghi sau xác nhận. File Excel phải đủ mọi hóa đơn khớp bộ lọc, kể cả khi vượt 2.000 dòng |
| `/admin/recommendations`, `/admin/recommendations/embeddings` · `admin/recommendations`, `admin/pair`, `admin/recommendations-embeddings` | Trong mục `Gợi ý mua cùng` ở sidebar, chuyển giữa `Trong hóa đơn` (xem gợi ý, mở cặp, chạy huấn luyện, theo dõi tiến độ hoặc đánh giá) và `Ngoài hóa đơn` (xem thống kê và lọc sản phẩm chưa có trong hóa đơn để chuẩn bị Embedding) | Phân biệt chưa có dữ liệu, đang chạy, thất bại và hoàn tất. Kiểm tra phục hồi khi tải lại và trạng thái mục đang mở giữa hai trang |

## Phác thảo để thử trước khi sửa

Các sơ đồ thể hiện thứ tự đọc đề xuất. Dùng trang đang chạy với dữ liệu thử làm nguyên mẫu tương tác. Không coi sơ đồ là ảnh chụp hiện trạng.

```text
Trang chủ 360px         Giỏ hàng 360px          Nhập hóa đơn trên desktop
Logo     Giỏ            Giỏ hàng                Tên trang       Tải mẫu
[Tìm sản phẩm]          Ảnh  Tên món  Giá        Chọn tệp        Xem trước
[Lọc giá] [Sắp xếp]          −  2  +   Bỏ        Tóm tắt kết quả
Ảnh       Ảnh           Tổng tiền               Dòng | Dữ liệu | Lỗi cần sửa
Tên       Tên           [Tiếp tục đặt hàng]          [Đặt lại]   [Xác nhận nhập]
Giá       Giá           Thường mua cùng
```

Trên desktop, thử đặt tổng giỏ cạnh danh sách. Trên mobile, đọc theo thứ tự món → tổng → xác nhận. Khi chưa có món, thay vùng xác nhận bằng lối quay về mua hàng. Với bảng nhập trên mobile, ưu tiên số dòng và nguyên nhân lỗi trước chi tiết dài.

## Đánh giá khả năng sử dụng

1. Chọn một nhiệm vụ và dữ liệu thử có kết quả biết trước. Ví dụ “Bạn muốn bỏ một trong hai món, kiểm tra số tiền còn lại rồi đặt đơn. Hãy cho biết mã đơn vừa tạo.” Không chỉ sẵn nút cần bấm.
2. Ghi mốc trước khi sửa. Đo từ lúc giao nhiệm vụ đến khi người thử đọc đúng mã. Ghi hoàn thành độc lập, cần trợ giúp hoặc thất bại, thời gian, số lần thao tác nhầm và bước bị kẹt. Hỏi “Bạn nghĩ điều gì vừa xảy ra?” sau bước dễ hiểu nhầm.
3. Chạy lại cùng nhiệm vụ ở cùng kích thước và dữ liệu tương đương. Tách kiểm thử chức năng của agent khỏi quan sát người dùng. Không suy ra tỷ lệ chuyển đổi từ một lượt thử.
4. Với thay đổi UI, chạy ứng dụng thật. Thử đường thành công, lỗi, biên, thao tác bàn phím và các kích thước trong [MASTER](../app-php/design-system/tiem-thiet-yeu/MASTER.md). Kiểm tra focus, tương phản, cuộn ngang, giảm chuyển động và phản hồi sau gửi. Chỉ tạo đơn, nhập dữ liệu hoặc chạy huấn luyện trong môi trường thử an toàn.

| Phiên bản, vai trò, trình duyệt, kích thước | Nhiệm vụ và dữ liệu | Kỳ vọng | Quan sát trước → sau | Kết luận và bằng chứng |
|---|---|---|---|---|
| … | … | … | … | Đạt / chưa đạt / chưa thử kèm lý do |

Ưu tiên lỗi chặn hoàn thành hoặc gây sai dữ liệu, rồi đến lỗi làm người dùng chọn nhầm hoặc phải thử lại, cuối cùng là vấn đề trình bày. Nếu nguyên nhân nằm ở nghiệp vụ, ghi riêng để xử lý đúng phạm vi.

## Giai đoạn 4

- Khách chọn quy cách, kiểm tra giá, tồn và đơn vị. Khi giá đổi, xác nhận giá mới tại giỏ. Nếu đổi trùng SKU đã có, kiểm tra tổng số lượng trước khi gộp.
- Tại `/checkout`, hệ thống tự điền địa chỉ mặc định (nếu có). Nút `Sổ địa chỉ` mở dropdown chọn nhanh địa chỉ đã lưu (1 chạm tự điền và tính lại phí giao hàng), cuối danh sách là `Xem chi tiết` để sang `/addresses` thêm/sửa/xóa. Có tùy chọn `Lưu địa chỉ này làm mặc định` (tự bật khi chưa có địa chỉ lưu). Khối `Mã giảm giá` cho phép nhập mã hoặc mở danh sách mã khả dụng (`POST /checkout/voucher`), hiển thị điều kiện đơn tối thiểu, tính lại mức giảm (gồm cả freeship khi đổi phương thức giao) và tổng thanh toán trực tiếp. Chọn phương thức giao, xem phí, giảm giá và tổng COD rồi xác nhận. Lỗi giữ dữ liệu hợp lệ và đưa focus về trường sai. Sau chuyển hướng, xem mã đơn, dòng giảm giá (nếu có), ba trạng thái và yêu cầu hủy nếu đủ điều kiện (hủy đơn tự động hoàn lại lượt dùng mã).
- Chủ shop kiểm kê tại `/admin/skus`, cấu hình vùng giao tại `/admin/shipping`, cập nhật đơn tại `/admin/sales`. Đối chiếu kho sau hủy theo [hướng dẫn](GIAI_DOAN_4.md).

## Chuyển động và phản hồi

Thử tìm tỉnh không dấu, chọn phường bằng mũi tên và Enter, rồi đổi tỉnh để kiểm tra việc xóa phường và phí cũ. Đối chiếu tổng COD. Thử Back từ trang sản phẩm, thêm hàng lỗi, hủy xóa, đổi SKU nhanh và tải lại biên nhận. Xem [quy chuẩn chuyển động](MOTION_DESIGN_SYSTEM.md).

## Khi sửa đơn và chọn địa chỉ

- Khi xóa, kiểm tra tên, quy cách và số lượng. Escape đóng hộp thoại. Sau lỗi cập nhật giỏ, chỉ bỏ cảnh báo khi máy chủ xác nhận thành công. Giữ focus nếu khách chưa chuyển sang nơi khác.
- Chọn tỉnh rồi lọc phường, xã. Enter xác nhận mục đang chọn hoặc kết quả duy nhất. Khi có nhiều lựa chọn, dùng phím mũi tên. Mở lại cùng tỉnh phải giữ phường và phí. Đổi tỉnh phải chọn lại phường. Máy chủ quyết định phí cuối cùng.
- Từ tổng quan quản trị, mở danh sách đơn chờ xác nhận hoặc SKU sắp hết và đã hết. Kiểm tra trạng thái giao và thanh toán riêng khi xem đơn.

## Thường mua cùng trên trang HTML riêng

Khách mở `/demo`, chọn một sản phẩm đang bán và bấm **Xem gợi ý**. Khi đổi lựa chọn, kết quả cũ biến mất. Kiểm tra bằng bàn phím và ở 360px. Với bộ demo, chọn bàn chải phải thấy kem đánh răng, giá và 6/8 hóa đơn (75%). Không thay đổi giỏ hàng.

Trong khi tải, trang thông báo bằng chữ. Khi không có gợi ý, chọn món khác. Nếu dịch vụ lỗi, bấm **Thử lại** với lựa chọn cũ. Nếu món vừa ngừng bán hoặc danh sách trống, bấm **Tải lại** để lấy danh sách mới.

## Khám phá căn hộ

Từ khu vực sau danh sách sản phẩm trang đầu, mở căn hộ, chọn phòng rồi chọn dấu cộng hoặc danh sách HTML. Khi đăng nhập từ bảng mua, khách quay lại SKU của vật thể. Chọn quy cách, số lượng và thêm. Kiểm tra phản hồi trước khi cập nhật huy hiệu. Gợi ý trong căn hộ có nút tìm vị trí, gợi ý ngoài căn hộ mở trang chi tiết. Tiếp tục qua giỏ và checkout hiện có.
