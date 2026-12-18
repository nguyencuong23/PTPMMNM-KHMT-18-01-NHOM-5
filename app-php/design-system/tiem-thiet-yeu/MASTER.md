# Tiệm Thiết Yếu — Design System Master

> **NGUYÊN TẮC BẮT BUỘC:** Mọi agent khi tạo mới hoặc chỉnh sửa giao diện trong `app-php/` PHẢI tuân thủ tài liệu này và dùng biến CSS từ `app-php/public/tokens.css`. Không hard-code mã màu hex rời rạc trong CSS hay Blade view.

---

**Sản phẩm:** Tiệm Thiết Yếu (Sàn thương mại điện tử hàng thiết yếu — khách mua hàng + chủ shop/quản trị)
**Stack giao diện:** Laravel Blade + CSS thuần có cấu trúc token 3 lớp (`tokens.css` → `shop.css` → `store-theme.css`/`admin-theme.css` → CSS theo trang)
**Ngôn ngữ:** Tiếng Việt (bắt buộc font hỗ trợ đầy đủ dấu tiếng Việt)

---

## 1. Bảng màu (Emerald Fresh & Warm Amber — Đạt WCAG AA ≥ 4.5:1)

Màu chủ đạo xanh ngọc lục bảo (`#047857`) tạo cảm giác tin cậy, sạch sẽ, thân thiện cho cửa hàng thiết yếu hằng ngày; kết hợp điểm nhấn hổ phách ấm (`#F59E0B` / `#C2410C`) cho các hành động nổi bật và chỉ báo trạng thái.

### Lớp Primitive (`app-php/public/tokens.css`)

| Nhóm | Token | Giá trị |
|------|-------|---------|
| Brand Emerald | `--primitive-emerald-50` .. `900` | `#ECFDF5`, `#D1FAE5`, `#A7F3D0`, `#059669`, `#047857`, `#065F46`, `#064E3B` |
| Accent Amber | `--primitive-amber-100` .. `700` | `#FEF3C7`, `#FDE68A`, `#F59E0B`, `#B45309`, `#C2410C` |
| Neutral Pine-Slate | `--primitive-neutral-0` .. `950` | `#FFFFFF`, `#F8FAF9`, `#F3F7F5`, `#E8F0EC`, `#D6E4DD`, `#9BB5A9`, `#4B5E57`, `#0F1F1A` |
| Semantic Error | `--primitive-red-50` .. `800` | `#FEF2F2`, `#FECACA`, `#B91C1C`, `#991B1B` |

### Lớp Semantic (Dùng trong CSS)

| Vai trò | CSS Variable | Giá trị mặc định | Tương phản trên `#FFFFFF` |
|---------|-------------|------------------|---------------------------|
| Nền trang khách | `--color-bg` | `#FFFFFF` | — |
| Nền trang quản trị | `--color-bg` (override trong `admin-theme.css`) | `#F3F7F5` | — |
| Nền thẻ/bề mặt | `--color-surface` | `#FFFFFF` | — |
| Nền phụ nhẹ | `--color-surface-subtle` | `#F8FAF9` | — |
| Chữ chính | `--color-ink` | `#0F1F1A` | ~16.5:1 |
| Chữ phụ | `--color-muted` | `#4B5E57` | ~6.8:1 |
| Thương hiệu chính | `--color-primary` | `#047857` | 5.48:1 (với chữ `#FFFFFF`) |
| Thương hiệu hover | `--color-primary-hover` | `#065F46` | 7.67:1 |
| Tiêu đề nổi bật | `--color-primary-deep` | `#064E3B` | 9.9:1 |
| Chữ trên nền chính | `--color-on-primary` | `#FFFFFF` | 5.48:1 |
| Nền phủ nhẹ (hero, badge) | `--color-tint` | `#ECFDF5` | — |
| Nền phủ vừa (table head, card accent) | `--color-tint-strong` | `#D1FAE5` | — |
| Điểm nhấn ấm | `--color-accent` | `#F59E0B` | — |
| Nền nhấn nhẹ | `--color-accent-soft` | `#FEF3C7` | — |
| Chữ nhấn ấm | `--color-accent-ink` | `#92400E` | 7.1:1 |
| Viền phân tách | `--color-divider` | `#D6E4DD` | — |
| Viền ô nhập liệu | `--color-border` | `#9BB5A9` | — |
| Viền focus | `--color-focus` | `#059669` | — |
| Lỗi / nguy hiểm | `--color-error` | `#B91C1C` | 6.47:1 |
| Lỗi hover | `--color-error-hover` | `#991B1B` | 8.5:1 |
| Nền lỗi nhẹ | `--color-error-soft` | `#FEF2F2` | — |
| Thành công | `--color-success` | `#047857` | 5.48:1 |
| Nền thành công | `--color-success-soft` | `#DCFCE7` | — |

---

## 2. Typography

- **Font chính:** `Be Vietnam Pro` (Google Fonts, subset `vietnamese`, weights `400;500;600;700;800`).
- **Fallback hệ thống:** `"Segoe UI Variable", "Segoe UI", system-ui, -apple-system, sans-serif`.
- **Biến:** `--font-sans`, `--font-mono`.
- **Số liệu tiền tệ & bảng:** luôn dùng `font-variant-numeric: tabular-nums;`, định dạng `1.234.000 ₫`.

---

## 3. Layout Architecture (Bắt buộc)

1. **Cửa hàng & Quản trị (`layouts/owner.blade.php`):**
   - Dùng cho trang chủ, chi tiết sản phẩm, giỏ hàng, lịch sử đơn, chi tiết đơn và toàn bộ khu vực `admin/*`.
   - Có `.site-header` cố định thương hiệu + điều hướng chính, và `.site-footer`.
   - Nạp CSS theo thứ tự: `tokens.css` → `shop.css` → `store-theme.css` (hoặc `admin-theme.css`) → `pages.css` → CSS riêng của trang (`@stack('scripts')`).

2. **Màn hình Xác thực độc lập (`layouts/auth.blade.php`):**
   - Dùng **bắt buộc** cho: `auth/login.blade.php`, `auth/register.blade.php`, `auth/forgot-password.blade.php`, `auth/reset-password.blade.php`.
   - **KHÔNG** dùng header và footer chung của cửa hàng (`site-header`, `site-footer`).
   - Thiết kế dạng trang toàn màn hình tập trung (split card trên desktop: cột giới thiệu thương hiệu bên trái + biểu mẫu bên phải; 1 cột gọn gàng trên mobile), có liên kết quay lại trang chủ rõ ràng ở đầu/góc thẻ.
   - Vẫn hỗ trợ `x-toast` cho `session('status')` (ví dụ sau khi gửi email đặt lại mật khẩu) và hiển thị lỗi validation ngay dưới từng ô input trong form.

---

## 4. Spacing, Radius, Shadow & Motion

- **Radius:** `--radius-sm: 8px`, `--radius-md: 12px`, `--radius-lg: 16px`, `--radius-xl: 24px`, `--radius-pill: 999px`.
- **Shadow:** `--shadow-sm`, `--shadow-md`, `--shadow-lg` (dùng sắc độ `rgb(15 31 26 / ...)` đồng bộ với `--color-ink`).
- **Motion:** `--motion-fast: 150ms ease`, `--motion-base: 220ms cubic-bezier(.2, .8, .2, 1)`. Bắt buộc tôn trọng `@media (prefers-reduced-motion: reduce)`.

---

## 5. Ràng buộc Component & Accessibility

- **Nút & vùng chạm:** mọi nút, link điều hướng, ô nhập liệu có `min-height: 44px` trên cả desktop lẫn mobile.
- **Focus:** `:focus-visible` luôn hiện rõ với `outline: 2px solid var(--color-focus); outline-offset: 3px;`.
- **Responsive:** không cuộn ngang ở viewport `360px`–`375px`; kiểm thử đủ `375px`, `768px`, `1280px`.
- **Toast:** chỉ dùng component `<x-toast />` hiện có, giữ hành vi góc trên bên phải, tự đóng sau 3 giây, tạm dừng khi hover/focus.
- **Không phá logic:** khi nâng cấp UI, tuyệt đối không đổi `name` của input, route, action form, hay hành vi controller.
