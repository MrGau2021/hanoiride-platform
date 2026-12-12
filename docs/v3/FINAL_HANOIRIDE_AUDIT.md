# HanoiRide V3 / Admin audit — 10/12/2026

Release: **0.3.1-staging**. Đánh giá nội bộ, không phải chứng nhận độc lập. Chưa triển khai lên hosting của khách hàng.

## Kết luận

Đã sửa lỗi quản trị được tái hiện và kiểm thử trên môi trường PHP 8.4 + MariaDB 11.4 riêng. Gói update giữ database/config/uploads. Chưa đủ điều kiện công bố toàn bộ V3 hoàn thành hoặc production đã sẵn sàng chạy quảng cáo. Google API thật, dịch vụ thông báo và thanh toán thật chưa được thử.

## Các lỗi đã sửa

| Vấn đề | Kết quả |
|---|---|
| Đăng xuất từ Maps/pricing báo thao tác không hợp lệ | PASS — gửi POST có CSRF về bộ xử lý admin chung; đã thử trên browser và xác nhận API mất quyền sau logout |
| Lưu headline/ảnh ở admin nhưng trang chủ V3 không thay đổi | PASS — kết nối CMS vào V3; thử lưu headline và upload ảnh công khai, mở lại bằng guest |
| CTA và WhatsApp cấu hình không được V3 dùng | Đã nối CTA header và WhatsApp có cờ xác minh; không công bố số chưa xác minh |
| Thiếu flight, hành lý, yêu cầu đặc biệt, lượt về và giá snapshot ở chi tiết đơn | Đã bổ sung panel đọc dữ liệu đã lưu; không tự đánh dấu đã thanh toán |
| Booking V3 luôn ghi loại xe 7 chỗ, có thể chặn phân công sedan | Đã chọn giá trị tương thích theo category/số khách cho đơn mới; không viết lại đơn cũ |
| Ảnh xác nhận canvas còn thương hiệu cũ | Đã đổi nhãn thành HanoiRide |
| Không đủ quyền bị biến thành lỗi ứng dụng 503 | PASS — Maps, pricing, dispatch và welcome sign trả 403; tài khoản hạn chế đã thử 10 endpoint |
| Mobile chi tiết đơn tràn ngang vì quote ID dài | PASS — wrap/min-width; browser: scrollWidth giảm từ 459 xuống 375, bằng clientWidth 375 |
| Có thể chọn ảnh private cho nội dung public, gây ảnh hỏng với khách | PASS — từ chối ở validator công khai; không tự chuyển ảnh private thành public |
| Lưu metadata cho ID ảnh không tồn tại vẫn báo thành công | PASS — xác minh bản ghi trước cập nhật |
| Media API nhận phương thức không hỗ trợ | PASS — trả 405 |
| Refresh sau lưu Maps/pricing có thể lưu lại và tăng version | Đã dùng POST/redirect/GET; không áp dụng redirect cho kết quả simulator |
| Menu V3 tô sáng nhầm Trang chủ, bảng giá cũ dễ bị hiểu nhầm là giá V3 | Đã sửa active state và thêm chỉ dẫn tại các mục giá/loại xe cũ |
| Gửi thông tin tài xế chưa mang link location V3 và flight/hành lý | PASS — thêm link Maps, flight, hành lý, yêu cầu, lượt về; không thêm thông tin tài xế/xe vào nội dung gửi tài xế |

## Kiểm thử

| Hạng mục | Trạng thái / bằng chứng |
|---|---|
| PHP syntax | PASS — 74 file; JavaScript syntax: 10 file |
| Trang admin | PASS — 44 URL phản hồi 200, không có lỗi SQL/PHP hoặc error panel được dò |
| Admin qua HTTP thực | PASS — 16 kiểm tra: CSRF, multipart upload public/private, guest denial, file PHP giả ảnh, metadata, CMS/ảnh trang chủ, logout |
| Điều hành | PASS — 14 kiểm tra; 10 tài xế, 10 xe và 20 đơn synthetic trong DB riêng; phân công/xác nhận/giá, idempotency, trùng lịch, xe sai chủ, vượt sức chứa, tab cũ, đổi tài xế/xe và lịch sử |
| Bảng giá admin | PASS — 16 kiểm tra, lưu version/category/rate/payment, từ chối cấu hình lỗi và giữ cấu hình cũ |
| RBAC | PASS — tài khoản chỉ xem dashboard bị chặn 10 endpoint nhạy cảm |
| Handoff / token | PASS — 12 kiểm tra, đúng khách/flight/bags/maps, token ngẫu nhiên riêng, token đoán bị chặn, rotate thu hồi token cũ |
| Maps credential/config | PASS — 10 kiểm tra; key mã hóa, không lộ server key, để trống giữ key; không gọi API thật |
| Booking/pricing | MOCK TEST PASSED — 30 kiểm tra; không được hiểu là Google API đã hoạt động thật |
| Public/API HTTP | PASS — 45 kiểm tra |
| ZIP update | PASS — giải nén chính update ZIP; 53 bảng, cấu hình kết nối, runtime secret, API settings, upload sentinel và 20 file upload thực không đổi |
| Lưu / refresh cấu hình | PASS — HTTP thực trên Maps và pricing; lưu chuyển hướng, flash một lần, refresh không tăng phiên bản pricing |
| New install không cấu hình/import | **FAIL** — giải nén chính staging ZIP vào thư mục sạch, truy cập đầu trả 503 DB-CONFIG. Không chạy install, không import SQL, không sửa config. Production ZIP cùng SHA256/content với staging |
| Apache/LiteSpeed .htaccess và hosting AZDIGI thực | NOT TESTED — local dùng PHP CGI harness mô phỏng deny rules, không phải Apache |
| SMTP/Zalo/ZaChat/WhatsApp thực | LIVE API NOT TESTED — không gửi tin thật |
| Thanh toán | Chưa tích hợp; không nhận thẻ, không tạo giao dịch thật |
| Restore backup / đổi mật khẩu / mọi tổ hợp role / race đa tiến trình | NOT TESTED trong vòng V3 này |

Kết quả chi tiết tại `artifacts/v3/tests/`. Ảnh tại `artifacts/v3/round-1`, `round-2`, `round-3`, `final`. Không đưa fixture hoặc private session cookie vào ZIP.

## Visual refinement và performance

Vòng 1: đưa CTA tìm xe lên trước điểm dừng tùy chọn, giảm khoảng cách form desktop. Vòng 2: giữ draft hành trình/hành khách trong session, thêm xác nhận V3 thống nhất. Vòng 3: summary mobile đóng/mở, ẩn honeypot đúng cách, sửa tràn admin, tải font ổn định. Đã chụp ảnh sau thay đổi.

Lighthouse 13.7.0 đo thật trên local, mobile simulated, Google tắt/custom quote: home Performance 99 / Accessibility 100 / Best Practices 100 / SEO 63; search 100/100/100/63; checkout 99/100/100/63. CLS home trước sửa font 0.183, sau sửa 0. Không bảo đảm điểm hosting thật. SEO 63 do staging noindex có chủ đích. Lần đo này trước các chỉnh sửa CMS/admin cuối; không phải điểm đo mọi trang admin hoặc Google đã bật.

Đã yêu cầu 8 viewport nhưng công cụ trả innerWidth 1258 cho tất cả lần capture trang home. **NOT TESTED chính xác đủ 8 kích thước**; xem `viewport-geometry.json`, không suy diễn từ tên ảnh. Mobile admin được quan sát thực tế ở innerWidth390/clientWidth375. Không có console error trên trang chi tiết đơn tại lần kiểm tra.

## Phần V3 chưa hoàn thành / cần cấu hình

NEEDS CONFIGURATION: Google browser/server key + Map ID, rate/category/service area được doanh nghiệp xác minh, MySQL hosting, liên hệ chính thức và chính sách vận hành. Browser autocomplete/map picker/routes live chưa kiểm thử. Reverse geocoding chưa triển khai; pin luôn yêu cầu báo giá riêng.

Admin pricing hiện là JSON nâng cao + simulator JSON; chưa có đầy đủ editor theo dòng/tab, autocomplete simulator, nút connection test từng API hoặc dashboard usage. Chưa có zone fixed pricing, hourly/discount/holiday/tax engine đầy đủ, admin sửa map và tính lại giá có version, portal tài xế chuyên biệt. Giới hạn legacy 7 khách/10 kiện vẫn được giữ. Đây là phần còn thiếu, không được ghi là PASS.

## Điểm nội bộ (khả năng hiện có, không phải benchmark chứng nhận)

| Nhóm | /100 | Điểm còn thiếu |
|---|---:|---|
| Brand Identity | 79 | Chưa xác minh toàn bộ nội dung/ảnh vận hành thực |
| Visual Design | 80 | Chưa xác minh đủ 8 viewport và mọi trang phụ |
| Photography | 58 | Campaign minh họa, chưa có bộ ảnh đội xe thực được duyệt |
| Typography | 83 | CLS đã sửa; chưa đo mọi script/ngôn ngữ |
| User Experience | 74 | Admin pricing JSON còn khó cho người không kỹ thuật |
| Booking Conversion | 65 | Chưa có rates/inventory thật, chủ yếu custom quote |
| International Customer Experience | 73 | Có phone/flight; vận hành/meeting policies cần xác minh |
| Mobile Experience | 70 | Admin overflow sửa; đủ 8 viewport chưa chứng minh được |
| Performance | 86 | Lighthouse local tốt; chưa đo Google live/hosting |
| Security & Production Readiness | 63 | RBAC/token/CSRF kiểm tra; zero-install fail và hosting chưa kiểm chứng |

Không gọi phiên bản này “zero installation” hoặc “production launch approved”.
