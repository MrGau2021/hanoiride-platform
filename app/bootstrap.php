<?php
declare(strict_types=1);
date_default_timezone_set('Asia/Ho_Chi_Minh');
require __DIR__.'/zero.php';
ini_set('display_errors', '0');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; script-src 'self' https://www.googletagmanager.com https://connect.facebook.net; style-src 'self' 'unsafe-inline'; img-src 'self' data: https://www.facebook.com https://www.google-analytics.com; font-src 'self'; connect-src 'self' https://*.google-analytics.com https://www.googletagmanager.com https://www.facebook.com; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
ini_set('session.use_strict_mode', '1');
session_set_cookie_params(['httponly'=>true,'secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off','samesite'=>'Lax','path'=>'/']);
ini_set('session.save_path',STORAGE.'/sessions');
session_name('transfer24h_v4'); session_start();
header('Cache-Control: private, no-store');

function defaults(): array { static $v; return $v ??= json_decode(file_get_contents(ROOT.'/app/defaults.json'),true,512,JSON_THROW_ON_ERROR); }
function config(): array { static $v; if($v===null){$v=is_file(STORAGE.'/private/runtime.php') ? require STORAGE.'/private/runtime.php' : [];$deployment=require ROOT.'/config/deployment.php';$v['site_url']=$deployment['site_url'];}return $v; }
function db(): PDO { return $GLOBALS['pdo'] ??= mysql_connect(); }
function close_db(): void { $GLOBALS['pdo']=null; }
function sql(string $query,array $args=[]): PDOStatement { $s=db()->prepare($query);$s->execute($args);return $s; }
function e(mixed $value): string { return htmlspecialchars((string)$value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); }
function json_out(array $value,int $status=200): never { http_response_code($status);header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');echo json_encode($value,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);exit; }
function x24_asset_url(string $name): string {
    static $urls=[];if(!preg_match('/^[a-z0-9.-]+$/',$name))throw new LogicException('Invalid asset');if(isset($urls[$name]))return $urls[$name];$path=ROOT.'/assets/'.$name;$hash=is_file($path)?substr(hash_file('sha256',$path),0,12):'missing';$extension=pathinfo($name,PATHINFO_EXTENSION);$stem=substr($name,0,-strlen($extension)-1);$versioned=$stem.'.'.$hash.'.'.$extension;
    return $urls[$name]=is_file(ROOT.'/assets/'.$versioned)?'/assets/'.$versioned:'/assets/'.$name.'?v='.$hash;
}
function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function csrf_field(): void { echo '<input type="hidden" name="csrf" value="'.e(csrf()).'">'; }
function verify_csrf(?string $token=null): void { if (!hash_equals(csrf(),$token ?? (string)($_POST['csrf']??$_SERVER['HTTP_X_CSRF_TOKEN']??''))) throw new InvalidArgumentException('Phiên làm việc hết hạn. Vui lòng tải lại trang.'); }
function redirect(string $path): never { header('Location: '.$path,true,303);exit; }
function brand(): array { static $b; if ($b) return $b; $b=defaults()['brand']; if(config()) { $r=sql('SELECT value FROM x24_settings WHERE name=?',['business'])->fetchColumn();if($r) $b=array_replace_recursive($b,json_decode($r,true,512,JSON_THROW_ON_ERROR)); } $b['url']=config()['site_url'];$b['domain']=parse_url(config()['site_url'],PHP_URL_HOST);return $b; }
function routes(): array { return sql('SELECT * FROM x24_routes WHERE published=1 ORDER BY id')->fetchAll(); }
function money(?array $p): string { return $p ? number_format((int)$p['min'],0,',','.').'đ'.((int)$p['min']===(int)$p['max']?'':' – '.number_format((int)$p['max'],0,',','.').'đ') : 'Liên hệ báo giá'; }
function rate_limit(string $key,int $limit,int $seconds): void {
    $bucket=hash_hmac('sha256',$key,config()['secret']);$now=time();$pdo=db();$pdo->beginTransaction();
    try { sql('INSERT INTO x24_rate_limits(bucket,hits,reset_at) VALUES (?,0,?) ON DUPLICATE KEY UPDATE bucket=VALUES(bucket)',[$bucket,$now+$seconds]);$r=sql('SELECT * FROM x24_rate_limits WHERE bucket=? FOR UPDATE',[$bucket])->fetch();
        if((int)$r['reset_at']<=$now){$r['hits']=0;$r['reset_at']=$now+$seconds;}
        if((int)$r['hits'] >= $limit) throw new InvalidArgumentException('Bạn thao tác quá nhanh. Vui lòng thử lại sau.');
        sql('UPDATE x24_rate_limits SET hits=?,reset_at=? WHERE bucket=?',[(int)$r['hits']+1,$r['reset_at'],$bucket]);$pdo->commit();
    } catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();throw $ex;}
}
function client_ip(): string { return (string)($_SERVER['REMOTE_ADDR']??'unknown'); }
function audit(string $action,mixed $id): void { sql('INSERT INTO x24_audit_logs(actor_id,action,record_id) VALUES (?,?,?)',[$_SESSION['uid']??null,$action,(string)$id]); }
function tracking_markup(): void {
    if(str_starts_with($_SERVER['REQUEST_URI']??'','/admin'))return;
    $value=sql('SELECT value FROM x24_settings WHERE name=?',['tracking'])->fetchColumn();$ids=$value?json_decode($value,true):[];
    if(!array_filter($ids?:[]))return;
    echo '<div id="analytics-config" hidden data-values="'.e(json_encode($ids)).'"></div><aside class="consent-banner" id="tracking-consent" aria-label="Quyền riêng tư" hidden><p>Cho phép đo lường truy cập và quảng cáo? Không gửi tên, điện thoại hay địa chỉ đặt xe đến analytics.</p><button class="button soft" data-consent="no">Từ chối</button><button class="button accent" data-consent="yes">Đồng ý</button></aside><button class="consent-settings" id="tracking-settings" hidden>Tùy chọn đo lường</button>';
}
function input_text(array $a,string $key,int $min,int $max): string { $v=trim((string)($a[$key]??''));$n=mb_strlen($v);if($n<$min||$n>$max)throw new InvalidArgumentException('Thông tin '.$key.' phải có '.$min.'–'.$max.' ký tự.');return $v; }
function trip_input(array $a): array {
    $r=sql('SELECT * FROM x24_routes WHERE slug=? AND published=1',[(string)($a['route']??'')])->fetch();if(!$r)throw new InvalidArgumentException('Vui lòng chọn tuyến hợp lệ.');
    $p=filter_var($a['passengers']??null,FILTER_VALIDATE_INT);$vehicle=filter_var($a['vehicle']??5,FILTER_VALIDATE_INT);$luggage=filter_var($a['luggage']??0,FILTER_VALIDATE_INT);$service=(string)($a['service']??'shared');
    if(!$p||$p<1||$p>7||!in_array($vehicle,[4,5,7],true)||!in_array($service,['shared','private'],true)||$luggage===false||$luggage<0||$luggage>10||($service==='private'&&$p>$vehicle))throw new InvalidArgumentException('Số người, loại xe hoặc hành lý chưa hợp lệ.');
    $raw=(string)($a['departure']??'');$dt=DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$raw);if(!$dt||$dt->format('Y-m-d\TH:i')!==$raw||$dt<=new DateTimeImmutable()||$dt>new DateTimeImmutable('+1 year'))throw new InvalidArgumentException('Chọn thời gian trong tương lai, không quá một năm.');
    $maps=d5_maps_input($a);$pickup=d5_map_address($a,'pickup',$maps['pickup']);$dropoff=d5_map_address($a,'dropoff',$maps['dropoff']);if(mb_strtolower($pickup)===mb_strtolower($dropoff))throw new InvalidArgumentException('Điểm đón và trả cần khác nhau.');
    return ['route'=>$r,'reverse'=>!empty($a['reverse'])&&$a['reverse']!=='false','round_trip'=>!empty($a['roundTrip'])&&$a['roundTrip']!=='false','service'=>$service,'passengers'=>$p,'vehicle'=>$vehicle,'luggage'=>$luggage,'pickup'=>$pickup,'dropoff'=>$dropoff,'map_points'=>$maps,'departure'=>$dt->format('Y-m-d H:i:s')];
}
function base_quote_trip(array $t): ?array {
    if($t['round_trip'])return null;
    $r=sql("SELECT min_price,max_price FROM x24_prices WHERE route_id=? AND reverse=? AND service=? AND passengers=? AND vehicle=? AND approved=1 AND verification_status='confirmed'",[$t['route']['id'],(int)$t['reverse'],$t['service'],$t['passengers'],$t['vehicle']])->fetch();
    return $r?['min'=>(int)$r['min_price'],'max'=>(int)$r['max_price'],'currency'=>'VND']:null;
}
function create_booking(array $a): array {
    $t=trip_input($a);$name=input_text($a,'name',2,100);$phone=preg_replace('/[\s.-]+/','',(string)($a['phone']??''));if(str_starts_with($phone,'+84'))$phone='0'.substr($phone,3);if(!preg_match('/^(0[35789][0-9]{8}|\+84[35789][0-9]{8})$/',$phone))throw new InvalidArgumentException('Số điện thoại Việt Nam chưa hợp lệ.');
    if(empty($a['consent']))throw new InvalidArgumentException('Vui lòng đồng ý để nhà xe liên hệ xử lý yêu cầu.');if(!empty($a['website']))throw new InvalidArgumentException('Yêu cầu không hợp lệ.');
    $key=(string)($a['requestKey']??'');if(!preg_match('/^[a-f0-9]{32,64}$/',$key))throw new InvalidArgumentException('Mã phiên gửi không hợp lệ.');
    $idempotency=hash_hmac('sha256',session_id().$key,config()['secret']);$existing=sql('SELECT code,price_snapshot FROM x24_bookings WHERE idempotency_key=?',[$idempotency])->fetch();if($existing)return ['code'=>$existing['code'],'price'=>$existing['price_snapshot']?json_decode($existing['price_snapshot'],true):null,'status'=>'pending'];
    rate_limit('booking-ip:'.client_ip(),15,3600);rate_limit('booking-phone:'.$phone,5,3600);
    $pdo=db();$pdo->beginTransaction();try {
        $price=quote_trip($t);$code='24H-'.strtoupper(bin2hex(random_bytes(6)));$route=$t['route'];$snapshot=$t['reverse']?$route['destination'].' – '.$route['origin']:$route['origin'].' – '.$route['destination'];
        sql('INSERT INTO x24_bookings(code,idempotency_key,route_id,route_snapshot,reverse,round_trip,service,passengers,vehicle,pickup,dropoff,departure,luggage,name,phone,note,internal_note,price_snapshot,consent_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,CURRENT_TIMESTAMP)',[$code,$idempotency,$route['id'],$snapshot,(int)$t['reverse'],(int)$t['round_trip'],$t['service'],$t['passengers'],$t['vehicle'],$t['pickup'],$t['dropoff'],$t['departure'],$t['luggage'],$name,$phone,input_text($a,'note',0,1000),'',$price?json_encode($price):null]);
        $bookingId=$pdo->lastInsertId();d5_maps_save((int)$bookingId,$t['map_points']);
        $zalo=trim((string)($a['zalo_phone']??''));$zalo=$zalo!==''?d5_phone($zalo):$phone;
        sql('UPDATE x24_bookings SET pickup_datetime=? WHERE id=?',[$t['departure'],$bookingId]);
        sql('INSERT INTO x24_customer_notification_preferences(booking_id,zalo_phone,consented,recipient_confirmed,consent_at) VALUES (?,?,?,0,?)',[$bookingId,$zalo,!empty($a['zalo_consent'])?1:0,!empty($a['zalo_consent'])?gmdate('Y-m-d H:i:s'):null]);
        sql('INSERT INTO x24_customers(name,phone) VALUES (?,?) ON DUPLICATE KEY UPDATE name=VALUES(name),deleted_at=NULL',[$name,$phone]);
        $customer=sql('SELECT id FROM x24_customers WHERE phone=?',[$phone])->fetchColumn();sql('UPDATE x24_bookings SET customer_id=? WHERE id=?',[$customer,$bookingId]);
        sql('INSERT INTO x24_booking_history(booking_id,new_status) VALUES (?,?)',[$bookingId,'pending']);
        sql('INSERT INTO x24_notifications(type,title,url) VALUES (?,?,?)',['booking','Yêu cầu mới '.$code,'/admin?tab=bookings&view='.$bookingId]);$pdo->commit();return ['code'=>$code,'price'=>$price,'status'=>'pending'];
    }catch(Throwable $ex){if($pdo->inTransaction())$pdo->rollBack();if($ex instanceof PDOException && $ex->getCode()==='23000'){ $r=sql('SELECT code,price_snapshot FROM x24_bookings WHERE idempotency_key=?',[$idempotency])->fetch();if($r)return ['code'=>$r['code'],'price'=>$r['price_snapshot']?json_decode($r['price_snapshot'],true):null,'status'=>'pending'];}throw $ex;}
}

require __DIR__.'/security.php';
require __DIR__.'/services.php';
require __DIR__.'/Dispatch/bootstrap.php';
