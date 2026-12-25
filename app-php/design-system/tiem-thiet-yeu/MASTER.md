# Tiệm Thiết Yếu — Design System Master

> **NGUYÊN TẮC BẮT BUỘC:** Mọi agent khi tạo mới hoặc chỉnh sửa giao diện trong `app-php/` PHẢI tuân thủ tài liệu này và dùng biến CSS từ `app-php/public/tokens.css`. Không hard-code mã màu hex rời rạc trong CSS hay Blade view.

---

**Sản phẩm:** Tiệm Thiết Yếu (Sàn thương mại điện tử hàng thiết yếu — khách mua hàng + chủ shop/quản trị)
**Stack giao diện:** Laravel Blade + CSS thuần có cấu trúc token 3 lớp (`tokens.css` → `shop.css` → `store-theme.css`/`admin-theme.css` → CSS theo trang)
**Ngôn ngữ:** Tiếng Việt (bắt buộc font hỗ trợ đầy đủ dấu tiếng Việt)

---

## 1. Vai trò màu

Tra giá trị trực tiếp trong [tokens.css](../../public/tokens.css). Dùng token theo chức năng để khi đổi chủ đề, chữ và nền vẫn đi cùng nhau. Xem [hướng dẫn UI/UX](../../../docs/ui_design/UI_DESIGN_SYSTEM.md) để chọn component và ca kiểm thử.

| Mục đích | Nền | Chữ hoặc dấu hiệu |
|---|---|---|
| Trang và thẻ | `--color-bg`, `--color-surface`, `--color-surface-subtle` | `--color-ink`, `--color-muted` |
| Nút chính | `--color-primary`, hover dùng `--color-primary-hover` | `--color-on-primary` |
| Mục đang chọn | `--color-tint` | `--color-primary-deep` và dấu chọn |
| Nhấn nhẹ | `--color-accent-soft` | `--color-accent-ink` |
| Huy hiệu số lượng | `--color-badge` | `--color-on-badge` |
| Thành công | `--color-success-soft` | `--color-success` và mô tả kết quả |
| Cảnh báo | `--color-warning-soft` | `--color-warning` và bước tiếp theo |
| Lỗi | `--color-error-soft` | `--color-error` và cách sửa |

Dùng `--color-divider` để phân cách, `--color-border` cho viền và `--color-focus` cho focus. Đo trên nền thực của từng theme và trạng thái. Chữ cần đạt 4,5:1, dấu hiệu cần thiết để nhận biết điều khiển hoặc trạng thái cần đạt 3:1. Nếu viền quá nhạt là dấu hiệu duy nhất, chọn token đậm hơn hoặc thêm dấu hiệu đủ tương phản.

## 2. Typography

- **Font chính:** `Be Vietnam Pro` (Google Fonts, subset `vietnamese`, weights `400;500;600;700;800`).
- **Fallback hệ thống:** `"Segoe UI Variable", "Segoe UI", system-ui, -apple-system, sans-serif`.
- **Biến:** `--font-sans`, `--font-mono`.
- **Số liệu tiền tệ & bảng:** luôn dùng `font-variant-numeric: tabular-nums;`, định dạng `1.234.000 đ`.

---

## 3. Layout Architecture (Bắt buộc)

1. **Cửa hàng & Quản trị (`layouts/owner.blade.php`):**
   - Dùng cho trang chủ, chi tiết sản phẩm, giỏ hàng, lịch sử đơn, chi tiết đơn và toàn bộ khu vực `admin/*`.
   - Chỉ cửa hàng hiển thị `.site-header` và `.site-footer`. Quản trị dùng điều hướng riêng qua `x-admin-shell`.
   - Nạp CSS theo thứ tự: `tokens.css` → `shop.css` → `store-theme.css` (hoặc `admin-theme.css`) → `pages.css` → CSS riêng của trang (`@stack('scripts')`).

2. **Màn hình Xác thực độc lập (`layouts/auth.blade.php`):**
   - Dùng **bắt buộc** cho: `auth/login.blade.php`, `auth/register.blade.php`, `auth/forgot-password.blade.php`, `auth/reset-password.blade.php`.
   - **KHÔNG** dùng header và footer chung của cửa hàng (`site-header`, `site-footer`).
   - Thiết kế dạng trang toàn màn hình tập trung (split card trên desktop: cột giới thiệu thương hiệu bên trái + biểu mẫu bên phải; 1 cột gọn gàng trên mobile), có liên kết quay lại trang chủ rõ ràng ở đầu/góc thẻ.
   - Vẫn hỗ trợ `x-toast` cho `session('status')` (ví dụ sau khi gửi email đặt lại mật khẩu) và hiển thị lỗi validation ngay dưới từng ô input trong form.

---

## 4. Spacing, Radius, Shadow & Motion

- **Khoảng cách:** ưu tiên bội số 4px. Dùng 4–8px giữa nhãn và nội dung, 12–16px trong nhóm, 24–32px giữa các phần.
- **Radius:** `--radius-sm: 8px`, `--radius-md: 12px`, `--radius-lg: 16px`, `--radius-xl: 24px`, `--radius-pill: 999px`.
- **Shadow:** `--shadow-sm`, `--shadow-md`, `--shadow-lg` (dùng sắc độ `rgb(15 31 26 / ...)` đồng bộ với `--color-ink`).
- **Motion:** `--motion-fast: 150ms ease`, `--motion-base: 220ms cubic-bezier(.2, .8, .2, 1)`. Bắt buộc tôn trọng `@media (prefers-reduced-motion: reduce)`.

---

## 5. Ràng buộc Component & Accessibility

- **Nút & vùng chạm:** mọi nút, link điều hướng, ô nhập liệu có `min-height: 44px` trên cả desktop lẫn mobile.
- **Focus:** `:focus-visible` luôn hiện rõ với `outline: 2px solid var(--color-focus); outline-offset: 3px;`.
- **Responsive:** không cuộn ngang ở viewport `360px`–`375px`; kiểm thử ở `360px`, `375px`, `768px`, `1024px`, `1280px`, `1440px`.
- **Toast:** theo ngoại lệ trong [AGENTS.md](../../../AGENTS.md), lỗi đăng nhập và đăng ký hiện trong form. Các thông báo chung dùng component `<x-toast />` hiện có, giữ hành vi góc trên bên phải, tự đóng sau 3 giây, tạm dừng khi hover/focus.
- **Không phá logic:** khi nâng cấp UI, tuyệt đối không đổi `name` của input, route, action form, hay hành vi controller.

## Quy cách, giỏ và thanh toán

- Hiện giá theo SKU, khoảng giá khi có nhiều mức. Phân biệt tồn chưa xác định, hết, sắp hết và ngừng bán bằng chữ. Ảnh danh mục phải ghi rõ tính minh họa.
- Dùng select gốc với lớp `choice` và quy tắc picker chung trong `public/pages.css`. Giữ điều khiển bàn phím, focus, vùng chạm tối thiểu 44px và phương án trình duyệt dùng select mặc định.
- Giỏ hiển thị tạm tính. Checkout tách phí giao và tổng COD. Số tiền dùng chữ số có độ rộng cố định. Đơn hàng, vận chuyển và thanh toán có nhãn riêng. Kiểm tra toast chung và lỗi sát trường.

## Chuyển động và phản hồi

Không tạo token riêng theo màn hình. Ưu tiên transform và opacity, hiển thị nội dung ngay và giữ phản hồi bằng chữ khi người dùng giảm chuyển động. Xem [quy chuẩn chuyển động](../../../docs/MOTION_DESIGN_SYSTEM.md).

## Kiểm tra component mua hàng

Dùng phân trang chung và giữ nút trong thanh lọc đủ 44 × 44 px khi co chiều ngang. Ở 360 px, kiểm tra mã đơn dài, thẻ trạng thái nhiều hàng, vị trí danh sách địa chỉ so với header và cạnh dưới vùng hiển thị. Kiểm tra cả trường hợp mở lại lựa chọn bằng Enter. Xem [bằng chứng 4.6](../../../docs/UI_UX_AUDIT_PHASE_4_6.md).

## Khám phá 3D

Giữ UI bằng token hiện hành và giao diện HTML thay thế. Bảng màu vật liệu chỉ dành cho WebGL trong public/living. Không sử dụng mô hình nhóm như chứng cứ về thông số SKU. Tham khảo [quy tắc dựng cảnh](../../../docs/3D_LIVING_SPACE.md).
