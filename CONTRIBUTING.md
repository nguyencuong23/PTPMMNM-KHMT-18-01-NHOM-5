# Hướng dẫn đóng góp

## Các nhánh
- `main`: bản ổn định, chỉ nhận PR từ `dev`. Release (tag) lấy từ đây.
- `dev`: nhánh tích hợp, nơi review và gộp các thay đổi.
- `feature/<tên-tính-năng>`: làm tính năng mới, ví dụ `feature/gio-hang`.
- `fix/<tên-lỗi>`: sửa lỗi, ví dụ `fix/tong-tien-sai`.
- `docs/<tên>`: chỉ sửa tài liệu.

Không push thẳng lên `main` hay `dev`.

## Quy trình một thay đổi
1. Tạo issue mô tả việc cần làm (không bắt buộc với thay đổi nhỏ, nhưng nên có để làm minh chứng).
2. Tạo nhánh từ `dev` mới nhất:
   ```bash
   git fetch origin
   git switch -c feature/ten-tinh-nang origin/dev     # hoặc fix/ten-loi
   ```
3. Sửa mã, thêm hoặc cập nhật test, chạy test trước khi đẩy.
4. Commit nhỏ, mô tả rõ:
   ```bash
   git add <đường-dẫn-tệp>
   git commit -m "Mô tả ngắn thay đổi"
   ```
5. Đẩy nhánh lên GitHub:
   ```bash
   git push origin feature/ten-tinh-nang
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
Ghi lệnh thật vào đây khi đã có: PHPUnit (`app-php/`), pytest (`service-python/`), script gộp trong `scripts/`.