<?php
$signature="\n\nHotline: {{hotline}}\nWebsite: {{website_url}}";
$summary="Mã đặt xe: {{booking_code}}\nNgày đi: {{pickup_date}}\nGiờ đón: {{pickup_time}}\nĐiểm đón: {{pickup_address}}\nĐiểm trả: {{dropoff_address}}\nSố khách: {{passenger_count}}\nDịch vụ: {{service_type}}\nTổng tiền: {{total_price}}";
$vehicle="THÔNG TIN PHƯƠNG TIỆN\nDòng xe: {{vehicle_brand}} {{vehicle_model}}\nMàu xe: {{vehicle_color}}\nBiển số: {{vehicle_plate}}";
$driver="THÔNG TIN TÀI XẾ\nTài xế: {{driver_name}}\nĐiện thoại: {{driver_phone}}";
$link="Xem chi tiết chuyến đi và hình ảnh phương tiện:\n{{trip_detail_url}}";
$confirmation="{{brand_name}} – XÁC NHẬN ĐẶT XE\n\nXin chào {{customer_name}},\n\nNhà xe xin xác nhận thông tin chuyến đi của quý khách:\n\nTHÔNG TIN CHUYẾN ĐI\n$summary\n\n$vehicle\n\n$driver\n\n$link\n\nQuý khách vui lòng giữ điện thoại để tài xế thuận tiện liên hệ trước giờ đón. Cảm ơn quý khách đã lựa chọn {{brand_name}}!$signature";
$update="{{brand_name}} – CẬP NHẬT CHUYẾN ĐI\n\nXin chào {{customer_name}},\nThông tin chuyến {{booking_code}} đã được cập nhật.\n\n$summary\n\n$vehicle\n\n$driver\n\n$link\n\nMong quý khách thông cảm về sự thay đổi.$signature";
return [
 'request_received'=>['Tiếp nhận yêu cầu đặt xe',"{{brand_name}} – ĐÃ TIẾP NHẬN YÊU CẦU\n\nXin chào {{customer_name}},\nNhà xe đã nhận yêu cầu {{booking_code}}. Chuyến đi đang chờ nhân viên xác nhận; chưa phải cam kết tiếp nhận chuyến.\nNgày đi: {{pickup_date}}\nGiờ đề nghị: {{pickup_time}}\nĐiểm đón: {{pickup_address}}\nĐiểm trả: {{dropoff_address}}$signature"],
 'confirmation'=>['Xác nhận đặt xe',$confirmation],
 'driver_info'=>['Thông tin tài xế',"{{brand_name}} – TÀI XẾ CHUYẾN {{booking_code}}\n\nXin chào {{customer_name}},\n\n$driver\n\n$link$signature"],
 'vehicle_info'=>['Thông tin phương tiện',"{{brand_name}} – PHƯƠNG TIỆN CHUYẾN {{booking_code}}\n\nXin chào {{customer_name}},\n\n$vehicle\n\n$link$signature"],
 'driver_changed'=>['Thay đổi tài xế',$update],
 'vehicle_changed'=>['Thay đổi phương tiện',$update],
 'pickup_changed'=>['Thay đổi giờ đón',$update],
 'reminder'=>['Nhắc lịch trước chuyến đi',"{{brand_name}} – NHẮC LỊCH CHUYẾN ĐI\n\nXin chào {{customer_name}},\n\n$summary\n\n$vehicle\n\n$driver\n\n$link\n\nVui lòng giữ điện thoại để thuận tiện liên hệ.$signature"],
 'driver_en_route'=>['Tài xế đang đến',"{{brand_name}} – TÀI XẾ ĐANG ĐẾN\n\nXin chào {{customer_name}},\nTài xế của chuyến {{booking_code}} đang đến điểm đón.\n\n$driver\n\n$vehicle\n\n$link$signature"],
 'driver_arrived'=>['Tài xế đã đến',"{{brand_name}} – TÀI XẾ ĐÃ ĐẾN\n\nXin chào {{customer_name}},\nTài xế chuyến {{booking_code}} đã đến điểm đón: {{pickup_address}}.\n\n$driver\n\n$vehicle\n\n$link$signature"],
 'cancellation'=>['Hủy chuyến',"{{brand_name}} – THÔNG BÁO HỦY CHUYẾN\n\nXin chào {{customer_name}},\nChuyến {{booking_code}} ngày {{pickup_date}}, giờ {{pickup_time}} đã được hủy. Vui lòng liên hệ nhà xe nếu cần hỗ trợ.$signature"],
 'completed'=>['Hoàn thành chuyến',"{{brand_name}} – HOÀN THÀNH CHUYẾN ĐI\n\nXin chào {{customer_name}},\nChuyến {{booking_code}} đã hoàn thành. Cảm ơn quý khách đã lựa chọn {{brand_name}}!$signature"],
];
