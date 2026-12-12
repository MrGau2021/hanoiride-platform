<?php
require __DIR__.'/cms.php';require __DIR__.'/admin-ui.php';require __DIR__.'/admin-actions.php';require __DIR__.'/panels.php';require __DIR__.'/settings-panels.php';require __DIR__.'/media-panel.php';
if($path==='/admin/media-api')media_api();
if($path==='/admin/dispatch-api')d5_api();
if(isset(d5_routes()[$path]))$_GET['tab']=d5_routes()[$path];
if(admin_user()&&isset(d5_admin_tabs()[$_GET['tab']??''])){d5_console((string)$_GET['tab']);return;}
$resources=require __DIR__.'/resources.php';$tabs=admin_tabs();$tab=(string)($_GET['tab']??'dashboard');if(!isset($tabs[$tab]))$tab='dashboard';$error='';$flash=$_SESSION['admin_flash']??'';unset($_SESSION['admin_flash']);
try{
    if($_SERVER['REQUEST_METHOD']==='POST'){
        verify_csrf();if(($_POST['op']??'')==='login'){login_admin((string)($_POST['account']??''),(string)($_POST['password']??''));redirect('/admin');}
        $user=require_admin($tabs[$tab][1]);$flash=admin_action($tab,$resources,$user);$_SESSION['admin_flash']=$flash;$destination='/admin?tab='.rawurlencode($tab);if(in_array($_POST['op']??'',['booking_status','customer_note','customer_hide','customer_anonymize','message_status'],true))$destination.='&view='.(int)($_POST['id']??0);redirect($destination);
    }
}catch(InvalidArgumentException $ex){$error=$ex->getMessage();}catch(Throwable $ex){$error=log_exception($ex,'admin');}
$user=admin_user();
if(!$user){
    admin_head('Đăng nhập quản trị');?><main class="admin-login" id="main"><a class="brand" href="/"><img src="/brand/hanoiride-admin-dark-v041.svg" width="252" height="70" alt="HanoiRide"></a><div class="login-heading"><span class="eyebrow">HANOIRIDE / QUẢN TRỊ</span><h1>Chào mừng trở lại.</h1><p>Đăng nhập để điều hành hành trình và quản lý website.</p></div><?php flash_message($error,true);if(isset($_GET['restored']))flash_message('Đã phục hồi dữ liệu. Hãy đăng nhập bằng tài khoản có trong backup.');if(isset($_GET['password_changed']))flash_message('Đã đổi mật khẩu và thu hồi các phiên đăng nhập.');?><form method="post" class="editor-grid"><?php csrf_field();?><input type="hidden" name="op" value="login"><label>Tên đăng nhập hoặc email<input name="account" required autocomplete="username" maxlength="190"></label><label>Mật khẩu<input name="password" type="password" required autocomplete="current-password" maxlength="128"></label><button class="button accent">Đăng nhập</button></form><p class="muted small">Phiên bản <?=e(admin_release_version())?></p><p class="muted small">Dùng thông tin trong file bàn giao riêng tư. Không có mật khẩu mặc định hoặc chức năng cấp quyền cho người truy cập đầu tiên.</p><a class="text-link" href="/">← Về website</a></main></body></html><?php return;
}
if(!can($tabs[$tab][1],$user)){http_response_code(403);admin_start($user,$tab,'Không đủ quyền');flash_message('Tài khoản không có quyền truy cập mục này.',true);admin_end();return;}
admin_start($user,$tab,$tabs[$tab][0]);flash_message($flash);flash_message($error,true);if(in_array($tab,['prices','pricing_surcharges','vehicle_types'],true))echo '<div class="notice" role="status">Mục này phục vụ dữ liệu tuyến và điều hành cũ. Giá và nhóm xe của booking V3 được quản lý tại <a href="/admin/pricing">Bảng giá & mô phỏng V3</a>; thay đổi tại đây không cập nhật giá V3.</div>';
try{
    if(isset($resources[$tab]))resource_view($tab,$resources[$tab]);
    else match($tab){
      'dashboard'=>dashboard_panel(),'bookings'=>booking_panel(),'customers'=>customers_panel(),'messages'=>messages_panel(),'media'=>media_panel(),'settings'=>brand_panel(),'home'=>home_panel(),'seo'=>seo_panel(),'tracking'=>tracking_panel(),'smtp'=>smtp_panel(),'backup'=>backup_panel(),'users'=>users_panel(),'logs'=>logs_panel(),'system'=>system_panel(),'account'=>account_panel($user),default=>null,
    };
}catch(InvalidArgumentException $ex){flash_message($ex->getMessage(),true);}catch(Throwable $ex){flash_message(log_exception($ex,'admin_view'),true);}
admin_end();
