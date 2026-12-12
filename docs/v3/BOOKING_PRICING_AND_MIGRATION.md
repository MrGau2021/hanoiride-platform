# Booking, pricing và dữ liệu

MySQL/MariaDB được giữ theo lựa chọn của chủ website. Schema vẫn 6. Không sửa checksum của migration, không import database mới vào site đang có đơn. Settings V3 lưu bổ sung trong x24_settings. Quote được mã hóa, gắn session/journey/version, hết hạn 15 phút; frontend không quyết định tổng tiền. Gửi lặp cùng quote trả lại cùng đơn. Booking pending/unpaid, không có thành công thanh toán giả.

Pricing admin: vehicles là danh sách id, name, passengers, suitcases, carry_on, features, image, enabled, verified. Rule gồm id, vehicle, type fixed/distance, base, minimum, included_meters, per_km, priority, enabled, verified. Fixed cần hai Place ID chính xác. Surcharges gồm id/name/amount hoặc basis_points, hours tùy chọn, enabled. Trùng id chỉ tính một lần. Tiền VND dùng số nguyên; 100 basis_points = 1%. USD là display conversion snapshot, settlement VND. Không có giá hoặc xe giả được bật mặc định.

Lượt về, điểm dừng, thiếu route, ngoài vùng hoặc map pin chưa xác minh quốc gia đều đi custom quote. Không được hiểu báo giá là còn xe. Đổi rules/config khiến quote cũ cần xem lại. Admin điều hành chốt giá riêng, có lịch sử và kiểm tra lịch/sức chứa.

Không lưu polyline/distance/response Places làm dữ liệu lâu dài; giữ Place ID và dữ liệu khách nhập độc lập. Không dùng localStorage cho passenger draft. Draft session 30 phút, không tự đánh dấu đồng ý. Link Maps không có tên/email/phone khách. Secure trip token ngẫu nhiên 256-bit, có expiry/rotate/revoke.

Cài mới MySQL vẫn cần database/user/quyền/import SQL và config kết nối. Kiểm thử ZIP sạch không cấu hình trả DB-CONFIG; chưa có zero-install MySQL. Không đổi sang SQLite hoặc reset dữ liệu để che giới hạn này.
