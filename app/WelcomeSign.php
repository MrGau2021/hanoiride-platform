<?php
// A welcome-sign token grants access to the guest name and flight only.
// It is deliberately separate from the private trip-pass token.
function hr_sign_hash(string $token): string {return hash_hmac('sha256','welcome-sign|'.$token,config()['secret']);}
function hr_sign_record(int $id): ?array {
    $stored=setting('hr_sign_link_'.$id);
    if(empty($stored['cipher']))return null;
    $raw=decrypt_secret($stored['cipher']);
    return $raw!==''?json_decode($raw,true,16,JSON_THROW_ON_ERROR):null;
}
function hr_sign_booking(int $id,bool $lock=false): ?array {
    $b=sql('SELECT id,name,status,departure,pickup_datetime,anonymized_at FROM x24_bookings WHERE id=?'.($lock?' FOR UPDATE':''),[$id])->fetch();
    return $b&&!$b['anonymized_at']&&!in_array($b['status'],['cancelled','no_show'],true)?$b:null;
}
function hr_sign_link(int $id): ?string {
    $r=hr_sign_record($id);
    if(!$r||!empty($r['revoked'])||($r['expires_at']??0)<=time()||!hr_sign_booking($id))return null;
    return rtrim(config()['site_url'],'/').'/welcome-sign/'.$r['token'];
}
function hr_sign_manage(int $id,array $actor,string $operation): void {
    if(!can('bookings.manage',$actor))throw new InvalidArgumentException('Không đủ quyền quản lý bảng tên.');
    if(!in_array($operation,['issue','rotate','revoke'],true))throw new InvalidArgumentException('Thao tác không hợp lệ.');
    $pdo=db();$pdo->beginTransaction();
    try{
        $b=hr_sign_booking($id,true);if(!$b)throw new InvalidArgumentException('Đơn không còn khả dụng.');
        $old=hr_sign_record($id);
        if($operation==='issue'&&$old&&empty($old['revoked'])&&$old['expires_at']>time()){$pdo->commit();return;}
        if($old){save_setting('hr_sign_index_'.hr_sign_hash($old['token']),[]);$old['revoked']=true;save_setting('hr_sign_link_'.$id,['cipher'=>encrypt_secret(d5_json($old))]);}
        if($operation!=='revoke'){
            $pickup=(new DateTimeImmutable($b['pickup_datetime']??$b['departure'],new DateTimeZone('Asia/Ho_Chi_Minh')))->getTimestamp();
            $expires=min(time()+30*86400,max(time()+3600,$pickup+2*86400));
            $token=rtrim(strtr(base64_encode(random_bytes(32)),'+/','-_'),'=');
            $record=['token'=>$token,'expires_at'=>$expires,'issued_at'=>time(),'issued_by'=>(int)$actor['id'],'revoked'=>false];
            save_setting('hr_sign_link_'.$id,['cipher'=>encrypt_secret(d5_json($record))]);
            save_setting('hr_sign_index_'.hr_sign_hash($token),['booking_id'=>$id,'expires_at'=>$expires]);
        }
        audit('welcome_sign_'.$operation,$id);$pdo->commit();
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
function hr_sign_resolve(string $token): ?array {
    if(!preg_match('/^[A-Za-z0-9_-]{43}$/D',$token))return null;
    $index=setting('hr_sign_index_'.hr_sign_hash($token));
    if(empty($index['booking_id'])||($index['expires_at']??0)<=time())return null;
    $r=hr_sign_record((int)$index['booking_id']);
    if(!$r||!empty($r['revoked'])||($r['expires_at']??0)<=time()||!hash_equals($r['token'],$token))return null;
    return hr_sign_booking((int)$index['booking_id']);
}
function hr_sign_headers(): void {
    header('Cache-Control: private, no-store, max-age=0');header('Pragma: no-cache');
    header('Referrer-Policy: no-referrer');header('X-Robots-Tag: noindex, nofollow, noarchive, noimageindex');
    header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; font-src 'self'; img-src 'self' data: blob:; connect-src 'self'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'");
}
function hr_sign_render(array $booking,?array $admin=null,string $error=''): void {
    $id=(int)$booking['id'];$meta=hr_booking_metadata($id);
    $title=in_array($meta['salutation']??'',['','Mr.','Ms.','Mrs.','Dr.','Mx.'],true)?($meta['salutation']??''):'';
    $name=trim($title.' '.$booking['name']);$flight=(string)($meta['flight']??'');
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow,noarchive,noimageindex"><meta name="referrer" content="no-referrer"><title>Airport welcome sign | HanoiRide</title><link rel="stylesheet" href="<?=e(x24_asset_url('welcome.css'))?>"><link rel="stylesheet" href="<?=e(x24_asset_url('welcome-share.css'))?>"><script defer src="<?=e(x24_asset_url('welcome-sign.js'))?>"></script></head><body>
<main id="welcome-print"><span class="sign-brand">hanoiride.</span><p>WELCOME TO VIETNAM</p><h1 id="welcome-guest"><?=e($name)?></h1><?php if($flight!==''):?><p class="sign-flight"><span>FLIGHT</span> <strong id="welcome-flight"><?=e($flight)?></strong></p><?php endif;?><span>YOUR JOURNEY STARTS HERE.</span></main>
<div class="sign-actions"><button type="button" id="download-sign">Download PNG / Tải ảnh</button><button type="button" id="print-sign">Print / save PDF</button><p id="sign-export-status" role="status"></p></div>
<?php if($admin):$url=hr_sign_link($id);$r=hr_sign_record($id);?><section class="sign-admin" aria-labelledby="sign-admin-title"><h2 id="sign-admin-title">Link bảng tên gửi tài xế</h2><p>Link này mở không cần đăng nhập, chỉ hiển thị tên khách, danh xưng và chuyến bay. Ai có link đều có thể xem; chỉ gửi cho người cần đón khách. Link không mở thông tin liên hệ, giá hoặc địa chỉ chuyến.</p><?php if($error!==''):?><p role="alert"><?=e($error)?></p><?php endif;?><?php if($url):?><label>Link công khai của bảng tên<input id="share-sign-url" value="<?=e($url)?>" readonly></label><div class="sign-link-actions"><button type="button" id="copy-sign-url">Sao chép link</button><a href="<?=e($url)?>" target="_blank" rel="noopener noreferrer">Mở link như tài xế ↗</a></div><p>Hết hạn <?=e(date('d/m/Y H:i',(int)$r['expires_at']))?> (giờ Việt Nam). Tạo link mới sẽ vô hiệu link cũ.</p><?php endif;?><form method="post"><?php csrf_field();?><button name="sign_action" value="<?=$url?'rotate':'issue'?>"><?=$url?'Tạo link mới':'Tạo link công khai'?></button><?php if($url):?><button name="sign_action" value="revoke">Thu hồi link</button><?php endif;?></form><p id="sign-copy-status" role="status"></p><a href="/admin/bookings?view=<?=$id?>">← Về chi tiết đơn</a></section><?php endif;?></body></html><?php
}
function hr_welcome_sign(string $path): bool {
    if($path!=='/admin/welcome-sign'&&!str_starts_with($path,'/welcome-sign'))return false;
    hr_sign_headers();
    if(str_starts_with($path,'/welcome-sign')){
        if(!in_array($_SERVER['REQUEST_METHOD'],['GET','HEAD'],true)){http_response_code(405);header('Allow: GET, HEAD');return true;}
        rate_limit('welcome-sign-ip:'.client_ip(),120,60);
        $matched=preg_match('~^/welcome-sign/([A-Za-z0-9_-]{43})$~D',$path,$m);
        $booking=$matched?hr_sign_resolve($m[1]):null;
        if(!$booking){http_response_code(404);echo 'Welcome sign unavailable or expired.';return true;}
        if($_SERVER['REQUEST_METHOD']!=='HEAD')hr_sign_render($booking);return true;
    }
    $actor=admin_user();if(!$actor)redirect('/admin');
    if(!can('bookings.manage',$actor)){http_response_code(403);echo 'Không đủ quyền truy cập.';return true;}
    $id=filter_var($_GET['booking']??0,FILTER_VALIDATE_INT);$booking=$id?hr_sign_booking((int)$id):null;
    if(!$booking){http_response_code(404);echo 'Không tìm thấy đơn.';return true;}
    $error='';
    if($_SERVER['REQUEST_METHOD']==='POST'){
        try{verify_csrf();hr_sign_manage((int)$id,$actor,(string)($_POST['sign_action']??''));redirect('/admin/welcome-sign?booking='.(int)$id);}
        catch(InvalidArgumentException $e){http_response_code(400);$error=$e->getMessage();}
    }elseif($_SERVER['REQUEST_METHOD']!=='GET'){http_response_code(405);header('Allow: GET, POST');return true;}
    hr_sign_render($booking,$actor,$error);return true;
}
