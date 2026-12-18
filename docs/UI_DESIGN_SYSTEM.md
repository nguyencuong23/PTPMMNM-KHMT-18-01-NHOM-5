# Hệ thống thiết kế giao diện – Tiệm Thiết Yếu

Tài liệu này là **nguồn chuẩn duy nhất** cho giao diện của `app-php/`. Mọi thay đổi UI (người hoặc agent) phải tuân theo. Muốn đổi token hay quy tắc thì sửa tài liệu này **trước**, sau đó mới sửa code.

## 1. Định hướng: “Gọn – Tươi – Tin cậy”

- **Sản phẩm:** sàn đồ thiết yếu, gia dụng. Khách mua lặp lại nhiều lần, có mục tiêu rõ, cần tìm và mua nhanh.
- **Khung hệ thống theo Google Material 3:** màu chia theo vai trò (primary / on-primary / container), mặt nền phân tầng bằng sắc độ thay vì bóng đổ đậm, nút và chip dạng pill, trạng thái hover/pressed rõ ràng.
- **Tinh thần Apple HIG:** rõ ràng (chữ dễ đọc), nhường chỗ cho sản phẩm, phân cấp bằng cỡ chữ, độ đậm và khoảng trắng thay vì khung viền dày.
- **Không dùng:** Liquid Glass / glassmorphism (nền trong suốt có chữ), gradient nặng, neon, animation trang trí, parallax.

## 2. Nguồn token

| File | Vai trò |
| :-- | :-- |
| `app-php/public/tokens.css` | **Nơi duy nhất** khai báo token (`:root`). Được nạp đầu tiên ở mọi layout |
| `app-php/public/shop.css` | Base và component dùng chung. Chỉ dùng `var(--…)` |
| `app-php/public/pages.css` | Header, footer, auth và các trang dùng chung |
| `market.css`, `catalog.css`, `cart.css`, `counter.css`, `admin-records.css` | CSS riêng từng trang. Chỉ dùng `var(--…)` |
| `store-theme.css` / `admin-theme.css` | Chỉ tinh chỉnh bố cục theo khu vực. **Không** khai báo lại màu chính |

## 3. Màu (đã kiểm tra tương phản WCAG AA)

| Token | Giá trị | Dùng cho | Tương phản |
| :-- | :-- | :-- | :-- |
| `--color-primary` | `#0F7A4A` | Nút chính, link, giá | trắng 5.38:1 |
| `--color-primary-hover` | `#0B6E4F` | Hover/pressed của primary | trắng 6.25:1 |
| `--color-on-primary` | `#FFFFFF` | Chữ trên primary | — |
| `--color-tint` | `#E6F4EC` | Primary container: chip đang chọn, badge, hero | `--color-on-tint` 10.58:1 |
| `--color-on-tint` | `#1A3D2E` | Chữ/tiêu đề trên tint | — |
| `--color-accent` | `#FFD166` | Điểm nhấn thương hiệu (vàng logo), badge số lượng giỏ hàng | `--color-ink` 11.88:1 |
| `--color-bg` | `#F7F8F3` | Nền trang | `--color-ink` 16:1 |
| `--color-surface` | `#FFFFFF` | Thẻ, panel, header | — |
| `--color-surface-muted` | `#EEF2EC` | Ô phụ, nền ảnh, hàng xen kẽ | primary 4.75:1 |
| `--color-ink` | `#1C1B1F` | Chữ chính | — |
| `--color-muted` | `#5B6660` | Chữ phụ, caption | 5.6:1 trên bg |
| `--color-border` | `#6B756F` | Viền input (≥ 3:1) | 4.77:1 |
| `--color-divider` | `#DDE3DC` | Đường kẻ, viền thẻ (trang trí) | — |
| `--color-focus` | `#0F7A4A` | Vòng focus | — |
| `--color-error` / `--color-error-container` | `#B42318` / `#FDECEA` | Lỗi, xóa, hủy | 5.75:1 |
| `--color-warning` / `--color-warning-container` | `#75420C` / `#FFF1D6` | Chờ duyệt, cảnh báo | 7.4:1 |

**Quy tắc màu**

- Mỗi màn hình chỉ có **một** hành động chính dùng `--color-primary` đặc.
- Màu vàng `--color-accent` chỉ dùng để **nhấn nhỏ** (badge, gạch chân trang đang mở). Không làm nền khối lớn có chữ dài.
- Trạng thái không được chỉ dựa vào màu: phải có chữ hoặc icon đi kèm.
- **Cấm** viết mã hex hoặc `rgb()` mới trong CSS trang và Blade. Cần màu mới thì thêm token vào `tokens.css` và bảng trên. Ngoại lệ: các SVG minh họa hoặc logo được dùng màu thương hiệu cố định.

## 4. Typography

- Font: `--font-sans: "Be Vietnam Pro", system-ui, -apple-system, "Segoe UI", Roboto, sans-serif`, nạp từ Google Fonts (subset `vietnamese`, trọng lượng 400/500/600/700/800).
- Thang chữ: `--text-xs` 12px · `--text-sm` 14px · `--text-base` 16px · `--text-lg` 18px · `--text-xl` 20px · `--text-2xl` 24px · `--text-3xl` 32px · `--text-4xl` clamp(32–56px).
- Body line-height 1.5; tiêu đề 1.1–1.25, `letter-spacing` âm nhẹ (−0.02em).
- Giá và số lượng: `font-variant-numeric: tabular-nums`, độ đậm 700.
- Tên sản phẩm trên thẻ tối đa 2 dòng (`-webkit-line-clamp: 2`) và giữ chiều cao cố định để giá thẳng hàng.

## 5. Hình khối, khoảng cách, độ nổi, chuyển động

- Bo góc: `--radius-sm` 8px (input, nút nhỏ) · `--radius-md` 12px (thẻ) · `--radius-lg` 16px (panel) · `--radius-xl` 24px (hero, auth) · `--radius-pill` 999px (nút chính, chip, badge).
- Khoảng cách theo bội số 4: 4 / 8 / 12 / 16 / 24 / 32 / 48 / 64.
- Độ nổi: `--shadow-1` (thẻ khi hover), `--shadow-2` (dropdown, toast, dialog). Mặc định thẻ **không** đổ bóng, chỉ có viền `--color-divider`.
- Chuyển động: `--duration-fast` 150ms, `--duration-medium` 200ms, `--ease-standard` `cubic-bezier(.2,0,0,1)`. Chỉ animate `color`, `background-color`, `border-color`, `box-shadow`, `transform`. Bắt buộc tắt khi `prefers-reduced-motion: reduce`.

## 6. Component chuẩn

| Component | Quy tắc |
| :-- | :-- |
| Nút `.button` | Pill, cao tối thiểu 44px, chữ 600. Biến thể: `.button-outline` (viền), `.button-sm`. Chỉ một nút đặc cho mỗi khu vực hành động |
| Input `.field` | Label luôn hiển thị phía trên, viền `--color-border`, bo `--radius-sm`, cao ≥ 44px. Lỗi hiển thị dưới ô (`.error`, `role="alert"`) |
| Thẻ sản phẩm `.store-card` | Nền surface, viền divider, bo md, ảnh 1:1, mã → tên (2 dòng) → giá ở đáy. Cả thẻ bấm được qua link tên (`::after`) |
| Badge/chip | Pill, nền tint, chữ on-tint, luôn có chữ |
| Header | Logo bên trái; tìm kiếm (trừ trang chủ và quản trị); giỏ hàng có badge số lượng; tài khoản bên phải. Cao ≥ 64px |
| Footer | Nền surface, liên kết chính, dòng bản quyền |
| Toast `x-toast` | Theo AGENTS.md: góc trên bên phải, tự đóng 3 giây, tạm dừng khi hover/focus. Chỉ restyle bằng token |
| Auth (đăng nhập, đăng ký, quên/đặt lại mật khẩu) | Dùng `layouts.auth`: **không** có header/footer chung, có link “Về trang chủ”. Bố cục 2 cột (panel thương hiệu + form), trên mobile chỉ còn form |

## 7. Bố cục và responsive

- Container `.wrap` rộng tối đa 1200px (quản trị: `.wrap-admin`).
- Breakpoint kiểm tra: 360, 375, 768, 1024, 1280, 1440px. Không được có thanh cuộn ngang ở 360px.
- Lưới sản phẩm: 2 cột (< 720px) → 3 cột (< 960px) → 4 cột.
- Vùng chạm ≥ 44 × 44px.

## 8. Accessibility (bắt buộc)

- Tương phản chữ ≥ 4.5:1, thành phần UI ≥ 3:1.
- `:focus-visible` luôn nhìn thấy được (outline 2px `--color-focus`).
- Ảnh có `alt` (ảnh trang trí dùng `alt=""`), khai báo kích thước để tránh layout shift.
- Giữ skip-link “Đến nội dung”, `lang="vi"`, `aria-current` cho mục điều hướng đang mở.
