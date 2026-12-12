# Bảo mật và kiểm soát chi phí V3

Server key mã hóa trong settings; public config không trả server key. Browser key phải hiện trong browser để SDK hoạt động, vì vậy bắt buộc giới hạn ở Google Cloud. Không nhập server key vào browser key. URL provider cố định HTTPS, TLS verified, không follow redirect; có timeout và giới hạn payload. Không cung cấp proxy URL tùy ý.

POST booking/config/media/dispatch dùng CSRF và quyền theo chức năng. Upload chỉ nhận ảnh được giải mã và kiểm tra nội dung; từ chối tên đuôi executable kép. Ảnh private cần session admin được phép hoặc secure trip URL hợp lệ. Nội dung CMS là escaped text. Không đưa session cookie, password, runtime secret vào báo cáo công khai.

Maps JS được tải khi cần; widget Autocomplete New quản lý session token theo SDK. Rate limit backend theo IP/ngày là lớp bổ sung, không chặn hết bill phát sinh từ browser SDK. Đặt budget alert/quota và API/referrer restrictions ở Google Cloud. Save settings không gọi API. Không tự bật cron gửi tin, không kích hoạt thông báo hoặc thanh toán thật.

NOT TESTED: Apache/LiteSpeed thực thi .htaccess, upload execution trên hosting thật, cache/CDN, backup restore đầy đủ, tấn công đồng thời đa tiến trình và provider live. Cần kiểm thử staging trên hosting trước khi launch.
