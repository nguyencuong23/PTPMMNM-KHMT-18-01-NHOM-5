# Hướng dẫn đóng góp

## Các nhánh
- `main`: bản ổn định, chỉ nhận PR từ `dev`. Release (tag) lấy từ đây.
- `dev`: nhánh tích hợp, nơi review và gộp các thay đổi.
- Nhánh cá nhân (bắt buộc dùng tiền tố định danh `<prefix>`):
  - `<prefix>/feat/<tên-tính-năng>`: phát triển tính năng mới, ví dụ `cuongnm/feat/bang-san-pham`.
  - `<prefix>/fix/<tên-lỗi>`: sửa lỗi, ví dụ `cuongnm/fix/quan-tri-san-pham`.
  - `<prefix>/chore/<tên-việc>`: khởi tạo dự án, cấu hình, dữ liệu mẫu, dọn dẹp, ví dụ `cuongnm/chore/dataset`.
  - `<prefix>/docs/<tên>`: cập nhật tài liệu, ví dụ `cuongnm/docs/cap-nhat-contributing`.
- Tiền tố thành viên: Cường (`cuongnm`), Chúc (`chucpth`), Tuấn (`tuanla`), Việt (`vietdt`) — chi tiết phân công và màu sơ đồ kiến trúc xem tại [QUY_TAC_NHANH_VA_DONG_GOP.md](./chi-tiet-minh-chung/QUY_TAC_NHANH_VA_DONG_GOP.md).

Không push thẳng lên `main` hay `dev`.

## Quy trình một thay đổi
1. Tạo issue mô tả việc cần làm (không bắt buộc với thay đổi nhỏ, nhưng nên có để làm minh chứng).
2. Tạo nhánh từ `dev` mới nhất theo đúng `<prefix>`:
   ```bash
   git fetch origin
   git switch -c <prefix>/feat/ten-tinh-nang origin/dev   # hoặc <prefix>/fix/ten-loi, <prefix>/chore/..., <prefix>/docs/...
   ```
3. Sửa mã, thêm hoặc cập nhật test, chạy test trước khi đẩy.
4. Commit nhỏ, mô tả rõ:
   ```bash
   git add <đường-dẫn-tệp>
   git commit -m "Mô tả ngắn thay đổi"
   ```
5. Đẩy nhánh lên GitHub:
   ```bash
   git push origin <prefix>/feat/ten-tinh-nang
   ```
6. Mở pull request **vào `dev`**. Mô tả thay đổi và cách chạy test. Nếu có issue liên quan thì ghi `Closes #n`.
7. Một bạn khác review ở tab *Files changed* và thử lại ca liên quan. Xử lý góp ý xong mới merge.
8. Sau khi merge, lần làm việc sau lại `git fetch origin` và tách nhánh mới từ `origin/dev`.

## Đưa lên `main`
Khi `dev` đã chạy ổn và qua kiểm thử, mở PR từ `dev` vào `main`, có người review.

## Quy ước
- Một PR nên tập trung vào một mục đích rõ ràng, có thể gồm nhiều commit hoặc nhiều issue liên quan.
- Thay đổi hợp đồng API: sửa `docs/API.md` **trước**, trong cùng PR.

## Bảo mật (bắt buộc với mọi PR)
- Không commit `.env`, mật khẩu, token, khóa. Chỉ cập nhật `.env.example`.
- Truy vấn CSDL dùng Eloquent/Query Builder (có tham số), không ghép chuỗi SQL.
- Blade dùng `{{ }}`; JavaScript hiển thị dữ liệu bằng `textContent`, không dùng `innerHTML`.
- Route quản trị phải nằm trong nhóm `auth` + `owner`.
- Dữ liệu nhập đi qua Form Request; model có `$fillable`.
- Không đưa trường khách hàng (`CustomerID`) vào dữ liệu mẫu hay bản phát hành.

## Chạy kiểm thử
- PHP (Laravel / PHPUnit): `cd app-php` rồi chạy `php artisan test`
- JavaScript (Node test runner): `cd app-php` rồi chạy `node --test tests/JavaScript/admin-products.test.mjs`
- Python (khi có `service-python/`): `pytest`