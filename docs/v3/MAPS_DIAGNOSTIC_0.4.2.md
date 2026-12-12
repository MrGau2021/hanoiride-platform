# Chẩn đoán Google Maps 0.4.2

Kiểm tra online sau khi chủ website lưu lại Server API key: cả VND và USD vẫn trả PERMISSION_DENIED tại PLACES, giá null. Đã dùng cùng tuyến Nội Bài → Lotte Mall West Lake Hanoi, 15/12/2026 10:00, một khách/một vali. Tỷ giá đang lưu là 26.000 VND/USD. Không tạo đơn, không gửi thông báo và không sửa key/config trên hosting. Đây là kết quả kiểm thử thất bại, không phải bản sửa xong quyền Google.

Vì API đã được bật và IP được hosting xác nhận, cần thông báo gốc để phân biệt sai quyền/key/project/billing với phản hồi HTML 403 từ proxy hoặc hosting. Bản 0.4.1 mới chỉ có mã chung và stage; không đủ dữ liệu để kết luận nguyên nhân cụ thể.

## Dùng bản chẩn đoán

1. Sao lưu rồi giải nén **hanoiride-update-0.4.2.zip** vào document root hiện tại. Không import SQL, không sửa hoặc gửi API key. Gói không ghi đè config/database.php, config/deployment.php, storage hoặc settings trong database.
2. Đăng nhập → Bảng giá & mô phỏng V3 → Pricing Simulator (ô Journey JSON).
3. Dán nội dung file **journey-test.json** đi kèm và bấm **Kiểm tra route / công thức / tổng giá**. Đây là lời gọi Google thật, có thể tính phí; không tạo booking hoặc gửi tin. Chỉ cần chạy một lần để lấy lỗi.
4. Kết quả mới có **admin_diagnostic**: stage, http_status, response_format, content_type, google_status, reasons, message. Key thật được che trước khi xuất. Không có raw response body hoặc metadata credentials.
5. Gửi nội dung admin_diagnostic để xác định lỗi cụ thể. Không cần gửi key, config/database.php hoặc file runtime.

Chẩn đoán chỉ lưu trong session của admin có settings.manage và chỉ hiển thị ở simulator admin. API public không trả message/reasons chi tiết. JSON/HTML từ nhà cung cấp không được chèn trực tiếp vào HTML. Không bỏ giới hạn IP, không tắt kiểm tra TLS và không thay key tự động.

## Kiểm thử

11 kiểm tra riêng PASS: che key, bỏ metadata, giới hạn độ dài, nhận diện non-JSON, giữ HTTP/stage/reason, anonymous và tài khoản hạn chế không nhận chẩn đoán, admin được quyền nhận bản đã che. Không gọi Google thật trong test này.

Hosting chưa được cập nhật 0.4.2 trong lần bàn giao; chưa có lý do gốc sau triển khai. Giá VND/USD online vẫn chưa được xác nhận hoạt động.
