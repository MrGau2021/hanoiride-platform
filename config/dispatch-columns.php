<?php
return [
 'x24_media'=>['visibility'=>"VARCHAR(16) NOT NULL DEFAULT 'public'"],
 'x24_vehicles'=>['vehicle_code'=>'VARCHAR(40) NULL','license_plate'=>'VARCHAR(32) NULL','brand'=>"VARCHAR(120) NOT NULL DEFAULT ''",'model'=>"VARCHAR(120) NOT NULL DEFAULT ''",'manufacturing_year'=>'BIGINT NULL','color'=>"VARCHAR(80) NOT NULL DEFAULT ''",'seat_count'=>'BIGINT NULL','luggage_capacity'=>"VARCHAR(400) NOT NULL DEFAULT ''",'primary_image_id'=>'BIGINT NULL','status'=>"VARCHAR(32) NOT NULL DEFAULT 'inactive'",'default_driver_id'=>'BIGINT NULL','registration_expiry'=>'DATE NULL','inspection_expiry'=>'DATE NULL','insurance_expiry'=>'DATE NULL','internal_notes'=>'TEXT NULL','photo_verified'=>"TINYINT NOT NULL DEFAULT 0"],
 'x24_bookings'=>['trip_id'=>'BIGINT NULL','driver_id'=>'BIGINT NULL','vehicle_id'=>'BIGINT NULL','confirmed_at'=>'DATETIME NULL','confirmed_by'=>'BIGINT NULL','confirmed_price'=>'BIGINT NULL','confirmed_surcharge'=>'BIGINT NOT NULL DEFAULT 0','pickup_datetime'=>'DATETIME NULL','assignment_version'=>'BIGINT NOT NULL DEFAULT 0','notification_status'=>"VARCHAR(32) NOT NULL DEFAULT 'none'",'last_notification_at'=>'DATETIME NULL'],
 'x24_booking_history'=>['reason'=>"VARCHAR(600) NOT NULL DEFAULT ''",'note'=>'TEXT NULL'],
];
