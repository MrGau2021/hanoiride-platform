<?php
declare(strict_types=1);
define('ROOT',dirname(__DIR__));
define('STORAGE',ROOT.'/storage');
require_once __DIR__.'/Dispatch/Migration.php';
function unavailable(string $reason): never {
    http_response_code(503);header('Content-Type: text/html; charset=utf-8');header('Cache-Control: no-store');header('X-Robots-Tag: noindex');
    preg_match('/\[[A-Z-]+\]/',$reason,$supportCode);echo '<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Temporarily unavailable | HanoiRide</title><link rel="stylesheet" href="/assets/pass.css"><main class="pass"><header><a class="wordmark" href="/">hanoiride.</a></header><section><h1>A pause in the journey.</h1><p>This preview is temporarily unavailable. Please try again later.</p><p>Hosting owner: review the private application log and deployment guide. Existing data has not been reset. '.htmlspecialchars($supportCode[0]??'[BOOTSTRAP]',ENT_QUOTES,'UTF-8').'</p></section></main></html>';exit;
}
function atomic_write(string $file,string $data): void {
    $temporary=$file.'.'.bin2hex(random_bytes(6)).'.tmp';if(file_put_contents($temporary,$data,LOCK_EX)!==strlen($data))throw new RuntimeException('Cannot write private file');@chmod($temporary,0600);if(!rename($temporary,$file)){@unlink($temporary);throw new RuntimeException('Cannot publish private file');}
}
function protection_signature(): string {
    $s='probe-v2';foreach(['.htaccess','app/.htaccess','database/.htaccess','storage/.htaccess','config/.htaccess','resources/.htaccess','vendor/.htaccess','config/deployment.php'] as $p)$s.=is_file(ROOT.'/'.$p)?hash_file('sha256',ROOT.'/'.$p):'missing';return hash('sha256',$s);
}
function verify_private_http(): void {
    if(PHP_SAPI==='cli')return;
    $cache=STORAGE.'/private/protection.json';$signature=protection_signature();$previous=is_file($cache)?json_decode((string)file_get_contents($cache),true):null;
    if($previous&&hash_equals($signature,(string)($previous['signature']??''))&&time()-(int)($previous['checked_at']??0)<3600)return;
    $host=(string)($_SERVER['HTTP_HOST']??'');$address=(string)($_SERVER['SERVER_ADDR']??'');$port=(int)($_SERVER['SERVER_PORT']??0);
    if(!preg_match('/^[a-zA-Z0-9.\-]+(?::[0-9]{1,5})?$/',$host)||!filter_var($address,FILTER_VALIDATE_IP)||$port<1||$port>65535)throw new RuntimeException('Cannot establish a trusted server loopback check');
    $directories=['app','database','storage','config','resources','vendor'];foreach($directories as $directory)if(!is_file(ROOT.'/'.$directory.'/protection-probe.txt'))throw new RuntimeException('Missing protection probe: '.$directory);
    $tls=!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off';$targets=[['label'=>'server-listener','address'=>$address,'port'=>$port,'tls'=>$tls,'host'=>$host]];
    // The HTTP fallback carries only nonsecret probe paths, never cookies or credentials.
    if($tls)$targets[]=['label'=>'server-http','address'=>$address,'port'=>80,'tls'=>false,'host'=>$host];
    $deployment=require ROOT.'/config/deployment.php';$canonical=parse_url($deployment['site_url']);
    if(($canonical['scheme']??'')==='https'&&preg_match('/^[A-Za-z0-9.-]+$/',$canonical['host']??'')&&strcasecmp(explode(':',$host)[0],$canonical['host'])===0)$targets[]=['label'=>'configured-https','address'=>$canonical['host'],'port'=>(int)($canonical['port']??443),'tls'=>true,'host'=>$canonical['host']];
    $deadline=microtime(true)+12;$failures=[];
    foreach($targets as $target){$passed=true;$context=stream_context_create(['ssl'=>['verify_peer'=>true,'verify_peer_name'=>true,'peer_name'=>explode(':',$target['host'])[0],'SNI_enabled'=>true]]);
        foreach($directories as $directory){$remaining=$deadline-microtime(true);if($remaining<=0){$passed=false;$failures[]='probe deadline';break;}
            $destination=(str_contains($target['address'],':')?'['.$target['address'].']':$target['address']);$socket=@stream_socket_client(($target['tls']?'tls':'tcp').'://'.$destination.':'.$target['port'],$errno,$error,min(2,$remaining),STREAM_CLIENT_CONNECT,$context);
            if(!$socket){$failures[]=$target['label'].' connection failed ('.$errno.')';$passed=false;break;}stream_set_timeout($socket,2);
            fwrite($socket,"GET /$directory/protection-probe.txt HTTP/1.1\r\nHost: ".$target['host']."\r\nConnection: close\r\nUser-Agent: Transfer24H-ProtectionCheck\r\n\r\n");$status=fgets($socket,1024);fclose($socket);
            if(!is_string($status)||!preg_match('~^HTTP/\d(?:\.\d)?\s+([0-9]{3})\b~',$status,$match)){$failures[]=$target['label'].' invalid response';$passed=false;break;}
            $code=(int)$match[1];if($code>=200&&$code<300)throw new RuntimeException('Private file exposed: '.$directory.' via '.$target['label'].' HTTP '.$code);
            if(!in_array($code,[403,404],true)){$failures[]=$target['label'].' HTTP '.$code;$passed=false;break;}
        }
        if($passed){atomic_write($cache,json_encode(['signature'=>$signature,'checked_at'=>time(),'transport'=>$target['label']]));return;}
    }
    throw new RuntimeException('Private HTTP check connection failed: '.implode('; ',array_unique($failures)));
}
function mysql_connect(): PDO {
    $c=require ROOT.'/config/database.php';
    foreach(['host','database','username','password'] as $key)if(!is_string($c[$key]??null)||$c[$key]===''||str_contains($c[$key],'_CPANEL')||$c[$key]==='MAT_KHAU_DATABASE')throw new RuntimeException('Database configuration missing');
    if(!preg_match('/^[A-Za-z0-9_.:-]+$/',$c['host'])||!preg_match('/^[A-Za-z0-9_$-]+$/',$c['database'])||!is_numeric($c['port']??3306))throw new RuntimeException('Database configuration invalid');
    $pdo=new PDO('mysql:host='.$c['host'].';port='.(int)($c['port']??3306).';dbname='.$c['database'].';charset=utf8mb4',$c['username'],$c['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_TIMEOUT=>5]);
    $pdo->exec("SET time_zone='+00:00'");$pdo->exec('SET SESSION innodb_lock_wait_timeout=8');$pdo->exec('SET SESSION foreign_key_checks=1');$pdo->exec("SET SESSION sql_mode='STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'");return $pdo;
}
function bootstrap_failure_message(Throwable $error,string $stage): string {
    if($stage==='protection')return '[HOST-PROTECTION] Chưa xác minh được HTTP bảo vệ thư mục nội bộ. Kiểm tra .htaccess và nhờ hosting cho phép PHP kết nối loopback HTTP/TLS tới chính website. Đây là bước trước khi kết nối MySQL; không cần import lại SQL cho lỗi này.';
    if($error instanceof ParseError&&$stage==='database')return '[DB-CONFIG-SYNTAX] File config/database.php có lỗi cú pháp PHP. Kiểm tra dấu nháy, dấu phẩy và ký tự đặc biệt trong mật khẩu.';
    if($error instanceof PDOException){$code=(int)($error->errorInfo[1]??0);return match($code){
        1045=>'[DB-AUTH] MySQL từ chối đăng nhập. Kiểm tra username/mật khẩu USER MYSQL và host trong config/database.php.',
        1044=>'[DB-PERMISSION] User MySQL chưa có quyền vào database. Gán đúng user vào database trong cPanel.',
        1049=>'[DB-NAME] Database chưa tồn tại hoặc tên chưa đúng. Dùng tên đầy đủ có tiền tố cPanel.',
        1146=>'[DB-TABLES] Thiếu bảng trong database đang kết nối. Kiểm tra đúng database đã import SQL bản MySQL 5.0.',
        2002,2003=>'[DB-CONNECTION] Chưa kết nối được máy chủ MySQL. Kiểm tra host/port và dịch vụ MySQL với hosting.',
        default=>$stage==='schema'?'[DB-SCHEMA] Không đọc được cấu trúc database. Xem storage/logs/application.log để biết lỗi cụ thể.':'[DB-QUERY] MySQL báo lỗi khi kết nối hoặc cấu hình phiên. Xem storage/logs/application.log để biết lỗi cụ thể.'
    };}
    return match($stage){'database'=>'[DB-CONFIG] Kiểm tra các giá trị và định dạng trong config/database.php; không để placeholder.','schema'=>'[DB-VERSION] Database không đúng bộ SQL MySQL phiên bản 5.0. Kiểm tra database đang chọn và bảng x24_schema_migrations; không xóa hoặc import đè dữ liệu hiện có.','storage','runtime'=>'[STORAGE-WRITE] PHP chưa ghi được khóa hoặc cấu hình riêng trong storage. Kiểm tra quyền sở hữu thư mục với hosting.',default=>'[BOOTSTRAP] Chưa thể khởi động an toàn. Xem storage/logs/application.log.'};
}
function bootstrap_mysql(): void {
    if(PHP_VERSION_ID<80200)unavailable('Yêu cầu PHP 8.2 trở lên.');
    foreach(['pdo','pdo_mysql','fileinfo','mbstring','openssl'] as $ext)if(!extension_loaded($ext))unavailable('Hosting chưa bật extension '.$ext.'. Bản này sử dụng MySQL, không yêu cầu PDO_SQLITE.');
    foreach(['cache','logs','sessions','backups','locks','private','media'] as $dir){$path=STORAGE.'/'.$dir;if(!is_dir($path)&&!@mkdir($path,0700,true)&&!is_dir($path))unavailable('PHP chưa có quyền ghi storage; không dùng chmod 777.');}
    ini_set('log_errors','1');ini_set('error_log',STORAGE.'/logs/application.log');ini_set('display_errors','0');
    $guard=fopen(STORAGE.'/locks/bootstrap.lock','c+');$locked=false;$deadline=microtime(true)+2;
    if($guard)do{$locked=flock($guard,LOCK_EX|LOCK_NB);if(!$locked)usleep(25000);}while(!$locked&&microtime(true)<$deadline);
    if(!$locked){if(is_resource($guard))fclose($guard);unavailable('[BOOT-LOCK] Một yêu cầu khác đang kiểm tra hosting. Hãy thử lại sau vài giây; không xóa file khóa khi website đang chạy.');}
    $stage='protection';
    try {
        verify_private_http();
        $stage='storage';
        $dataLock=fopen(STORAGE.'/locks/data.lock','c+');if(!$dataLock||!flock($dataLock,LOCK_SH))throw new RuntimeException('Data lock failed');$GLOBALS['data_lock']=$dataLock;register_shutdown_function(static function()use($dataLock){if(is_resource($dataLock)){flock($dataLock,LOCK_UN);fclose($dataLock);}});
        $stage='database';$p=mysql_connect();$stage='schema';$version=(int)$p->query('SELECT MAX(version) FROM x24_schema_migrations')->fetchColumn();$brand=$p->query("SELECT value FROM x24_meta WHERE name='brand_key'")->fetchColumn();$engine=$p->query("SELECT value FROM x24_meta WHERE name='database_engine'")->fetchColumn();
        if(!in_array($version,[5,6],true)||$brand!=='hanoiride'||$engine!=='mysql')throw new RuntimeException('Database version does not match this MySQL release');$GLOBALS['pdo']=$p;
        $stage='runtime';if(!is_file(STORAGE.'/private/runtime.php')){$deployment=require ROOT.'/config/deployment.php';atomic_write(STORAGE.'/private/runtime.php',"<?php\nreturn ".var_export(['secret'=>bin2hex(random_bytes(32)),'site_url'=>$deployment['site_url'],'instance_id'=>bin2hex(random_bytes(16))],true).";\n");}
        $stage='migration';dispatch_migrate($p);
        if(!is_file(STORAGE.'/private/installed.lock'))atomic_write(STORAGE.'/private/installed.lock',date(DATE_ATOM));
    }catch(Throwable $ex){error_log('MySQL bootstrap ['.$stage.']: '.($ex instanceof ParseError?'PHP config syntax error at line '.$ex->getLine():$ex->getMessage()));unavailable(bootstrap_failure_message($ex,$stage));}
    finally{flock($guard,LOCK_UN);fclose($guard);}
}
if(!defined('ZERO_BUILD'))bootstrap_mysql();
