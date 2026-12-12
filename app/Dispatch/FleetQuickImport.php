<?php
function d5_fleet_quick_access(array $actor): void {d5_permission($actor,'drivers.manage');d5_permission($actor,'vehicles.manage');}
function d5_fleet_label(string $label): string {
    $label=mb_strtolower($label);foreach(['a'=>'[àáạảãâầấậẩẫăằắặẳẵ]','e'=>'[èéẹẻẽêềếệểễ]','i'=>'[ìíịỉĩ]','o'=>'[òóọỏõôồốộổỗơờớợởỡ]','u'=>'[ùúụủũưừứựửữ]','y'=>'[ỳýỵỷỹ]','d'=>'[đ]'] as $to=>$pattern)$label=preg_replace('/'.$pattern.'/u',$to,$label);return trim(preg_replace('/[^a-z0-9]+/u',' ',$label));
}
function d5_fleet_parse(string $message): array {
    if(mb_strlen($message)>6000||trim($message)==='')throw new InvalidArgumentException('Dán một tin nhắn tài xế và xe, tối đa 6000 ký tự.');
    $map=['drive'=>'name','driver'=>'name','tai xe'=>'name','lai xe'=>'name','phone'=>'phone','phone number'=>'phone','dien thoai'=>'phone','sdt'=>'phone','car type'=>'car','loai xe'=>'car','dong xe'=>'car','number car'=>'plate','numbercar'=>'plate','bien so'=>'plate','license plate'=>'plate','colour'=>'color','color'=>'color','mau'=>'color','mau xe'=>'color','zalo'=>'zalo'];$values=[];
    $message=str_replace(["\u{00a0}",'：'],[' ',':'],$message);
    foreach(preg_split('/\R/u',$message) as $line){$line=trim($line);if($line==='')continue;if(!preg_match('/^([^:]+):\s*(.+)$/u',$line,$m))throw new InvalidArgumentException('Dòng chưa đúng mẫu nhãn: giá trị.');$label=d5_fleet_label($m[1]);if(!isset($map[$label]))throw new InvalidArgumentException('Nhãn chưa hỗ trợ: '.$label.'. Dùng Drive, Phone, Car type, Number Car, Colour.');$key=$map[$label];if(isset($values[$key]))throw new InvalidArgumentException('Tin có nhãn trùng: '.$label.'. Chỉ dán một tài xế và một xe.');$value=trim($m[2]);if(preg_match('/[<>\x00-\x1f]/u',$value))throw new InvalidArgumentException('Nội dung có ký tự chưa hợp lệ.');$values[$key]=$value;}
    foreach(['name','phone','car','plate','color'] as $key)if(empty($values[$key]))throw new InvalidArgumentException('Tin nhắn thiếu thông tin. Cần đủ Drive, Phone, Car type (7c), Number Car, Colour.');
    if(!preg_match('/\(\s*([0-9]{1,2})\s*(?:c|chỗ|cho|seats?)\s*\)\s*$/iu',$values['car'],$m))throw new InvalidArgumentException('Car type cần có số ghế, ví dụ Hyundai Stargazer (7c).');$seats=d5_int($m[1],2,50);$car=trim(preg_replace('/\(\s*[0-9]{1,2}\s*(?:c|chỗ|cho|seats?)\s*\)\s*$/iu','',$values['car']));
    $brand=null;$model=null;foreach(['Mercedes-Benz','Mercedes Benz','Land Rover','Hyundai','Mitsubishi','Volkswagen','Chevrolet','Toyota','VinFast','Peugeot','Suzuki','Nissan','Honda','Isuzu','Mazda','Subaru','Lexus','Skoda','Volvo','Ford','Kia','BMW','Audi','BYD','MG'] as $known){if(mb_strtolower(mb_substr($car,0,mb_strlen($known)+1))===mb_strtolower($known.' ')){$brand=$known;$model=trim(mb_substr($car,mb_strlen($known)));break;}}
    if(!$brand){$parts=preg_split('/\s+/u',$car,2);if(count($parts)!==2)throw new InvalidArgumentException('Nhập đủ hãng và dòng xe, ví dụ Hyundai Stargazer (7c).');[$brand,$model]=$parts;}
    $plate=mb_strtoupper(preg_replace('/[\s.\-]/u','',$values['plate']));if(!preg_match('/^[0-9A-Z]{5,12}$/',$plate))throw new InvalidArgumentException('Biển số chưa hợp lệ sau khi bỏ khoảng trắng, dấu gạch và dấu chấm.');
    return ['full_name'=>input_text(['name'=>$values['name']],'name',2,120),'phone'=>d5_phone($values['phone']),'zalo_phone'=>isset($values['zalo'])?d5_phone($values['zalo']):null,'brand'=>input_text(['brand'=>$brand],'brand',1,120),'model'=>input_text(['model'=>$model],'model',1,120),'seat_count'=>$seats,'passenger_capacity'=>$seats-1,'license_plate'=>$plate,'color'=>input_text(['color'=>$values['color']],'color',1,80)];
}
function d5_fleet_existing(array $data,bool $lock=false): array {
    $drivers=sql('SELECT * FROM x24_drivers WHERE phone=?'.($lock?' FOR UPDATE':''),[$data['phone']])->fetchAll();if(count($drivers)>1)throw new DispatchConflict('Có nhiều hồ sơ cùng số điện thoại. Đối chiếu hồ sơ trước khi nhập nhanh.');$driver=$drivers[0]??null;$vehicle=sql('SELECT * FROM x24_vehicles WHERE license_plate=?'.($lock?' FOR UPDATE':''),[$data['license_plate']])->fetch()?:null;if(($driver&&!empty($driver['deleted_at']))||($vehicle&&!empty($vehicle['deleted_at'])))throw new DispatchConflict('Hồ sơ số điện thoại hoặc biển số này đang bị ẩn/xóa. Kiểm tra phục hồi hồ sơ trước.');return ['driver'=>$driver,'vehicle'=>$vehicle];
}
function d5_fleet_preview(array $actor,array $input): array {
    d5_fleet_quick_access($actor);$data=d5_fleet_parse(input_text($input,'fleet_message',1,6000));$existing=d5_fleet_existing($data);$key=bin2hex(random_bytes(20));$snapshot=['data'=>$data,'existing'=>$existing,'created_at'=>time()];
    $previews=$_SESSION['fleet_quick_previews']??[];foreach($previews as $k=>$v)if(($v['created_at']??0)<time()-900)unset($previews[$k]);$previews[$key]=$snapshot;$_SESSION['fleet_quick_previews']=array_slice($previews,-8,null,true);
    return ['preview_key'=>$key,'booking_url'=>d5_url(($input['return_tab']??'drivers')==='vehicles'?'vehicles':'drivers',['quick_preview'=>$key]),'message'=>'Đã nhận diện tin nhắn. Đối chiếu thông tin rồi bấm Lưu tài xế & xe.'];
}
function d5_fleet_import(array $actor,array $input): array {
    d5_fleet_quick_access($actor);$key=(string)($input['preview_key']??'');$preview=$_SESSION['fleet_quick_previews'][$key]??null;if(!$preview||$preview['created_at']<time()-900)throw new InvalidArgumentException('Bản xem trước đã hết hạn. Dán lại tin nhắn để nhận diện.');if(empty($input['fleet_confirmed']))throw new InvalidArgumentException('Cần đối chiếu và xác nhận thông tin trước khi cập nhật hồ sơ.');
    return d5_tx($actor,$input,function()use($actor,$input,$preview){
        $data=$preview['data'];$now=d5_fleet_existing($data,true);if($now!==$preview['existing'])throw new DispatchConflict('Hồ sơ đã thay đổi sau khi nhận diện. Dán lại tin nhắn và xem trước bản mới.');$driver=$now['driver'];$vehicle=$now['vehicle'];$driverId=(int)($driver['id']??0);$vehicleId=(int)($vehicle['id']??0);
        $capacity=$vehicle&&(int)$vehicle['seat_count']===$data['seat_count']?min(max(1,(int)$vehicle['passenger_capacity']),$data['passenger_capacity']):$data['passenger_capacity'];
        if($vehicle){$booked=(int)sql("SELECT COALESCE(MAX(n),0) FROM (SELECT SUM(b.passengers) n FROM x24_trips t JOIN x24_trip_bookings tb ON tb.trip_id=t.id JOIN x24_bookings b ON b.id=tb.booking_id WHERE t.vehicle_id=? AND tb.active=1 AND b.status NOT IN('completed','cancelled','no_show') GROUP BY t.id) q",[$vehicleId])->fetchColumn();if($booked>$capacity)throw new DispatchConflict('Xe đang có chuyến vượt sức chứa mới. Không cập nhật số ghế.');}
        $driverData=['full_name'=>$data['full_name'],'display_name'=>$data['full_name'],'phone'=>$data['phone']];if($data['zalo_phone']!==null)$driverData['zalo_phone']=$data['zalo_phone'];elseif(!empty($input['phone_is_zalo']))$driverData['zalo_phone']=$data['phone'];
        if(!$driver)$driverData+=['driver_code'=>'TX-'.strtoupper(bin2hex(random_bytes(5))),'status'=>'ready'];$driverId=d5_write('x24_drivers',$driverData,$driverId);
        $carData=['name'=>$data['brand'].' '.$data['model'],'brand'=>$data['brand'],'model'=>$data['model'],'license_plate'=>$data['license_plate'],'color'=>$data['color'],'seat_count'=>$data['seat_count'],'passenger_capacity'=>$capacity];
        if(!$vehicle){$type=sql('SELECT id FROM x24_vehicle_types WHERE seats=? AND deleted_at IS NULL ORDER BY id LIMIT 1',[$data['seat_count']])->fetchColumn();$carData+=['vehicle_code'=>'XE-'.strtoupper(bin2hex(random_bytes(5))),'status'=>'ready','primary_image_id'=>null,'photo_verified'=>0,'type_id'=>$type?:null];}
        if(!empty($input['link_default']))$carData['default_driver_id']=$driverId;$vehicleId=d5_write('x24_vehicles',$carData,$vehicleId);if(!empty($input['link_default']))d5_write('x24_drivers',['default_vehicle_id'=>$vehicleId],$driverId);
        $reason=input_text($input,'reason',0,600)?:'Cập nhật từ tin nhắn đã được điều hành đối chiếu';
        if($driver&&array_intersect_key($driver,array_flip(array_keys($driverData)))!=$driverData)d5_touch_resource_bookings('driver_id',$driverId,$reason,$actor);
        $tripFields=array_intersect_key($carData,array_flip(['brand','model','license_plate','color','seat_count','passenger_capacity']));if($vehicle&&array_intersect_key($vehicle,array_flip(array_keys($tripFields)))!=$tripFields)d5_touch_resource_bookings('vehicle_id',$vehicleId,$reason,$actor);
        audit('fleet_message_import',$driverId.':'.$vehicleId);return ['driver_id'=>$driverId,'vehicle_id'=>$vehicleId,'booking_url'=>d5_url('vehicles',['view'=>$vehicleId]),'message'=>'Đã lưu tài xế và phương tiện từ tin nhắn. Ảnh xe có thể bổ sung sau.'];
    });
}
function d5_fleet_quick_panel(array $actor,string $tab): void {
    if(!can('drivers.manage',$actor)||!can('vehicles.manage',$actor))return;
    echo '<section class="form-card"><h2>Nhập nhanh tài xế & xe từ tin nhắn</h2><p>Dán một tin theo mẫu. Website nhận diện, đối chiếu theo số điện thoại tài xế và biển số xe, cho xem trước rồi mới lưu. Ảnh xe cập nhật sau.</p><form method="post">';d5_form_fields('d5_fleet_parse',['return_tab'=>$tab]);$sample="👨‍✈️ Drive: Mr. Thắng\n☎️ Phone: 0986116868\n🚘 Car type: Hyundai Stargazer (7c)\n🚖 Number Car: 30K - 222.54\n🌈 Colour: Trắng";echo '<label>Tin nhắn tài xế và xe<textarea name="fleet_message" rows="6" required placeholder="'.e($sample).'"></textarea></label>';echo '<button class="button accent">Nhận diện & xem trước</button></form>';
    $key=(string)($_GET['quick_preview']??'');$p=$_SESSION['fleet_quick_previews'][$key]??null;
    if($p&&$p['created_at']>=time()-900){$d=$p['data'];$existingCar=$p['existing']['vehicle'];$previewCapacity=$existingCar&&(int)$existingCar['seat_count']===$d['seat_count']?min(max(1,(int)$existingCar['passenger_capacity']),$d['passenger_capacity']):$d['passenger_capacity'];echo '<section class="fleet-import-preview"><h3>Đối chiếu trước khi lưu</h3><dl class="detail-grid">';foreach(['Tài xế'=>$d['full_name'],'Điện thoại'=>$d['phone'],'Hãng / dòng xe'=>$d['brand'].' '.$d['model'],'Biển số chuẩn hóa'=>$d['license_plate'],'Màu'=>$d['color'],'Số ghế'=>$d['seat_count'].' gồm tài xế · bán tối đa '.$previewCapacity.' ghế khách','Hồ sơ tài xế'=>$p['existing']['driver']?'Cập nhật hồ sơ có cùng số điện thoại':'Tạo hồ sơ mới','Hồ sơ xe'=>$p['existing']['vehicle']?'Cập nhật xe có cùng biển số':'Tạo xe mới, bổ sung ảnh sau'] as $label=>$value)echo '<div><dt>'.e($label).'</dt><dd>'.e($value).'</dd></div>';echo '</dl><form method="post">';d5_form_fields('d5_fleet_import',['preview_key'=>$key]);d5_checkbox('fleet_confirmed','Tôi đã kiểm tra đúng thông tin tài xế, số điện thoại, biển số và số ghế');if($d['zalo_phone']===null)d5_checkbox('phone_is_zalo','Số Phone trên cũng là số Zalo của tài xế (chỉ tích khi đã xác minh)');d5_checkbox('link_default','Đặt xe và tài xế này làm lựa chọn mặc định cho nhau',true);d5_field('reason','Lý do cập nhật hồ sơ đang dùng (nếu cần)','','textarea');echo '<button class="button accent">Lưu tài xế & xe</button></form></section>';}
    echo '</section>';
}
function d5_searchable_driver_select(string $name,string $label,array $options,mixed $selected=''): void {
    static $count=0;$id='d5-driver-results-'.(++$count);
    echo '<div class="d5-driver-picker"><label>Tìm '.e(mb_strtolower($label)).' theo tên hoặc SĐT<input type="search" maxlength="190" autocomplete="off" placeholder="Nhập tên hoặc số điện thoại" data-d5-driver-search="'.e($name).'" aria-controls="'.e($id).'"></label><small data-d5-driver-count role="status" aria-live="polite">Gõ để tìm rồi bấm chọn một kết quả bên dưới.</small><div id="'.e($id).'" class="d5-driver-results" data-d5-driver-results hidden></div>';d5_select($name,$label,$options,$selected);echo '</div>';
}
function d5_booking_driver_defaults(?array $booking=null): void {
    $drivers=sql('SELECT id,default_vehicle_id FROM x24_drivers WHERE deleted_at IS NULL')->fetchAll();$cars=sql("SELECT id,license_plate,brand,model,default_driver_id FROM x24_vehicles WHERE deleted_at IS NULL AND license_plate IS NOT NULL AND status IN('ready','assigned') ORDER BY license_plate")->fetchAll();$vehicles=[];$allowed=[];$defaults=[];
    foreach($cars as $v){$vehicles[$v['id']]=['label'=>$v['license_plate'].' · '.$v['brand'].' '.$v['model']];if($v['default_driver_id'])$allowed[$v['default_driver_id']][]=(string)$v['id'];}
    foreach($drivers as $d)foreach($cars as $v)if((int)$d['default_vehicle_id']===(int)$v['id']&&(!$v['default_driver_id']||(int)$v['default_driver_id']===(int)$d['id'])){$allowed[$d['id']][]=(string)$v['id'];$defaults[$d['id']]=(string)$v['id'];}
    if($booking&&!empty($booking['driver_id'])&&!empty($booking['vehicle_id'])){$id=(int)$booking['vehicle_id'];if(!isset($vehicles[$id])){$v=sql('SELECT license_plate,brand,model FROM x24_vehicles WHERE id=? AND deleted_at IS NULL',[$id])->fetch();if($v)$vehicles[$id]=['label'=>$v['license_plate'].' · '.$v['brand'].' '.$v['model'].' · Đang phân công'];}if(isset($vehicles[$id]))$allowed[$booking['driver_id']][]=(string)$id;}
    foreach($allowed as &$ids)$ids=array_values(array_unique($ids));unset($ids);$flags=JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT;
    echo '<script type="application/json" data-d5-driver-defaults>'.json_encode((object)$defaults,$flags).'</script><script type="application/json" data-d5-driver-vehicles>'.json_encode(['drivers'=>(object)$allowed,'vehicles'=>(object)$vehicles],$flags).'</script><small data-d5-vehicle-status role="status" aria-live="polite">Chỉ hiện xe đã liên kết với tài xế. Có thể liên kết thêm xe trong Phương tiện vận hành.</small>';
}

function d5_driver_owns_vehicle(int $driverId,int $vehicleId): bool {
    return (bool)sql('SELECT 1 FROM x24_drivers d JOIN x24_vehicles v ON v.id=? WHERE d.id=? AND d.deleted_at IS NULL AND v.deleted_at IS NULL AND (v.default_driver_id=d.id OR (v.default_driver_id IS NULL AND d.default_vehicle_id=v.id))',[$vehicleId,$driverId])->fetchColumn();
}
function d5_require_driver_vehicle(int $driverId,int $vehicleId): void {
    if(!d5_driver_owns_vehicle($driverId,$vehicleId))throw new InvalidArgumentException('Phương tiện không thuộc danh sách xe của tài xế đã chọn. Liên kết tài xế trong hồ sơ phương tiện trước khi phân công.');
}
function d5_driver_vehicle_options(int $driverId,?int $currentVehicle=null): array {
    $out=[''=>'Chọn xe của tài xế'];if(!$driverId)return $out;
    foreach(sql("SELECT v.id,v.license_plate,v.brand,v.model FROM x24_vehicles v JOIN x24_drivers d ON d.id=? WHERE v.deleted_at IS NULL AND v.license_plate IS NOT NULL AND v.status IN('ready','assigned') AND (v.default_driver_id=d.id OR (v.default_driver_id IS NULL AND d.default_vehicle_id=v.id)) ORDER BY v.license_plate",[$driverId])->fetchAll() as $v)$out[$v['id']]=$v['license_plate'].' · '.$v['brand'].' '.$v['model'];
    // Preserve an existing trip's assigned vehicle; changing either resource must pass the ownership guard.
    if($currentVehicle&&!isset($out[$currentVehicle])){$v=sql('SELECT id,license_plate,brand,model FROM x24_vehicles WHERE id=? AND deleted_at IS NULL',[$currentVehicle])->fetch();if($v)$out[$v['id']]=$v['license_plate'].' · '.$v['brand'].' '.$v['model'].' · Đang phân công';}
    return $out;
}

function d5_driver_option_label(array $driver): string {
    $label=$driver['display_name'];if(!empty($driver['full_name'])&&$driver['full_name']!==$driver['display_name'])$label.=' ('.$driver['full_name'].')';$label.=' · '.$driver['phone'];if(!empty($driver['zalo_phone'])&&$driver['zalo_phone']!==$driver['phone'])$label.=' · Zalo '.$driver['zalo_phone'];return $label;
}
