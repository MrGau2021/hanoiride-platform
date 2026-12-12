# HanoiRide 0.4.1 — số khách, hành lý và đề xuất xe

## Chức năng

Các ô Adults, Children, Infants, Suitcases, Carry-on bags luôn hiển thị trên trang chủ/booking, không còn giấu trong phần thu gọn. Số khách gồm mọi người đi xe; số kiện là tổng vali và túi xách tay, theo xác nhận của chủ website.

| Nhóm | Khách tối đa | Tổng kiện hành lý |
|---|---:|---:|
| Sedan | 4 | 3 |
| SUV / MPV | 6 | 5 |
| Van | 15 | 10 |

Form cập nhật gợi ý sức chứa ngay khi nhập. Sau khi có route, server chỉ báo giá nhóm đủ cả số khách và hành lý, đưa giá thấp nhất lên đầu với nhãn Recommended. Khách vẫn được xem giá và chọn phương án trước khi gửi yêu cầu; website không tự phân công tài xế/xe vận hành hoặc hứa có xe sẵn. Nếu không có nhóm phù hợp thì yêu cầu báo giá riêng, không ép xuống xe nhỏ.

Ví dụ: 4 khách + 2 vali + 1 túi → Sedan; 4 khách + 3 vali + 1 túi → SUV/MPV; 6 khách + 6 kiện → Van nếu Van đang bật và database đã nâng cấp. Van bị tắt hoặc chưa có nâng cấp 15 khách thì không được tự đề xuất.

Hai nhóm Sedan/SUV và Van từ preset cũ tự đọc theo chế độ hành lý combined, không reset cấu hình hoặc giá. Nhóm xe tùy chỉnh khác giữ chế độ separate trừ khi cấu hình luggage_mode=combined. Giới hạn tổng kiện dùng trường suitcases; carry_on chỉ là giới hạn riêng khi mode=separate. Nhãn sức chứa công khai đã sửa để không còn ghi sai 0 túi xách tay cho mode combined.

Admin simulator có lựa chọn **Tự chọn nhóm phù hợp · giá thấp nhất** và nhập **Tổng kiện hành lý (vali + túi xách tay)**. Không gọi Google khi dùng mô phỏng số học.

Thay đường dẫn logo admin bằng file HanoiRide riêng để tránh dùng lại logo generic đã bị cache trên hosting. Không thay khóa Maps, tỷ giá, payment methods, dữ liệu hay ảnh upload.

## Cập nhật

Sao lưu, upload và giải nén **hanoiride-update-0.4.1.zip** vào document root hiện tại của quocte.noibainow.com. Không import SQL và không sửa config/database.php. Kiểm tra phiên bản 0.4.1-staging trên trang đăng nhập hoặc footer admin.

Không cần áp dụng lại preset để dùng hành lý tính chung. Nếu muốn nhận Van, hoàn tất nâng cấp 15 khách trong admin rồi bật category/rules Van hoặc áp dụng lại preset có xác nhận. Không tự động nâng cấp database production trong gói này.

## Kiểm thử

32 kiểm tra matching/booking/admin-auto-simulator PASS; 30 booking/pricing regression PASS; 38 tariff/capacity PASS; 18 currency/diagnostic checks PASS. Đây là test riêng dùng mock cho Google, không ghi fixture vào database production. Đã thử browser thay số lượng, tự đổi nhóm xe, lọc kết quả, chuyển checkout và giữ số lượng khi quay lại. Mobile quan sát thực tế innerWidth390/clientWidth375/scrollWidth375, không tràn ngang. Không có console error tại lần kiểm tra local.

## Lỗi đang chặn tính giá online

Đã thử trực tiếp quocte.noibainow.com bản 0.4.0: chọn Google Places thật cho Nội Bài và Lotte Mall West Lake Hanoi, ngày 15/12/2026 10:00, một khách/một vali. Browser Places hoạt động, nhưng cả lựa chọn VND và USD đều hiện Custom quote. Simulator route trả **PERMISSION_DENIED**. Browser/server key đều đã lưu, enabled/routes/picker đều bật. Không đổi settings, không tạo booking, không gửi tin thật.

Chưa thể kết luận lời gọi bị chặn ở Places Details hay Routes trên bản 0.4.0 vì chưa có stage. Bản 0.4.1 bổ sung routing_stage (PLACES/ROUTES) và mã an toàn KEY_REFERRER_BLOCKED / KEY_IP_BLOCKED / KEY_API_BLOCKED; không trả raw error hoặc key ra public.

Trong Google Cloud, kiểm tra **Server API key**:

1. API restrictions cho phép Places API (New) và Routes API; cả hai dịch vụ đã được bật trong đúng project.
2. Application restrictions dùng IP addresses của PHP outbound trên AZDIGI, không dùng Websites/HTTP referrers cho server key.
3. Xác nhận đúng IP outbound cố định với hosting; giữ giới hạn API/IP phù hợp. Không gửi key vào chat.
4. Sau chỉnh cấu hình, chạy lại Pricing Simulator theo tuyến thật. Cần routing_status=OK và giá cụ thể trước khi công bố luồng tính giá online đã hoạt động.

USD là quy đổi hiển thị theo tỷ giá cấu hình, thanh toán vẫn VND. Test số học ở tỷ giá 26.000: 400.000đ → US$15.38, 450.000đ → US$17.31, 545.000đ → US$20.96. Đây chưa phải PASS giá online khi Google backend còn bị từ chối.

Tài liệu Google: https://developers.google.com/maps/api-security-best-practices và https://developers.google.com/maps/documentation/places/web-service/get-api-key.

NOT TESTED: route/pricing thật sau khi sửa Google Cloud, checkout/booking thật của khách trên 0.4.1 (chưa upload), payment/provider thật. Full package cài mới vẫn cần MySQL/config/import; không phải zero-install.
