<?php
function admin_user(): ?array {
    if(empty($_SESSION['uid'])||empty($_SESSION['auth_token']))return null;
    $now=time();$u=sql('SELECT u.*,s.id AS session_record,s.last_seen,s.expires_at FROM x24_users u JOIN x24_admin_sessions s ON s.user_id=u.id WHERE u.id=? AND u.active=1 AND u.deleted_at IS NULL AND s.token_hash=? AND s.auth_version=u.auth_version AND s.revoked_at IS NULL',[$_SESSION['uid'],hash('sha256',$_SESSION['auth_token'])])->fetch();
    if(!$u||(int)$u['expires_at']<$now||$now-(int)$u['last_seen']>1800){unset($_SESSION['uid'],$_SESSION['auth_token']);return null;}
    sql('UPDATE x24_admin_sessions SET last_seen=? WHERE id=?',[$now,$u['session_record']]);unset($u['password_hash']);return $u;
}
function can(string $permission,?array $user=null): bool {
    $user=$user??admin_user();if(!$user)return false;
    return (bool)sql('SELECT 1 FROM x24_role_permissions WHERE role_id=? AND permission=?',[$user['role_id'],$permission])->fetchColumn();
}
function require_admin(string $permission='dashboard.view'): array {
    $u=admin_user();if(!$u)redirect('/admin');if(!can($permission,$u)){http_response_code(403);throw new InvalidArgumentException('Tài khoản không có quyền thực hiện chức năng này.');}return $u;
}
function login_admin(string $account,string $password): void {
    $account=mb_strtolower(trim($account));if(mb_strlen($account)>190||strlen($password)>128)throw new InvalidArgumentException('Thông tin đăng nhập chưa hợp lệ.');
    rate_limit('login-ip:'.client_ip(),20,900);rate_limit('login-account:'.$account,10,900);
    $u=sql('SELECT * FROM x24_users WHERE (lower(username)=? OR lower(email)=?) AND active=1 AND deleted_at IS NULL',[$account,$account])->fetch();
    $valid=$u&&password_verify($password,$u['password_hash']);
    sql('INSERT INTO x24_login_attempts(account_hash,ip_hash,success) VALUES (?,?,?)',[hash_hmac('sha256',$account,config()['secret']),hash_hmac('sha256',client_ip(),config()['secret']),(int)$valid]);
    if(!$valid){usleep(150000);throw new InvalidArgumentException('Tên đăng nhập hoặc mật khẩu chưa đúng.');}
    if(password_needs_rehash($u['password_hash'],PASSWORD_DEFAULT))sql('UPDATE x24_users SET password_hash=? WHERE id=?',[password_hash($password,PASSWORD_DEFAULT),$u['id']]);
    session_regenerate_id(true);$_SESSION['uid']=$u['id'];$_SESSION['auth_token']=bin2hex(random_bytes(32));$_SESSION['csrf']=bin2hex(random_bytes(32));
    sql('INSERT INTO x24_admin_sessions(id,user_id,token_hash,auth_version,ip_hash,user_agent,last_seen,expires_at) VALUES (?,?,?,?,?,?,?,?)',[bin2hex(random_bytes(16)),$u['id'],hash('sha256',$_SESSION['auth_token']),$u['auth_version'],hash_hmac('sha256',client_ip(),config()['secret']),mb_substr((string)($_SERVER['HTTP_USER_AGENT']??''),0,300),time(),time()+28800]);audit('login',$u['id']);
}
function logout_admin(): void {
    if(!empty($_SESSION['auth_token']))sql('UPDATE x24_admin_sessions SET revoked_at=? WHERE token_hash=?',[time(),hash('sha256',$_SESSION['auth_token'])]);$_SESSION=[];session_regenerate_id(true);
}
function change_password(array $user,string $old,string $new): void {
    $hash=sql('SELECT password_hash FROM x24_users WHERE id=?',[$user['id']])->fetchColumn();
    if(!password_verify($old,$hash)||strlen($new)<12||strlen($new)>128)throw new InvalidArgumentException('Kiểm tra mật khẩu hiện tại; mật khẩu mới phải dài 12–128 ký tự.');
    db()->beginTransaction();try{sql('UPDATE x24_users SET password_hash=?,auth_version=auth_version+1 WHERE id=?',[password_hash($new,PASSWORD_DEFAULT),$user['id']]);sql('UPDATE x24_admin_sessions SET revoked_at=? WHERE user_id=?',[time(),$user['id']]);audit('password_change',$user['id']);db()->commit();}catch(Throwable $ex){db()->rollBack();throw $ex;}logout_admin();
}
function safe_url(string $url,bool $local=false): bool {
    if(preg_match('~^/(?!/)[a-zA-Z0-9_/?=&%#.,+\-]*$~',$url))return true;
    if($local)return false;
    return (bool)filter_var($url,FILTER_VALIDATE_URL)&&str_starts_with($url,'https://')&&!preg_match('/[\r\n]/',$url);
}
function asset_path(string $url): bool {
    if(preg_match('~^/media/([0-9]+)/(original|thumb|medium|large)$~',$url,$m))return (bool)sql("SELECT id FROM x24_media WHERE id=? AND deleted_at IS NULL AND visibility='public'",[(int)$m[1]])->fetchColumn();
    return (bool)preg_match('~^/(?:images|brand)/[a-zA-Z0-9/_-]+\.(?:webp|png|jpe?g|svg|ico)$~',$url)&&is_file(ROOT.$url)&&(!str_ends_with($url,'.svg')||str_starts_with($url,'/brand/'));
}
function log_exception(Throwable $ex,string $area): string { $id=bin2hex(random_bytes(6));error_log($id.' '.$area.': '.$ex->getMessage());return 'Không thể xử lý yêu cầu. Mã hỗ trợ: '.$id.'. Vui lòng thử lại hoặc liên hệ nhà xe.'; }
function encrypt_secret(string $value): string { $iv=random_bytes(12);$tag='';$encrypted=openssl_encrypt($value,'aes-256-gcm',hex2bin(config()['secret']),OPENSSL_RAW_DATA,$iv,$tag);if($encrypted===false)throw new RuntimeException('Cannot encrypt secret');return base64_encode($iv.$tag.$encrypted); }
function decrypt_secret(string $value): string { $raw=base64_decode($value,true);if($raw===false||strlen($raw)<28)return '';return openssl_decrypt(substr($raw,28),'aes-256-gcm',hex2bin(config()['secret']),OPENSSL_RAW_DATA,substr($raw,0,12),substr($raw,12,16))?:''; }
