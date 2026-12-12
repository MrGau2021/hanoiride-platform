# Cập nhật admin HanoiRide 0.3.1

1. Sao lưu database và toàn bộ thư mục website hiện tại.
2. Với site HanoiRide đang hoạt động, dùng **hanoiride-update.zip**. Upload và giải nén trực tiếp tại document root đang chứa `index.php` của `quocte.noibainow.com`; không giải nén vào thư mục con mới.
3. Không import SQL lại và không thay `config/database.php`, `config/deployment.php`, `storage/`. Gói update không chứa các đường dẫn này.
4. Xóa cache LiteSpeed/CDN nếu có; mở cửa sổ riêng tư, đăng nhập lại admin. Footer cần hiện **0.3.1-staging**.
5. Tài xế: menu **Tài xế**. Xe: **Phương tiện vận hành**. Đặt `Tài xế mặc định` trong xe hoặc liên kết bằng nhập nhanh tin nhắn; khi phân công chỉ hiện xe đã liên kết.
6. Đơn: **Đơn & xác nhận**, bấm mã đơn, dùng **Phân công & xác nhận đơn**. Nhập giá chốt, kiểm tra giờ/lịch rồi xác nhận. Không tự gửi API khi chưa xác minh người nhận và cấu hình.
7. Maps: **Google Maps V3**. Giá website V3: **Bảng giá & mô phỏng V3**. Bảng giá tuyến cũ không điều khiển engine V3.
8. Nội dung/ảnh hero/CTA/WhatsApp: **Trang chủ & giao diện**. Ảnh công khai phải là ảnh public; ảnh tài xế/xe riêng tư không được dùng làm ảnh công khai.

Nếu footer chưa đổi: kiểm tra đúng document root và file `config/release.json`, không import hoặc reset database để sửa cache. Chưa tự động cập nhật lên hosting; bạn cần tải gói update lên.

Gói staging/production là full package dành cho triển khai mới có cấu hình MySQL. Production hiện giữ noindex và chặn tính năng chưa duyệt giống staging; không phải gói đã được duyệt launch. Không ghi đè full package lên site có cấu hình/dữ liệu.
