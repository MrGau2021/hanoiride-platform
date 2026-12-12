# Cấu hình Google Maps V3

Trạng thái: IMPLEMENTED — NEEDS CONFIGURATION. LIVE API NOT TESTED.

Trong Google Cloud của doanh nghiệp, tạo hai key riêng: browser key giới hạn HTTP referrer đúng domain, server key giới hạn API và IP outbound nếu hosting hỗ trợ. Cấp Maps JavaScript API/Places API (New) cho browser; Places API (New)/Routes API cho server. Dùng Map ID hợp lệ cho Advanced Marker. Kiểm tra billing/quota tại Google Cloud; ứng dụng không bật billing thay bạn.

Admin → Google Maps V3: nhập key và Map ID, lưu trước khi bật các checkbox cần thiết. Key để trống giữ key cũ; checkbox Xóa mới xóa. Save không gọi Google. Cấu hình vùng phục vụ `areas` và tích đã xác minh sau khi doanh nghiệp xác nhận. Các hộp gồm south/north/west/east, nằm trong Việt Nam. Tìm thấy địa chỉ không đồng nghĩa được phục vụ.

Sau cấu hình, tự kiểm thử Places (New), map pin, road route và giá bằng dữ liệu được phép. Simulator khi Maps bật có thể gọi API tính phí. Không gửi key trong chat, screenshot hoặc file công khai.

Tài liệu chính thức: [Autocomplete New](https://developers.google.com/maps/documentation/javascript/place-autocomplete-new), [Routes](https://developers.google.com/maps/documentation/routes/compute_route_directions), [Places policies](https://developers.google.com/maps/documentation/places/web-service/policies), [Routes policies](https://developers.google.com/maps/documentation/routes/policies).
