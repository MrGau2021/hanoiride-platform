<?php
function hr_wa_check(array $s,callable $transport): bool {
    return hr_wa_check_issue($s,$transport)===null;
}

function hr_wa_check_issue(array $s,callable $transport): ?string {
    if($s['token']==='') return 'Chưa lưu Access Token.';
    $phones=$transport($s,'GET',$s['waba_id'].'/phone_numbers?fields=id&limit=100',null);
    if($issue=hr_wa_read_issue($phones,'phone_numbers')) return $issue;
    $ids=array_map('strval',array_column($phones['data']['data'],'id'));
    if(!in_array($s['phone_id'],$ids,true)) return 'phone_numbers: Không tìm thấy Phone Number ID trong danh sách của WABA này.';

    $templates=$transport($s,'GET',$s['waba_id'].'/message_templates?'.http_build_query([
        'name'=>$s['template'],'fields'=>'name,language,status,category,components',
    ]),null);
    if($issue=hr_wa_read_issue($templates,'message_templates')) return $issue;
    $languages=[];
    $issue='message_templates: Không tìm thấy mẫu trong WABA.';
    foreach($templates['data']['data'] as $template) {
        if(($template['name']??'')!==$s['template']) continue;
        $language=$template['language']??'';
        if(is_string($language)&&preg_match('/^[a-z]{2,3}(?:_[A-Z]{2})?$/D',$language)) $languages[]=$language;
        if($language!==$s['language']) continue;
        if(($template['status']??'')!=='APPROVED'||($template['category']??'')!=='UTILITY') {
            $issue='message_templates: Mẫu đúng ngôn ngữ nhưng Meta chưa trả trạng thái APPROVED và hạng mục UTILITY.';
            continue;
        }
        $components=$template['components']??[];
        $allowed=true;$body=false;
        foreach($components as $component) {
            if(!in_array($component['type']??'',['BODY','FOOTER'],true)) $allowed=false;
            if(($component['type']??'')==='BODY') {
                preg_match_all('/\{\{\s*(\d+)\s*\}\}/',(string)($component['text']??''),$parts);
                $body=$parts[1]===['1','2','3'];
            }
        }
        if($allowed&&$body) return null;
        $issue='message_templates: Mẫu cần thân tin với ba biến {{1}}, {{2}}, {{3}} theo thứ tự. Chỉ hỗ trợ thêm chân trang.';
    }
    if($languages&&!in_array($s['language'],$languages,true)) {
        return 'message_templates: Mã ngôn ngữ Meta trả về: '.implode(', ',array_unique($languages)).'.';
    }
    return $issue;
}

function hr_wa_read_issue(array $response,string $endpoint): ?string {
    $status=(int)($response['status']??0);
    if($status===200&&is_array($response['data']['data']??null)) return null;
    if($status===0) return $endpoint.': Máy chủ chưa nhận được phản hồi HTTP từ Meta. Mã cURL: '.(int)($response['curl_errno']??0).'.';
    $error=$response['data']['error']??[];
    $code=(int)($error['code']??0);
    $subcode=(int)($error['error_subcode']??0);
    $hint=match($code) {
        190=>'Kiểm tra Access Token hết hạn, bị thu hồi hoặc không hợp lệ.',
        10,200=>'Kiểm tra quyền whatsapp_business_management và quyền truy cập WABA của token.',
        default=>'Kiểm tra WABA, quyền token và phiên bản Graph API.',
    };
    return "$endpoint: HTTP $status, mã Meta $code, mã phụ $subcode. $hint";
}

function hr_wa_test_recipient(): string {
    $phone=trim((string)getenv('HR_WHATSAPP_TEST_RECIPIENT'));
    return preg_match('/^\+[1-9]\d{7,14}$/D',$phone)?$phone:'';
}

function hr_wa_test_allowed(array $s): bool {
    $release=json_decode((string)@file_get_contents(ROOT.'/config/release.json'),true);
    return ($release['environment']??'')==='staging'
        && hr_wa_test_recipient()!==''
        && $s['app_id']==='1179562634630771'
        && $s['waba_id']==='1178167874805622'
        && $s['phone_id']===HR_WA_TEST_PHONE_ID
        && !$s['enabled'] && $s['token']!==''
        && hash_equals(hr_wa_verification($s),(string)$s['verified']);
}

function hr_wa_send_one_test(array $s,string $code,callable $transport): string {
    if(!hr_wa_test_allowed($s)) throw new InvalidArgumentException('Cần xác minh lại số thử và mẫu với cron tắt.');
    if(!preg_match('/^HR-[A-F0-9]{12}$/D',$code)) throw new InvalidArgumentException('Nhập mã đơn thử HanoiRide.');
    $booking=sql('SELECT * FROM x24_bookings WHERE code=?',[$code])->fetch();
    if(!$booking||$booking['phone']!==hr_wa_test_recipient()
        ||!hr_wa_eligible($booking,hr_booking_metadata((int)$booking['id']))
        ||strtotime($booking['pickup_datetime']??$booking['departure'])<=time()) {
        throw new InvalidArgumentException('Cần đơn thử sắp tới, đã xác nhận giá và đã đồng ý nhận WhatsApp tại số thử.');
    }
    $token=sql('SELECT token_cipher FROM x24_booking_access_tokens WHERE booking_id=? AND revoked_at IS NULL AND expires_at>UTC_TIMESTAMP() ORDER BY id DESC LIMIT 1',[$booking['id']])->fetchColumn();
    if(!$token||!preg_match('/^[A-Za-z0-9_-]{43}$/D',$token=decrypt_secret($token))) {
        throw new InvalidArgumentException('Đơn thử cần link chuyến đi riêng còn hiệu lực.');
    }
    $payload=hr_wa_payload($booking,$s,'https://quocte.noibainow.com/chuyen-di/'.$token);
    unset($payload['biz_opaque_callback_data']);
    $key='hr_wa_admin_one_test_1179562634630771';
    $claim=sql('INSERT IGNORE INTO x24_settings(name,value) VALUES (?,?)',[$key,d5_json(['status'=>'processing'])]);
    if($claim->rowCount()!==1) throw new InvalidArgumentException('Lượt thử một lần đã được sử dụng. Kiểm tra điện thoại và trạng thái trong admin.');
    $outcome='unknown';
    $http=0;
    $meta=0;
    try {
        $result=$transport($s,'POST',$s['phone_id'].'/messages',$payload);
        $http=(int)($result['status']??0);
        $meta=(int)($result['data']['error']['code']??0);
        if(empty($result['uncertain'])&&$http>=200&&$http<300
            &&str_starts_with((string)($result['data']['messages'][0]['id']??''),'wamid.')) $outcome='accepted';
        elseif(empty($result['uncertain'])&&$http>=400&&$http<500) $outcome='failed';
    } catch(Throwable) {
        // An interrupted request may have reached Meta. The claim prevents retry.
    }
    save_setting($key,['status'=>$outcome,'http'=>$http,'meta'=>$meta]);
    return $outcome==='accepted'?'Meta đã nhận lệnh gửi thử. Kiểm tra WhatsApp trên điện thoại.'
        :"Lượt thử dừng ở trạng thái $outcome. HTTP $http, mã Meta $meta.";
}

function hr_wa_admin(string $path): bool {
    if($path!=='/admin/settings/whatsapp-cloud') return false;
    require_once __DIR__.'/admin-ui.php';
    $actor=require_admin('settings.manage');
    $s=hr_wa_settings();
    $message=(string)($_SESSION['hr_wa_flash']??'');
    unset($_SESSION['hr_wa_flash']);
    $error='';
    $fields=['app_id'=>'App ID','waba_id'=>'WhatsApp Business Account ID','phone_id'=>'Phone Number ID','graph_version'=>'Phiên bản Graph API','template'=>'Mẫu Utility','language'=>'Mã ngôn ngữ'];
    if($_SERVER['REQUEST_METHOD']==='POST') {
        try {
            verify_csrf();
            if(($_POST['op']??'')==='send_one_test') {
                d5_permission($actor,'notifications.send');
                if(($_POST['confirm_test']??'')!=='1') throw new InvalidArgumentException('Xác nhận gửi một tin thật đến số thử.');
                $_SESSION['hr_wa_flash']=hr_wa_send_one_test($s,trim((string)($_POST['booking_code']??'')),'hr_wa_graph');
                redirect($path);
            }
            if(($_POST['op']??'')==='check') {
                $issue=hr_wa_check_issue($s,'hr_wa_graph');
                if($issue!==null) {
                    $s['enabled']=false;$s['verified']='';
                    save_setting('hr_whatsapp_cloud',$s);
                    throw new InvalidArgumentException('Chưa xác minh được số gửi và mẫu Utility. '.$issue);
                }
                $s['verified']=hr_wa_verification($s);
                save_setting('hr_whatsapp_cloud',$s);
                audit('hanoiride_whatsapp_check','phone_and_template_verified');
                $_SESSION['hr_wa_flash']='Đã kiểm tra số gửi và mẫu được duyệt. Không gửi tin.';
                redirect($path);
            }
            if(($_POST['op']??'')!=='save') throw new InvalidArgumentException('Thao tác không hợp lệ.');
            $updated=$s;
            foreach($fields as $key=>$label) $updated[$key]=hr_text($_POST,$key,1,64);
            foreach(['app_id','waba_id','phone_id'] as $id) if(!preg_match('/^\d{5,32}$/D',$updated[$id])) throw new InvalidArgumentException('ID Meta chỉ gồm chữ số.');
            if(!preg_match('/^v\d{1,3}\.0$/D',$updated['graph_version'])
                ||!preg_match('/^[a-z0-9_]{2,64}$/D',$updated['template'])
                ||!preg_match('/^[a-z]{2,3}(?:_[A-Z]{2})?$/D',$updated['language'])) throw new InvalidArgumentException('Kiểm tra phiên bản Graph, tên mẫu và mã ngôn ngữ.');
            foreach(['token'=>'/^[A-Za-z0-9._-]{20,4500}$/D','secret'=>'/^[a-fA-F0-9]{32}$/D','verify'=>'/^[A-Za-z0-9_-]{24,128}$/D'] as $field=>$pattern) {
                $value=trim((string)($_POST[$field]??''));
                if($value!==''&&!preg_match($pattern,$value)) throw new InvalidArgumentException('Giá trị bảo mật chưa đúng định dạng.');
                if(($_POST['clear_'.$field]??'')==='1') $updated[$field]='';
                elseif($value!==''&&($updated[$field]===''||!hash_equals(decrypt_secret($updated[$field]),$value))) $updated[$field]=encrypt_secret($value);
            }
            if(!hash_equals(hr_wa_verification($s),hr_wa_verification($updated))) $updated['verified']='';
            $updated['enabled']=($_POST['enabled']??'')==='1'&&$updated['verified']!==''&&$updated['token']!==''&&$updated['verify']!==''&&$updated['secret']!=='';
            save_setting('hr_whatsapp_cloud',$updated);
            audit('hanoiride_whatsapp_settings','saved_without_secret_values');
            $_SESSION['hr_wa_flash']='Đã lưu cấu hình. '.(($updated['enabled']||empty($_POST['enabled']))?'':'Cần xác minh số gửi, mẫu và đủ khóa trước khi bật.');
            redirect($path);
        } catch(InvalidArgumentException $e) {$error=$e->getMessage();}
        catch(Throwable $e) {error_log('WhatsApp admin check: '.get_class($e));$error='Không hoàn tất được kiểm tra kết nối. Không có tin nhắn nào được gửi.';}
    }
    admin_start($actor,'','WhatsApp Cloud API');
    flash_message($message);
    flash_message($error,true);
    ?><section class="panel"><h2>Cấu hình WhatsApp cho khách</h2>
    <p><?=hr_wa_can_send($s)?'Đã đủ điều kiện để cron xử lý.':'Chưa gửi tự động. Staging và số thử Meta luôn bị khóa gửi.'?></p>
    <p>Callback HTTPS: <code><?=e(rtrim(config()['site_url'],'/').'/api/webhooks/whatsapp')?></code>. Đăng ký trường <code>messages</code> trong Meta. Tạo verify token ngẫu nhiên và nhập giống nhau ở hai bên.</p>
    <p>Mẫu Utility phải có ba biến thân tin theo thứ tự: mã đơn, giờ đón tại Việt Nam, link chuyến đi riêng. Thêm chữ giải thích sau biến cuối.</p>
    <form method="post" class="editor-grid"><?php csrf_field(); ?><input type="hidden" name="op" value="save">
    <?php foreach($fields as $key=>$label): ?><label><?=e($label)?><input name="<?=e($key)?>" value="<?=e($s[$key])?>" maxlength="64" required></label><?php endforeach; ?>
    <?php foreach(['token'=>'Access Token','secret'=>'App Secret','verify'=>'Webhook Verify Token'] as $key=>$label): ?>
    <label><?=e($label)?> <?=!empty($s[$key])?'(đã lưu)':'(chưa lưu)'?><input type="password" name="<?=e($key)?>" autocomplete="new-password" maxlength="4500" placeholder="Để trống để giữ nguyên"></label>
    <label class="check"><input name="clear_<?=e($key)?>" type="checkbox" value="1">Xóa <?=e($label)?></label><?php endforeach; ?>
    <label class="check"><input name="enabled" type="checkbox" value="1" <?=$s['enabled']?'checked':''?>>Cho phép cron gửi tin xác nhận trên production</label>
    <button class="button">Lưu cấu hình</button></form>
    <form method="post"><?php csrf_field(); ?><button class="button" name="op" value="check">Kiểm tra số gửi và mẫu (không gửi tin)</button></form>
    <p>Chạy <code>app/whatsapp-cron.php</code> qua PHP CLI để xử lý hàng đợi. Hệ thống chỉ đưa đơn mới được xác nhận sau khi luồng đã bật vào hàng đợi.</p></section>
    <?php if(hr_wa_test_allowed($s)&&can('notifications.send',$actor)): $test=setting('hr_wa_admin_one_test_1179562634630771',[]); ?>
    <section class="panel"><h2>Gửi một tin thử trên staging</h2>
    <?php if($test): ?><p>Trạng thái <?=e((string)($test['status']??''))?>. HTTP <?=(int)($test['http']??0)?>, mã Meta <?=(int)($test['meta']??0)?>.</p>
    <?php else: ?><form method="post" class="editor-grid"><?php csrf_field(); ?>
    <label>Mã đơn thử đã xác nhận<input name="booking_code" maxlength="15" required></label>
    <label class="check"><input type="checkbox" name="confirm_test" value="1" required>Gửi một tin thật đến <?=e(hr_wa_test_recipient())?></label>
    <button class="button" name="op" value="send_one_test">Gửi thử một lần</button></form><?php endif; ?>
    </section><?php endif; ?>
    <section class="panel"><h2>Trạng thái 25 tin gần nhất</h2><ul><?php foreach(hr_wa_job_rows() as $row):
        $job=json_decode($row['value'],true);$id=(int)substr($row['name'],strlen('hr_wa_job_')); ?>
        <li><a href="/admin/bookings?view=<?=$id?>">Đơn #<?=$id?></a> · <?=e($job['status'])?></li><?php endforeach; ?></ul>
    <p>Processing hoặc unknown cần kiểm tra trước khi liên hệ lại. Hệ thống không tự gửi lại.</p></section><?php
    admin_end();
    return true;
}
