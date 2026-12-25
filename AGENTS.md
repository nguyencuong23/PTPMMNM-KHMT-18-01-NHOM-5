# Làm việc với UI/UX và prompt

- Khi người dùng xin prompt hoặc ý tưởng tối ưu UI/UX, mặc định chỉ trả prompt tiếng Việt có thể sao chép theo `docs/ui_design/UI_PROMPTS.md`. Không sửa file hay triển khai khi chỉ được yêu cầu viết prompt. Nếu người dùng yêu cầu thực hiện, triển khai trong phạm vi được giao.
- Trước khi viết prompt hoặc sửa UI, đọc `docs/ui_design/UI_DESIGN_SYSTEM.md`, `app-php/design-system/tiem-thiet-yeu/MASTER.md`, `app-php/public/tokens.css` và phần liên quan trong `docs/ui_design/UX_FLOWS.md`. Đối chiếu route, Blade, CSS, JS và các nơi dùng chung trong workspace. Phân biệt quan sát thực tế, suy luận từ mã và giả thuyết cần thử.
- Với mỗi thay đổi làm đổi quy chuẩn, màn hình, luồng, trạng thái, component hoặc tiêu chí nghiệm thu, cập nhật đúng phần tài liệu bị ảnh hưởng **trong cùng lượt** theo bảng ở `docs/ui_design/UI_DESIGN_SYSTEM.md`. Khi phát hiện tài liệu lệch với mã, xác định đó là lỗi triển khai hay mô tả cũ trước khi sửa. Không hạ chuẩn để khớp lỗi, không ghi đề xuất thành hiện trạng.
- Trước khi kết thúc lượt triển khai, kiểm tra liên kết, tên token, route và ví dụ bị ảnh hưởng. Nêu tài liệu đã cập nhật hoặc lý do không cần đổi, kết quả kiểm thử và phần chưa xác minh. Không thêm nhật ký rỗng cho thay đổi thuần trình bày.

# Thông báo sau khi gửi biểu mẫu

- Các trang Blade dùng component `x-toast` chung cho thông báo sau khi gửi biểu mẫu. Toast nằm ở góc trên bên phải, tự đóng sau 3 giây và tạm dừng khi người dùng rê chuột hoặc đưa focus vào.
- Nếu dữ liệu nhập không hợp lệ, layout chung hiển thị toast “Vui lòng kiểm tra các trường được báo lỗi.” Lỗi cụ thể vẫn hiển thị dưới ô tương ứng để người dùng biết cần sửa gì.
- Nếu thao tác thất bại và có thông báo cụ thể, controller chuyển hướng kèm `with('error', $message)`. Thông báo nêu vấn đề và cách xử lý nếu có.
- Nếu xác định thao tác đã thất bại nhưng chưa có thông báo cụ thể, dùng `with('error', 'Đã xảy ra lỗi. Vui lòng thử lại sau.')`. Controller phải gửi trạng thái lỗi để layout có căn cứ hiển thị toast.
- Riêng form đăng ký và đăng nhập, hiển thị lỗi ngay trong form. Thông báo thành công sau khi chuyển trang vẫn dùng toast.

# Thư mục skills/

- Thư mục `skills/` ở gốc repo chỉ là tài liệu tạm để nộp bài. KHÔNG đọc, không áp dụng và không chỉnh sửa các tệp trong `skills/` trừ khi người dùng yêu cầu trực tiếp.

# Kiểm thử trước khi báo xong

- Với mọi thay đổi có giao diện, biểu mẫu, luồng người dùng hoặc JS: không chỉ dựa vào file test tự động (`phpunit`, `node --test`), mà bắt buộc phải chạy ứng dụng và kiểm thử thao tác trực tiếp trên trình duyệt thật (ví dụ nhập liệu, bấm nút, chuyển trang, kiểm tra thông báo lỗi với cả dữ liệu hợp lệ lẫn dữ liệu sai/biên).
- Không được báo đã kiểm thử đầy đủ nếu mới chỉ chạy file test hoặc kiểm tra cú pháp; nếu không mở được trình duyệt hoặc bị chặn môi trường thì phải nêu rõ phần chưa kiểm thử trực tiếp được.
- Ngoại lệ: thay đổi thuần tài liệu hoặc migration/model chưa có giao diện thì không bắt buộc mở trình duyệt, nhưng cần ghi rõ phạm vi đã kiểm tra.

# Quy chuẩn giao diện (UI Design System)

- Nguồn chân lý thiết kế nằm tại `app-php/design-system/tiem-thiet-yeu/MASTER.md` và file token tập trung `app-php/public/tokens.css`. Mọi thay đổi giao diện bắt buộc phải tuân thủ tài liệu này.
- **Màu sắc & Token:** Chỉ sử dụng CSS custom properties từ `tokens.css` (`--color-primary`, `--color-surface`, `--color-ink`, `--color-tint`, `--color-error`, `--radius-*`, `--shadow-*`...). KHÔNG hard-code mã màu hex rời rạc trong CSS hoặc Blade view (ngoại trừ các biến định nghĩa trong `tokens.css`).
- **Typography:** Dùng `--font-sans` (`Be Vietnam Pro` với fallback hệ thống hỗ trợ đầy đủ tiếng Việt). Số tiền và số liệu bảng luôn bật `font-variant-numeric: tabular-nums`.
- **Tách riêng layout xác thực:** Các trang `auth/login`, `auth/register`, `auth/forgot-password`, `auth/reset-password` BẮT BUỘC kế thừa `layouts.auth` (giao diện độc lập, KHÔNG hiển thị header và footer chung của cửa hàng). Các trang khách hàng và quản trị khác dùng `layouts.owner`.
- **Khả năng truy cập & Responsive:** Tương phản chữ tối thiểu 4.5:1 (WCAG AA), vùng chạm tối thiểu `44px`, giữ `:focus-visible` rõ ràng, tôn trọng `prefers-reduced-motion`, không cuộn ngang ở màn hình `360px`.
- **Phạm vi khi làm UI:** Khi người dùng yêu cầu chỉ làm việc trên giao diện, không thay đổi tên field, route, controller, model hay logic nghiệp vụ backend.

# Chuyển động giao diện

Tuân thủ [Motion Design System](docs/ui_design/MOTION_DESIGN_SYSTEM.md) khi thêm hoặc sửa animation. Dùng token trong `app-php/public/tokens.css`, tái sử dụng hiệu ứng chung, tránh lặp thời gian và easing. Luôn có phương án giảm chuyển động. Không trì hoãn nghiệp vụ hoặc báo thành công trước phản hồi hệ thống. Thử trực tiếp trên trình duyệt thật cả khi bật và tắt chuyển động. Cập nhật tài liệu liên quan trong cùng lượt.

## Bằng chứng khi sửa giao diện

- Đọc hiện trạng, xác định vấn đề và tiêu chí nghiệm thu trước khi thiết kế lại. Phân biệt quan sát trực tiếp, kết luận từ mã và giả thuyết.
- Kiểm tra các nơi dùng chung component trên trình duyệt thật ở desktop và mobile. Giữ khả năng dùng bàn phím, tương phản và chế độ giảm chuyển động. Lưu bằng chứng trước và sau cho thay đổi quan trọng với cùng dữ liệu an toàn và viewport.
- Không che lỗi backend. Ghi rõ ca chưa thử, cập nhật tài liệu liên quan trong cùng lượt và chỉ thử thao tác ghi trên môi trường được phép.

## Không gian sống 3D

Chỉ tải thư viện và mô hình 3D trong trang khám phá. Giữ danh sách HTML thay thế, đường trở về cửa hàng và luồng mua thường. Không tạo giá, tồn hay mã hàng giả. Vật thể mua được phải liên kết với dữ liệu hợp lệ. Mô hình minh họa không xác nhận quy cách thật. Khi thêm hoặc đổi vật thể, cập nhật docs/ui_design/3D_PRODUCT_MAPPING.md, đo chi phí render và kiểm thử trực tiếp trên trình duyệt cả khi mất WebGL.

# Behavioral Guidelines (Karpathy)

Behavioral guidelines to reduce common LLM coding mistakes. Merge with project-specific instructions as needed.

Tradeoff: These guidelines bias toward caution over speed. For trivial tasks, use judgment.

## 1. Think Before Coding

Don't assume. Don't hide confusion. Surface tradeoffs.

Before implementing:
- State your assumptions explicitly. If uncertain, ask.
- If multiple interpretations exist, present them - don't pick silently.
- If a simpler approach exists, say so. Push back when warranted.
- If something is unclear, stop. Name what's confusing. Ask.

## 2. Simplicity First

Minimum code that solves the problem. Nothing speculative.

- No features beyond what was asked.
- No abstractions for single-use code.
- No "flexibility" or "configurability" that wasn't requested.
- No error handling for impossible scenarios.
- If you write 200 lines and it could be 50, rewrite it.

Ask yourself: "Would a senior engineer say this is overcomplicated?" If yes, simplify.

## 3. Surgical Changes

Touch only what you must. Clean up only your own mess.

When editing existing code:
- Don't "improve" adjacent code, comments, or formatting.
- Don't refactor things that aren't broken.
- Match existing style, even if you'd do it differently.
- If you notice unrelated dead code, mention it - don't delete it.

When your changes create orphans:
- Remove imports/variables/functions that YOUR changes made unused.
- Don't remove pre-existing dead code unless asked.

The test: Every changed line should trace directly to the user's request.

## 4. Goal-Driven Execution

Define success criteria. Loop until verified.

Transform tasks into verifiable goals:
- "Add validation" → "Write tests for invalid inputs, then make them pass"
- "Fix the bug" → "Write a test that reproduces it, then make it pass"
- "Refactor X" → "Ensure tests pass before and after"

For multi-step tasks, state a brief plan:
```
1. [Step] → verify: [check]
2. [Step] → verify: [check]
3. [Step] → verify: [check]
```

Strong success criteria let you loop independently. Weak criteria ("make it work") require constant clarification.

These guidelines are working if: fewer unnecessary changes in diffs, fewer rewrites due to overcomplication, and clarifying questions come before implementation rather than after mistakes.
