# Bộ dữ liệu Online Retail

Nhóm dùng [Online Retail của Daqing Chen](https://archive.ics.uci.edu/dataset/352/online+retail) để nhập danh mục sản phẩm và tính gợi ý mua cùng từ lịch sử bán hàng.

## Nguồn và giấy phép

| Thông tin | Chi tiết |
|---|---|
| Nguồn | UCI Machine Learning Repository, bộ dữ liệu số 352 |
| Phiên bản sử dụng | Bản công bố năm 2015, DOI [10.24432/C5BW33](https://doi.org/10.24432/C5BW33). UCI không ghi số phiên bản riêng. |
| Thời gian giao dịch | Từ 01/12/2010 đến 09/12/2011 |
| Giấy phép dữ liệu | [Creative Commons Attribution 4.0 International (CC BY 4.0)](https://creativecommons.org/licenses/by/4.0/) |

CC BY 4.0 cho phép sao chép, chỉnh sửa và phân phối lại dữ liệu. Khi chia sẻ, hãy ghi công tác giả, dẫn nguồn và giấy phép, đồng thời nêu các thay đổi đã thực hiện. Giữ lại thông tin về những thay đổi trước đó.

Có thể dùng đoạn ghi nguồn sau khi chia sẻ bản của nhóm.

> Chen, D. (2015). *Online Retail* [Dataset]. UCI Machine Learning Repository. [DOI 10.24432/C5BW33](https://doi.org/10.24432/C5BW33). [CC BY 4.0](https://creativecommons.org/licenses/by/4.0/). Nhóm 5 đã loại bỏ cột định danh khách hàng `CustomerID`, giữ nguyên 541.909 dòng dữ liệu và nội dung bảy cột còn lại.

## Tải và chuẩn bị tệp

Nếu đã có [Online Retail VI.xlsx](Online%20Retail%20VI.xlsx) trong thư mục này, bạn có thể dùng ngay để nhập sản phẩm (dùng cột `NameVI` và `Category`) và hóa đơn. Bản gốc `Online Retail.xlsx` giữ nguyên bảy cột sau khi bỏ `CustomerID`. Để tạo lại bản gốc từ nguồn UCI, thực hiện các bước sau.

1. Mở [trang Online Retail trên UCI](https://archive.ics.uci.edu/dataset/352/online+retail), chọn **Download** và giải nén vào thư mục riêng ngoài dự án.
2. Mở `Online Retail.xlsx` bằng Excel hoặc LibreOffice Calc. Trong trang tính `Online Retail`, chọn toàn bộ cột `CustomerID` (cột G) và xóa cột. Giữ lại `Country`.
3. Lưu bản đã xử lý ở định dạng XLSX tại `dataset/Online Retail.xlsx` tính từ thư mục gốc dự án. Chỉ đưa bản đã loại định danh vào bản phát hành.
4. Kiểm tra tệp có 541.910 dòng tính cả tiêu đề. Bảy cột theo thứ tự là `InvoiceNo`, `StockCode`, `Description`, `Quantity`, `InvoiceDate`, `UnitPrice`, `Country`.

## Nhập dữ liệu

Sau khi [cài đặt ứng dụng](../README.md) và tạo tài khoản chủ cửa hàng, chọn thao tác theo mục đích.

- **Nhập danh mục sản phẩm.** Từ thư mục `app-php`, chạy `php artisan products:import-online-retail cuong`. Thay `cuong` bằng tên đăng nhập của chủ cửa hàng. Lệnh đọc `dataset/Online Retail VI.xlsx` (9 cột gồm `NameVI` và `Category`). Mặc định lệnh chỉ thêm mã mới. Xem [các tùy chọn nhập](../docs/COMMANDS.txt).
- **Nhập hóa đơn để tính gợi ý.** Đăng nhập bằng tài khoản chủ cửa hàng, mở `/admin/invoices/import`, chọn tệp XLSX đã xử lý và bấm **Xem trước**. Kiểm tra số hóa đơn, dòng bị bỏ qua và lỗi trước khi xác nhận. Lệnh nhập danh mục ở trên không tạo lịch sử hóa đơn.

Khi [nhập hóa đơn](../app-php/app/Services/SalesCsvImportService.php), ứng dụng gom các dòng theo `InvoiceNo`, bỏ qua hóa đơn đã tồn tại, hóa đơn hủy có mã bắt đầu bằng `C`, dòng trả hàng có số lượng âm và các mã phí hoặc kế toán (`POST`, `C2`, `DOT`, `M`, `AMAZONFEE`, `S`, `B`, `BANK CHARGES`). Các quy tắc này áp dụng khi nhập nên số dòng lưu trong CSDL có thể ít hơn số dòng trong tệp.
