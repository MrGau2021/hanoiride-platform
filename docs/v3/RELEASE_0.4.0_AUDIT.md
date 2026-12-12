# Release 0.4.0-staging — 10/12/2026

## Hosting được kiểm tra trực tiếp

Đã mở và đăng nhập quocte.noibainow.com/admin/: footer hiển thị **0.3.1-staging**, menu Bảng giá & mô phỏng V3 có sẵn. Đã đăng xuất sau kiểm tra. Không upload code, không thay settings/API key và không tạo đơn trên hosting. Vì vậy online chưa có panel bảng giá 0.4.0. Khung điều hướng quản trị được giữ, không phải một bản redesign toàn bộ dashboard.

## Thay đổi

Thêm preset 3 nhóm xe, 6 giá hai chiều, gồm 29 km đầu; km vượt mặc định 15.000đ/km và có form sửa riêng. Phụ phí đêm 50.000đ, biển tên tùy chọn 50.000đ chiều đón sân bay, nước tùy chọn 10.000đ/tổng khách cả hai chiều. Chi tiết giá được tính server, lưu snapshot và lựa chọn vào đơn, có nội dung phục vụ tài xế. Thêm simulator số học không gọi Google, giữ lại dữ liệu sau submit. Nhận diện sân bay bằng Place ID được admin xác minh, không tin riêng nhãn chiều do frontend gửi.

Thêm nâng cấp tùy chọn tại admin để hỗ trợ 15 khách/xe 16 chỗ: backup SQL+runtime riêng tư trước khi nới CHECK bảng bookings; không sửa SQL/migration checksum cũ, không import đè. Van chưa bật khi chưa nâng cấp. Có khóa nâng cấp, có thể chạy lại và không tạo backup lặp sau hoàn thành. Trang đăng nhập mới cũng hiển thị số phiên bản để dễ kiểm tra đúng gói.

## Kết quả

- PASS: 76 file PHP syntax, 10 file JavaScript syntax. Không có TypeScript/npm build trong bản PHP này.
- PASS: 38 kiểm tra tariff/capacity, gồm đủ 6 giá cơ bản, 29/29,5/30 km, đêm 00:00/04:59/05:00, cộng phí, sửa đơn giá, sân bay không khớp, khứ hồi/điểm dừng, giới hạn 15, database từ chối 16 khách.
- PASS: tạo và phân công/xác nhận đơn 15 khách với xe 16 chỗ trong DB test. Không gửi thông báo thật.
- PASS: nâng cấp capacity giữ mọi dòng booking trước đó, giữ DB config, có private backup kiểm SHA256; chạy lại không lặp backup.
- PASS: 30 kiểm tra booking/pricing regression (mock), 16 kiểm tra pricing admin, 45 public/API HTTP, 48 URL admin và 16 thao tác HTTP upload/CMS/logout, 10 endpoint RBAC.
- PASS: browser simulator hiển thị đúng 545.000đ cho Sedan 3 khách, 30 km, 01:00, biển tên và nước; các lựa chọn được giữ sau submit. Form sửa km lưu 20.000 rồi trả lại 15.000 thành công. Không có console error tại lần quan sát. Biển tên ẩn khi chọn chiều drop-off, nước vẫn hiện.
- PASS: giải nén chính update ZIP; 53 bảng, config, runtime/API settings và 20 file upload giữ nguyên. Không có fixture trong SQL/package sản xuất.
- FAIL: cài mới ZIP không DB/config vẫn trả 503 DB-CONFIG; không gọi là zero-install MySQL. Không chạy lệnh install/import/sửa config cho phép thử này.
- NOT TESTED: Google API live của chủ website, migration trên MySQL 8/AZDIGI thực, Apache/LiteSpeed thực thi .htaccess, restore snapshot hoàn chỉnh, gửi tin/thanh toán thật.

Hành lý xách tay chưa được doanh nghiệp xác nhận, preset dùng 0 carry-on; không tự hứa thêm sức chứa. Khứ hồi và điểm dừng vẫn báo giá riêng. Quy tắc 29 km chỉ áp dụng cho một đầu là Nội Bài/nhà ga nằm trong danh sách Place ID, có route và quốc gia được backend Google xác minh. Giữ max distance, vùng hạn chế và notice time của Maps.

Xem AIRPORT_TARIFF_SETUP_VI.md để cập nhật. Chỉ dùng update ZIP cho website hiện tại, không giải nén full ZIP đè config và không import SQL lại.
