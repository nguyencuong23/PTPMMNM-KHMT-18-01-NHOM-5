---
name: git
description: Hỗ trợ Git và GitHub cho mọi thành phần hiện tại và tương lai của dự án FIT4111 nhóm 5. Dùng để quản lý nhánh, viết commit, issue, pull request, chuẩn bị minh chứng cá nhân hoặc kiểm tra GitHub Release để nộp bài.
---

# Git và bàn giao bài tập lớn FIT4111

Trả lời bằng tiếng Việt. Chọn mục phù hợp với yêu cầu. Khi người dùng chỉ hỏi hoặc nhờ soạn nội dung, trả bản nháp trong hội thoại. Chỉ thực hiện thao tác thay đổi Git hoặc đăng lên GitHub trong phạm vi được yêu cầu.

## Căn cứ và phạm vi

Tính đường dẫn từ gốc kho. Đọc các tài liệu liên quan khi cần đối chiếu.

Áp dụng từ lúc lập kế hoạch đến lúc bàn giao. Xác định phạm vi từ yêu cầu, cây tệp, diff và các thành phần liên quan. Đọc `docs/PHAN_*.txt` cho phần tương ứng nếu có. Năm phần ban đầu gồm gian hàng, lịch sử bán, giỏ và đơn thử, gợi ý trong giỏ, kiểm tra và tính lại gợi ý. Mở rộng cùng quy trình cho dịch vụ mới, CSDL, dữ liệu, mô hình, HTML độc lập, kiểm thử, script, hạ tầng, tài liệu và skill.

Với chức năng chưa làm, có thể soạn issue gồm mục tiêu, phụ thuộc, tiêu chí nghiệm thu và ca thử dự kiến. Với PR làm một phần, ghi rõ phần đã xong và việc còn lại. Chỉ áp dụng danh sách bàn giao toàn dự án khi đánh giá tiến độ hoặc chuẩn bị release.

- [Đề bài](../../docs/DE_TAI_BTL_KHMT.pdf), trang 2 và 3–5, quy định bàn giao và thang điểm đề 1.
- [Hướng dẫn FIT4111](../../docs/HUONG_DAN_KIEN_TRUC_MA_NGUON_GITHUB_FIT4111.pdf), trang 4–6, hướng dẫn thử cài, review và nộp link release. Số issue, tên tag và tình huống giao hàng trong ví dụ chỉ để minh họa.
- [CONTRIBUTING.md](../../CONTRIBUTING.md) quy định luồng nhánh của nhóm. Dùng `dev` để tích hợp, `main` để phát hành.

## Nhánh và commit

1. Xem `git status --short --branch`, `git diff --stat`, `git diff --cached --stat` và lịch sử gần nhất. Phân biệt tệp mới, thay đổi đã stage và chưa stage. Giữ nguyên công việc đang làm của thành viên khác.
2. Khi bắt đầu việc mới, cập nhật thông tin bằng `git fetch origin`, tạo nhánh từ `origin/dev` với tiền tố `feature/`, `fix/` hoặc `docs/`. Ví dụ `git switch -c fix/an-san-pham origin/dev`. Không đẩy trực tiếp vào `dev` hoặc `main`.
3. Khi soạn commit, đọc diff đã stage. Nếu chưa stage, ghi rõ tập tệp dự kiến. Tách mục đích độc lập, giữ mã sửa và test hồi quy cùng nhau. Thay đổi hợp đồng API cần cập nhật `docs/API.md` trước trong cùng PR.
4. Chọn tệp cụ thể bằng `git add -- <đường-dẫn>`. Kiểm tra `git diff --cached --check` và nội dung trước khi commit. Loại trừ `.env`, khóa, token và dữ liệu khách hàng. Chỉ đưa cấu hình mẫu an toàn vào `.env.example`.

Gợi ý tiêu đề `loại(phạm-vi): hành động cụ thể`, ví dụ `fix(gio-hang): Bỏ món đã có trong giỏ khỏi gợi ý`. Đây là mẫu tùy chọn. Không áp đặt tag Odoo. Nếu cần phần thân, cách một dòng rồi giải thích lý do, người bị ảnh hưởng và kết quả mong đợi. Chỉ nêu số liệu đã đo, issue có thật và ca lỗi đã biết. Phân biệt suy luận từ diff với phản ánh của người dùng.

## Issue, PR và review

Với thay đổi nhỏ, issue là tùy chọn. Chọn ít nhất một thay đổi thực tế có đầy đủ minh chứng để trình bày. Ưu tiên một lỗi có thể chạy lại trước và sau khi sửa.

- **Issue** ghi tiêu đề, người phụ trách, dữ liệu mẫu, thao tác, kết quả thực tế và mong đợi. Nếu ghi lại việc đã làm, nêu đúng thời điểm và dẫn tới commit có sẵn.
- **PR** từ nhánh công việc vào `dev`. Xem toàn bộ thay đổi bằng `git diff origin/dev...HEAD` khi đúng nhánh và mốc so sánh. Nêu mục đích, issue, cách thử, kết quả và phần chưa kiểm tra. Với phát hành, mở PR `dev` → `main` sau khi tích hợp ổn định.
- **Kiểm thử theo phạm vi** lấy lệnh từ cấu hình thực tế của thành phần thay đổi. Nếu đổi hợp đồng PHP–Python, ghi tác động hai phía và kết quả thử tích hợp. Nếu đổi dữ liệu hoặc bộ luật, ghi nguồn mẫu, cách tính lại và kết quả đối chiếu. Nếu đổi script hoặc tài liệu cài đặt, nêu môi trường đã thử. Đánh dấu rõ ca dự kiến, chưa chạy và đã chạy.
- **Liên kết** ghi `Closes #<số>` theo quy ước nhóm khi giải quyết issue. Kiểm tra nhánh mặc định trên GitHub. Nếu là `main`, GitHub bỏ qua từ khóa trong mô tả PR vào `dev`. Liên kết thủ công qua mục Development nếu có quyền và ghi lại từ khóa trong PR vào `main` cho các issue thực sự hoàn thành. Kiểm tra trạng thái sau khi gộp. Xem [GitHub Docs về liên kết issue](https://docs.github.com/en/issues/tracking-your-work-with-issues/using-issues/linking-a-pull-request-to-an-issue).
- **Review** nhờ một thành viên khác xem Files changed, thử lại và ghi nhận kết quả trên PR. Xử lý góp ý trên cùng nhánh trước khi gộp. Chỉ ghi nhận review đã diễn ra khi có bằng chứng.

Mẫu mô tả PR để điền từ dữ kiện thực tế

~~~markdown
## Mục đích
<Ai gặp vấn đề gì và thay đổi giải quyết ra sao>

## Cách kiểm tra
1. <Thư mục chạy, lệnh hoặc thao tác và dữ liệu đầu vào>
2. <Kết quả mong đợi, kết quả thực tế và phần chưa thử>

## Liên quan
<Link issue và từ khóa đóng issue nếu phù hợp>
~~~

## Khi hỏi cần nộp gì

Trả lời trước bằng **đường dẫn đến GitHub Release của đúng phiên bản đã thử**. Nếu có thể, kiểm tra release đã công bố và đưa link cụ thể. Nếu chưa xác minh, chỉ đưa mẫu `https://github.com/<chủ-kho>/<kho>/releases/tag/<tag>`. Phân biệt link nộp với minh chứng để trình bày khi bảo vệ.

Khi kiểm tra tiến độ trước khi có tag, dùng nhánh hoặc commit đang xét và ghi rõ đây là đánh giá tạm thời. Đối chiếu cả năm phần và các hạng mục mới với phạm vi phiên bản. Phân biệt việc chưa triển khai với bằng chứng chưa xác minh.

Khi kiểm tra mức sẵn sàng, lập bảng gồm hạng mục, bằng chứng, trạng thái và việc còn thiếu. Đánh giá trên nội dung của tag dự kiến nộp. Dùng `git ls-tree -r --name-only <tag>` và `git show <tag>:<đường-dẫn>` nếu tag có ở máy. Không suy ra tình trạng GitHub chỉ từ danh sách tag cục bộ.

- [ ] README ghi phiên bản, máy đã thử, lệnh dựng trên Linux từ CSDL rỗng, cấu hình mẫu, script Shell, nạp dữ liệu, khởi động PHP và Python, chạy test, kết quả đánh giá và một trường hợp mô hình xử lý sai.
- [ ] Có LICENSE, CONTRIBUTING, tài liệu HTTP/JSON kèm ví dụ, nguồn, phiên bản và giấy phép thư viện, mô hình, dữ liệu và tài nguyên. Dữ liệu mẫu dùng mã hóa đơn và mặt hàng, không chứa `CustomerID`. Kiểm tra cả tệp Git theo dõi và tệp đính kèm release.
- [ ] Chạy ca tự động 10 hóa đơn qua PHP–Python. Có 6 trong 8 hóa đơn chứa bàn chải mua kèm kem đánh răng. Khi giỏ chỉ có bàn chải, gợi ý kem đánh răng. Khi thêm kem đánh răng, gợi ý đó biến mất.
- [ ] Nhóm nhận cài từ đúng tag trên máy khác, thử mô hình và mở trang HTML độc lập “Thường mua cùng”. Chọn bàn chải phải thấy kem đánh răng và số hóa đơn làm căn cứ.
- [ ] Có thể lần theo issue → commit → PR → review của bạn khác → kết quả chạy lại → release. Với từng thành viên, chuẩn bị link phần mã phụ trách, giải thích thay đổi và thực hành sửa một yêu cầu nhỏ rồi thử lại.

## Đánh dấu và phát hành

Đối chiếu mã commit đã thử với lịch sử `main`. Khi được yêu cầu phát hành, chọn tag chưa dùng, tạo tag có chú thích bằng `git tag -a <tag> <sha-đã-thử> -m "FIT4111 nhóm 5"` và chỉ đẩy tag đó bằng `git push origin <tag>`. Nếu tag đã tồn tại, kiểm tra commit đích, không ghi đè.

Trong [GitHub Releases](https://docs.github.com/en/repositories/releasing-projects-on-github/managing-releases-in-a-repository), chọn tag đã kiểm tra. Ghi link README tại tag, vị trí dữ liệu mẫu, ví dụ HTML, giới hạn đã biết và link minh chứng. Sau khi công bố, xác nhận nhóm nhận truy cập được và trả URL của phiên bản cụ thể.
