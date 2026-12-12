<?php
// Driver dispatch uses encrypted records in the existing settings store. No SQL import/schema change.
function d5_driver_access(array $actor): void { d5_permission($actor,'dispatch.manage'); d5_permission($actor,'notifications.send'); }
function d5_driver_record(string $key,bool $lock=false): ?array {
    $raw=sql('SELECT value FROM x24_settings WHERE name=?'.($lock?' FOR UPDATE':''),[$key])->fetchColumn();
    if(!$raw)return null;$stored=json_decode($raw,true,32,JSON_THROW_ON_ERROR);
    return empty($stored['cipher'])?null:json_decode(decrypt_secret($stored['cipher']),true,64,JSON_THROW_ON_ERROR);
}
function d5_driver_store(string $key,array $value): void { save_setting($key,['cipher'=>encrypt_secret(d5_json($value))]); }
function d5_driver_input_target(array $input): ?int {return array_key_exists('target_driver_id',$input)?(empty($input['target_driver_id'])?0:d5_int($input['target_driver_id'],1)):null;}
function d5_driver_context(int $id,?int $targetDriver=null): array {
    $b=d5_booking($id);$targetDriver??=(int)($b['driver_id']??0);$d=null;
    if($targetDriver){$d=sql("SELECT id,display_name,phone,zalo_phone,status FROM x24_drivers WHERE id=? AND deleted_at IS NULL AND status<>'inactive'",[$targetDriver])->fetch();if(!$d)throw new InvalidArgumentException('Tài xế nhận tin không còn hợp lệ. Chọn lại người nhận.');}
    $context=['booking_id'=>$id,'assignment_version'=>(int)$b['assignment_version'],'status'=>$b['status'],'code'=>$b['code'],'driver_id'=>(int)($d['id']??0),'driver_name'=>$d['display_name']??'','driver_zalo_phone'=>!empty($d['zalo_phone'])?d5_phone($d['zalo_phone']):'','customer_name'=>$b['name'],'customer_phone'=>$b['phone'],'pickup'=>$b['pickup'],'dropoff'=>$b['dropoff'],'pickup_datetime'=>$b['pickup_datetime']??$b['departure'],'passengers'=>(int)$b['passengers'],'service'=>$b['service'],'price'=>$b['confirmed_price']===null?null:(int)$b['confirmed_price']+(int)$b['confirmed_surcharge']];$maps=d5_booking_maps($id);if(d5_maps_any($maps)){$context['pickup_map_url']=d5_driver_map_url($maps['pickup']);$context['dropoff_map_url']=d5_driver_map_url($maps['dropoff']);if($maps['pickup']&&!$context['pickup_map_url'])$context['pickup_map_note']='Chưa có vị trí Google Maps đã chọn; cần xác minh điểm đón với khách.';if($maps['dropoff']&&!$context['dropoff_map_url'])$context['dropoff_map_note']='Chưa có vị trí Google Maps đã chọn; cần xác minh điểm trả với khách.';}if(function_exists('hr_booking_metadata')&&function_exists('v3_maps_url')){$meta=hr_booking_metadata($id);$journey=$meta['v3_journey']??null;if($journey){unset($context['pickup_map_note'],$context['dropoff_map_note']);$context['pickup_map_url']=v3_driver_map_url($journey['pickup']);$context['dropoff_map_url']=v3_driver_map_url($journey['dropoff']);if(!$context['pickup_map_url'])$context['pickup_map_note']='Chưa có vị trí Google Maps đã chọn; cần xác minh điểm đón với khách.';if(!$context['dropoff_map_url'])$context['dropoff_map_note']='Chưa có vị trí Google Maps đã chọn; cần xác minh điểm trả với khách.';$extra=[];if(!empty($meta['salutation']))$extra[]='Danh xưng: '.$meta['salutation'];if(($meta['primary_contact']??'')==='whatsapp')$extra[]='Liên hệ khách qua WhatsApp: '.$b['phone'];if(!empty($meta['alternative_contact']))$extra[]='Liên hệ thay thế: '.$meta['alternative_contact'];if(!empty($journey['english_driver']))$extra[]='Khách yêu cầu tài xế giao tiếp tiếng Anh — điều hành cần xác nhận';if(!empty($journey['water']))$extra[]='Khách yêu cầu nước lọc cho '.($journey['adults']+$journey['children']+$journey['infants']).' khách';if(!empty($journey['meet_greet']))$extra[]='Khách yêu cầu cầm biển tên đón tại sảnh sân bay';if(!empty($meta['flight']))$extra[]='Chuyến bay: '.$meta['flight'].' · Nhà ga: '.($meta['terminal']??'unknown');$extra[]='Vali / xách tay: '.$journey['suitcases'].' / '.$journey['carry_on'];if(!empty($meta['requests']))$extra[]='Yêu cầu khách: '.$meta['requests'];if(!empty($journey['round_trip']))$extra[]='Có yêu cầu lượt về: '.str_replace('T',' ',$journey['return_departure']).' (điều hành xác nhận riêng)';foreach($journey['stops']??[] as $i=>$point)$extra[]='Điểm dừng '.($i+1).': '.v3_point_stored_address($point);$context['journey_details']=implode("\n",$extra);}}if(function_exists('hr_sign_link')&&($sign=hr_sign_link($id)))$context['welcome_sign_url']=$sign;return $context;
}
function d5_driver_body(array $c): string {
    return brand()['name']." — THÔNG TIN KHÁCH ĐẶT XE\nMã đơn: ".$c['code']."\nTrạng thái: ".(d5_status_labels()[$c['status']]??$c['status'])."\n\nKhách: ".$c['customer_name']."\nĐiện thoại khách: ".$c['customer_phone']."\nGiờ đón: ".d5_local_label($c['pickup_datetime'])."\nĐiểm đón: ".$c['pickup'].(!empty($c['pickup_map_url'])?"\nChỉ đường đến điểm đón: ".$c['pickup_map_url']:'').(!empty($c['pickup_map_note'])?"\n".$c['pickup_map_note']:'')."\nĐiểm trả: ".$c['dropoff'].(!empty($c['dropoff_map_url'])?"\nChỉ đường đến điểm trả: ".$c['dropoff_map_url']:'').(!empty($c['dropoff_map_note'])?"\n".$c['dropoff_map_note']:'')."\nSố khách: ".$c['passengers']."\nDịch vụ: ".($c['service']==='shared'?'Xe ghép':'Xe riêng')."\nGiá: ".d5_money($c['price']).(!empty($c['journey_details'])?"\n".$c['journey_details']:'').(!empty($c['welcome_sign_url'])?"\nBảng tên đón khách (mở / tải / in): ".$c['welcome_sign_url']:'')."\n\nVui lòng xác nhận với điều hành trước khi nhận chuyến. Chỉ sử dụng thông tin để phục vụ khách của đơn này.\nĐiều hành: ".brand()['phone'];
}
function d5_driver_tracking(array $c): string { return substr(hash_hmac('sha256','driver-dispatch|'.d5_json(d5_canonical($c)),config()['secret']),0,40); }
function d5_driver_preview(array $actor,array $input): array {
    d5_permission($actor,'bookings.manage');$id=d5_int($input['booking_id']??0,1);$b=d5_booking($id);d5_version($b,$input);$c=d5_driver_context($id,d5_driver_input_target($input));
    $n=d5_driver_record('driver_notice_'.d5_driver_tracking($c));
    return ['body'=>d5_driver_body($c),'driver_name'=>$c['driver_name'],'driver_phone'=>$c['driver_zalo_phone'],'previous_status'=>$n['status']??null];
}
function d5_driver_binding_ready(array $c,array $s): bool {
    $binding=d5_driver_record('driver_binding_'.$c['driver_id']);
    return $c['driver_id']>0&&$c['driver_zalo_phone']!==''&&$binding&&($binding['driver_id']??0)===$c['driver_id']&&d5_zachat_binding_valid($binding,$c['driver_zalo_phone'],$s['account_id']);
}
function d5_driver_recipient(array $actor,array $input,bool $verify=false,?\X24\Notifications\HttpTransportInterface $http=null): array {
    d5_driver_access($actor);$id=d5_int($input['booking_id']??0,1);d5_version(d5_booking($id),$input);$c=d5_driver_context($id,d5_driver_input_target($input));$s=d5_zachat_settings();
    if(d5_default_provider()!=='zachat'||!d5_zachat_ready($s))throw new InvalidArgumentException('Chọn và bật nick ZaChat đã kiểm tra trong Cấu hình Zalo trước.');
    if(d5_terminal($c['status']))throw new InvalidArgumentException('Đơn đã kết thúc/hủy; không tra và gửi tin nhận chuyến mới.');if(!$c['driver_id'])throw new InvalidArgumentException('Chọn tài xế nhận tin trước; không cần phân công đơn.');if($c['driver_zalo_phone']==='')throw new InvalidArgumentException('Điền số Zalo trong hồ sơ tài xế trước; website không dùng số khách làm người nhận.');
    if($verify){
        if(empty($input['confirm_driver_identity']))throw new InvalidArgumentException('Đối chiếu đúng tài xế trước khi xác nhận hội thoại.');
        return d5_tx($actor,$input,function()use($id,$c,$s,$input){
            $b=d5_booking($id,true);d5_version($b,$input);$now=d5_driver_context($id,d5_driver_input_target($input));$binding=d5_driver_record('driver_binding_'.$c['driver_id']);
            if($now!==$c||d5_zachat_settings()['account_id']!==$s['account_id']||!$binding||($binding['driver_id']??0)!==$c['driver_id']||($binding['account_id']??'')!==$s['account_id']||!hash_equals($binding['phone_hash'],hash_hmac('sha256',$c['driver_zalo_phone'],config()['secret']))||($binding['looked_up_at']??0)<time()-600)throw new DispatchConflict('Tài xế, số Zalo hoặc kết quả tra cứu đã thay đổi/hết hạn. Tải lại đơn và tra cứu lại.');
            $binding['verified']=true;$binding['expires_at']=time()+7*86400;d5_driver_store('driver_binding_'.$c['driver_id'],$binding);audit('driver_zalo_verified',$c['driver_id']);return ['booking_url'=>d5_url('bookings',['view'=>$id,'driver_receiver_id'=>$c['driver_id']]),'message'=>'Đã xác minh hội thoại của tài xế nhận tin.'];
        });
    }
    if(empty($input['driver_lookup_confirmed']))throw new InvalidArgumentException('Xác nhận tra số Zalo của tài xế qua ZaChat trước.');
    rate_limit('zachat-lookup:'.$s['account_id'],25,3600);$response=d5_zachat_request('POST','/accounts/'.rawurlencode($s['account_id']).'/lookup-phone',d5_zachat_settings(true),['phone'=>$c['driver_zalo_phone']],$http);$found=$response['data']??[];
    if(!is_array($found)||!preg_match('/^[0-9]{5,80}$/',(string)($found['thread_id']??''))||($found['source']??'')!=='zalo'||($found['is_friend']??false)!==true)throw new InvalidArgumentException('Chưa tìm thấy tài xế đã kết bạn với nick gửi. Hãy kiểm tra/kết bạn thủ công trong Zalo rồi tra lại.');
    return d5_tx($actor,$input,function()use($id,$c,$s,$found,$input){
        $b=d5_booking($id,true);d5_version($b,$input);if(d5_driver_context($id,d5_driver_input_target($input))!==$c||d5_zachat_settings()['account_id']!==$s['account_id'])throw new DispatchConflict('Phân công hoặc nick gửi đã thay đổi trong khi tra cứu.');
        d5_driver_store('driver_binding_'.$c['driver_id'],['driver_id'=>$c['driver_id'],'account_id'=>$s['account_id'],'thread_id'=>(string)$found['thread_id'],'name'=>mb_substr((string)($found['name']??''),0,190),'phone_hash'=>hash_hmac('sha256',$c['driver_zalo_phone'],config()['secret']),'looked_up_at'=>time(),'expires_at'=>time()+600,'verified'=>false]);audit('driver_zalo_lookup',$c['driver_id']);return ['booking_url'=>d5_url('bookings',['view'=>$id,'driver_receiver_id'=>$c['driver_id']]),'message'=>'Đã tra cứu số tài xế. Đối chiếu kết quả rồi xác nhận đúng hội thoại.'];
    });
}
function d5_driver_send(array $actor,array $input,?\X24\Notifications\NotificationProviderInterface $provider=null): array {
    d5_driver_access($actor);$id=d5_int($input['booking_id']??0,1);
    if(empty($input['confirm_driver_send']))throw new InvalidArgumentException('Kiểm tra đúng tài xế và nội dung khách trước khi gửi.');
    $prepared=d5_tx($actor,$input,function()use($id,$actor,$input){
        $b=d5_booking($id,true);d5_version($b,$input);$c=d5_driver_context($id,d5_driver_input_target($input));$s=d5_zachat_settings();
        if(d5_terminal($c['status']))throw new InvalidArgumentException('Đơn đã kết thúc/hủy; không gửi tin nhận chuyến mới.');
        if(d5_default_provider()!=='zachat'||!d5_zachat_ready($s)||!d5_driver_binding_ready($c,$s))throw new InvalidArgumentException('Cần bật ZaChat và xác minh hội thoại của tài xế nhận tin trước khi gửi.');
        $body=d5_driver_body($c);if(mb_strlen($body)>2000)throw new InvalidArgumentException('Thông tin gửi tài xế vượt 2000 ký tự; dùng sao chép thủ công.');
        $tracking=d5_driver_tracking($c);$key='driver_notice_'.$tracking;$n=d5_driver_record($key,true);
        if(!$n){$binding=d5_driver_record('driver_binding_'.$c['driver_id']);$n=['tracking_id'=>$tracking,'booking_id'=>$id,'context'=>$c,'binding'=>$binding,'body'=>$body,'status'=>'queued','attempts'=>0,'created_at'=>time(),'updated_at'=>time(),'created_by'=>$actor['id'],'provider_message_id'=>null,'error_category'=>null];d5_driver_store($key,$n);$history=setting('driver_history_'.$id);$ids=array_slice(array_unique([$tracking,...($history['tracking_ids']??[])]),0,50);save_setting('driver_history_'.$id,['tracking_ids'=>$ids]);}
        return ['tracking_id'=>$tracking];
    });
    $tracking=$prepared['tracking_id'];$key='driver_notice_'.$tracking;d5_lock_booking($id);
    try {
        $p=db();$p->beginTransaction();
        try {
            $n=d5_driver_record($key,true);d5_version(d5_booking($id),$input);$c=d5_driver_context($id,d5_driver_input_target($input));$s=d5_zachat_settings();$binding=d5_driver_record('driver_binding_'.$c['driver_id']);
            if($n['context']!==$c||d5_default_provider()!=='zachat'||!d5_zachat_ready($s)||!d5_driver_binding_ready($c,$s)||$n['binding']['account_id']!==$s['account_id']||$n['binding']['thread_id']!==$binding['thread_id'])throw new DispatchConflict('Thông tin hoặc hội thoại tài xế đã đổi. Tải lại đơn trước khi gửi.');
            if(in_array($n['status'],['sending','accepted','unknown','cancelled'],true)){$p->commit();return d5_driver_result($n);}
            if($n['status']==='failed'&&(empty($input['retry_driver_confirmed'])||$n['attempts']>=3||$n['created_at']<time()-23*3600||($n['retry_after']??0)>time()))throw new InvalidArgumentException('Chỉ thử lại sau khi đối soát lỗi xác định, còn trong 23 giờ, tối đa 3 lần và đã hết thời gian chờ.');
            $n['status']='sending';$n['attempts']++;$n['updated_at']=time();d5_driver_store($key,$n);$p->commit();
        }catch(Throwable $e){if($p->inTransaction())$p->rollBack();throw $e;}
        if(!$provider){$secrets=d5_zachat_settings(true);$provider=new \X24\Notifications\ZaChatProvider(new \X24\Notifications\ZaChatHttpTransport(),$secrets['api_key']);}
        try{$result=$provider->send(['account_id'=>$n['binding']['account_id'],'thread_id'=>$n['binding']['thread_id'],'tracking_id'=>$tracking,'text'=>$n['body']]);}catch(Throwable){$result=new \X24\Notifications\ProviderResult('unknown',null,'provider_timeout');}
        $p->beginTransaction();try{
            $latest=d5_driver_record($key,true);$status=$result->status;$category=$result->category;$messageId=$latest['provider_message_id']?:$result->messageId;
            if($result->category!=='partial_send'&&(($latest['status']==='accepted'&&$latest['provider_message_id'])||($latest['status']==='failed'&&$latest['error_category']==='provider_webhook_failure'))){$status=$latest['status'];$category=$latest['error_category'];}
            $latest['status']=$status;$latest['provider_message_id']=$messageId;$latest['error_category']=$category;$latest['updated_at']=time();$latest['retry_after']=$category==='rate_limit'?time()+($latest['attempts']===1?60:300):0;
            $latest['attempt_history'][]=['at'=>time(),'outcome'=>$result->status,'http_status'=>$result->httpStatus,'category'=>$result->category];d5_driver_store($key,$latest);audit('driver_dispatch_'.$status,$id);$p->commit();return d5_driver_result($latest);
        }catch(Throwable $e){if($p->inTransaction())$p->rollBack();throw $e;}
    }finally{d5_release_booking_locks();}
}
function d5_driver_result(array $n): array {
    $message=match($n['status']){'accepted'=>'API đã tiếp nhận thông tin gửi tài xế; cần kiểm tra trên ZaChat/Zalo để biết thực tế.','sending'=>'Lệnh gửi tài xế đang xử lý hoặc chưa rõ kết quả. Không bấm gửi lại.','unknown'=>'Chưa rõ kết quả gửi tài xế. Đối soát trên ZaChat trước khi gửi lại bằng bất kỳ cách nào.','failed'=>'Gửi tài xế thất bại. Đơn vẫn được giữ nguyên; kiểm tra nick/hội thoại và lỗi trong mục gửi tài xế.',default=>'Lệnh gửi tài xế chưa được thực hiện.'};
    return ['booking_url'=>d5_url('bookings',['view'=>$n['booking_id'],'driver_receiver_id'=>$n['context']['driver_id']]),'driver_notification_status'=>$n['status'],'tracking_id'=>$n['tracking_id'],'message'=>$message];
}
function d5_driver_webhook(array $event,string $delivery,string $timestamp): array {
    $data=$event['data'];$tracking=(string)($data['idempotency_key']??'');$key='driver_notice_'.$tracking;$p=db();$p->beginTransaction();
    try{
        $n=d5_driver_record($key,true);if(!$n||$n['attempts']<1){$p->commit();return ['accepted'=>true,'ignored'=>true];}
        $binding=$n['binding'];$name=$event['event'];$messageId=$name==='message.sent'?(string)($data['id']??''):$tracking;
        if($event['account_id']!==$binding['account_id']||($data['account_id']??$event['account_id'])!==$binding['account_id']||($data['thread_id']??'')!==$binding['thread_id']||($name==='message.sent'&&(($data['source']??'')!=='api'||($data['direction']??'')!=='out'||($data['is_group']??null)!==false||!preg_match('/^[A-Za-z0-9_-]{1,190}$/',$messageId)))){$p->commit();return ['accepted'=>true,'ignored'=>true];}
        $eventKey=hash('sha256','zachat|'.$delivery);if(sql('SELECT 1 FROM x24_notification_webhook_events WHERE event_key=?',[$eventKey])->fetchColumn()){$p->commit();return ['accepted'=>true,'duplicate'=>true];}
        sql('INSERT INTO x24_notification_webhook_events(event_key,event_name,provider_message_id,tracking_id,notification_id,provider_timestamp) VALUES (?,?,?,?,NULL,?)',[$eventKey,$name,$messageId,$tracking,(int)$timestamp*1000]);
        if($n['error_category']!=='partial_send'){
            if($name==='message.sent'){$n['status']='accepted';$n['provider_message_id']=$messageId;$n['error_category']=null;}
            elseif(!$n['provider_message_id']){$n['status']='failed';$n['error_category']='provider_webhook_failure';}
            $n['updated_at']=time();d5_driver_store($key,$n);
        }
        $p->commit();return ['accepted'=>true,'matched'=>true,'audience'=>'driver'];
    }catch(Throwable $e){if($p->inTransaction())$p->rollBack();throw $e;}
}
