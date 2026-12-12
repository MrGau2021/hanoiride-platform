# HanoiRide 0.4.0 — bảng giá sân bay, km vượt và tùy chọn

Giá trọn xe, một chiều, bao gồm phí sân bay và cầu đường:

| Nhóm | Khách / vali | Nội Bài → điểm trả | Điểm đón → Nội Bài |
|---|---|---:|---:|
| Sedan | 4 / 3 | 400.000đ | 350.000đ |
| SUV / MPV | 6 / 5 | 450.000đ | 400.000đ |
| Van | 15 / 10 | 600.000đ | 550.000đ |

Giá cơ bản gồm 29 km đầu. Phần vượt: 15.000đ/km, có thể sửa trong admin. Tính theo mét, làm tròn lên đến đồng; không làm tròn lên nguyên km. 29 km: không thêm phí; 29,5 km: +7.500đ; 30 km: +15.000đ. Giữ giới hạn quãng đường tối đa và vùng hạn chế đã cấu hình ở Maps.

Phụ phí cộng dồn, hiện từng dòng:

- Giờ đón tại Việt Nam 00:00 đến trước 05:00: +50.000đ/chuyến.
- Biển tên đón tại sảnh: tùy chọn +50.000đ/chuyến, chỉ chiều đón từ sân bay.
- Nước lọc: tùy chọn +10.000đ × tổng số khách (người lớn + trẻ em + em bé), cả hai chiều.
- Ví dụ Sedan 3 khách, 30 km, đón 01:00, có biển tên và nước: 400.000 + 15.000 + 50.000 + 50.000 + 30.000 = **545.000đ**.

## Cài đặt trên hosting đang hoạt động

1. Sao lưu website/database hiện tại. Upload và giải nén **hanoiride-update.zip** vào document root của quocte.noibainow.com. Không import SQL và không thay config/database.php. Footer admin cần hiện **0.4.0-staging**.
2. Admin → **Bảng giá & mô phỏng V3**. Nếu chưa hỗ trợ 15 khách, tích đồng ý backup và bấm **Nâng cấp hỗ trợ Van 15 khách**. Thao tác tạo snapshot riêng tư, nới hai CHECK của bảng booking; không reset đơn. User MySQL cần ALTER. Chưa nâng cấp: Van không được bật.
3. Trong **Bảng giá Nội Bài — 29 km đầu + km vượt**, nhập Google Place ID thực của Nội Bài / T1 / T2. Lấy tại công cụ [Place ID của Google](https://developers.google.com/maps/documentation/places/web-service/place-id). Mỗi dòng một ID đã kiểm tra đúng địa điểm. Không nhập URL hoặc ID toàn thành phố. ID kiểm thử không được đưa vào hosting.
4. Để giá/km vượt là 15000, tích xác nhận rồi bấm **Áp dụng bảng giá sân bay**. Nút này thay nhóm xe/rules V3 bằng bảng đã duyệt, giữ API key, cấu hình Maps, tỷ giá và payment methods. Lưu một bản pricing trước đó trong settings; vẫn cần backup của bạn trước thay đổi.
5. Sau này chỉ đổi giá/km tại **Điều chỉnh đơn giá km vượt → Lưu đơn giá km vượt**. Không cần áp dụng lại preset; giữ giá cơ bản, ảnh và phụ phí. Thay đổi làm quote cũ phải xem lại.
6. Dùng **Mô phỏng số học bảng giá sân bay**: Sedan, chiều đón, 30000 mét, giờ 1, 3 khách, tích biển tên/nước → 545.000 VND. Mô phỏng này không gọi Google, không tạo đơn, không gửi tin.
7. Kiểm tra booking thật: chọn địa điểm bằng Google Places (không chỉ gõ chữ), đúng Place ID sân bay đã cấu hình; chọn ngày giờ tương lai và đủ thời gian đặt trước. Xem từng dòng giá, tạo đơn test và mở lại admin. Google live trên hosting chưa được kiểm thử trong bản bàn giao.

Khách không chọn nước/biển tên thì không thu hai khoản này. Chọn thêm tùy chọn phải tìm lại giá, không được sửa tổng ở frontend. Đơn lưu lựa chọn, giá snapshot và nội dung gửi tài xế; chưa tự gửi thông báo hay thu tiền.

Chưa xác nhận sức chứa hành lý xách tay. Preset đặt carry_on=0 để tránh hứa sức chứa chưa được duyệt; có thể chỉnh số thực tế trong JSON nhóm xe sau khi xác minh. Khứ hồi, thêm điểm dừng, địa chỉ nhập tay/pin chưa xác minh hoặc không có route Google vẫn cần báo giá riêng.

## Bằng chứng và giới hạn

38 kiểm tra pricing/capacity PASS trong DB MariaDB riêng; browser mô phỏng hiện đúng 545.000đ và không có console error tại lần kiểm tra. Có booking 15 khách thực trong DB test; backend bỏ qua giá và lựa chọn tùy chọn giả gửi từ frontend. Migration giữ nguyên mọi dòng booking trước nâng cấp và có ZIP backup kiểm SHA256.

NOT TESTED: migration trên MySQL 8 thật/AZDIGI, restore snapshot hoàn chỉnh, API Google live và gửi thông báo thật. Không thay API key hoặc triển khai hosting trong lần làm việc này. Gói full vẫn cần MySQL/import/config khi cài mới; không phải zero-install.
