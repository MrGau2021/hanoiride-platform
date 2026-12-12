<?php
// Reject private routes before bootstrap, including protection probes rewritten here.
// Existing static private files still have to be denied by the web server.
$initialPath=rawurldecode(parse_url($_SERVER['REQUEST_URI']??'/',PHP_URL_PATH)?:'/');
if(preg_match('~^/(?:app|storage|config|database|resources|vendor|backups|logs|tests|install)(?:/|$)~i',$initialPath)){http_response_code(403);header('Cache-Control: no-store');header('X-Content-Type-Options: nosniff');exit('Forbidden');}
if(PHP_VERSION_ID<80200){http_response_code(503);exit('Hosting cần PHP 8.2 trở lên.');}
require __DIR__.'/app/bootstrap.php';
$path=rtrim(parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH)??'/','/')?:'/';
try {
 require __DIR__.'/app/Airport.php';
 if(hr_request_api($path))exit;
 require __DIR__.'/app/Experience.php';
 require __DIR__.'/app/PublicMetadataV4.php';
 require __DIR__.'/app/DesignCMS.php';
 require __DIR__.'/app/WelcomeSign.php';
 require __DIR__.'/app/BookingV3.php';
 require __DIR__.'/app/BankTransferV4.php';
 require __DIR__.'/app/WhatsAppWebhook.php';
 require __DIR__.'/app/WhatsAppAdmin.php';
 if(hr_wa_webhook($path)||hr_wa_admin($path))exit;
 require __DIR__.'/app/BookingV3View.php';
 require __DIR__.'/app/OfficeV4.php';
 require __DIR__.'/app/FleetV4.php';
 require __DIR__.'/app/SiteFooterV4.php';
 require __DIR__.'/app/BookingV3Admin.php';
 require __DIR__.'/app/V3TripLinks.php';
 require __DIR__.'/app/V3Confirmation.php';
 require __DIR__.'/app/EditorialPhotosV4.php';
 require __DIR__.'/app/DirectoryV4.php';
 require __DIR__.'/app/PartnerEnquiriesV4.php';
 if(hr_partner_enquiries($path))exit;
 if(hr_directory_controller($path)||hr_fleet_page($path))exit;
 require __DIR__.'/app/TravelServicesV4.php';
 if(hr_travel_service_page($path))exit;
 require __DIR__.'/app/RouteDirectoryV4.php';
 if(hr_crawler_controller($path))exit;
 if(hr_route_directory($path))exit;
 require __DIR__.'/app/TravelGuideV4.php';
 require __DIR__.'/app/GuestReviewsV4.php';
 if(hr_travel_guide_controller($path)||hr_guest_review_controller($path))exit;
 require __DIR__.'/app/HelpV4.php';
 if(hr_help_v4($path))exit;
 if(v3_maps_legal($path))exit;
 if(v3_admin_controller($path))exit;
 if(v3_api($path))exit;
 if(v3_public_controller($path))exit;
 if(hr_welcome_sign($path))exit;
 $publicAliases=['/dat-xe'=>'/booking','/doi-xe'=>'/fleet','/lien-he'=>'/contact','/bang-gia'=>'/booking','/tuyen-xe'=>'/airport-transfers','/dich-vu'=>'/airport-transfers'];
 if(isset($publicAliases[$path]))redirect($publicAliases[$path]);
 if(d5_private_trip_controller($path))exit;
 if(hr_experience($path))exit;
 if($path==='/api/webhooks/zachat'){header('Cache-Control: no-store');if($_SERVER['REQUEST_METHOD']!=='POST')json_out(['error'=>'POST required'],405);if((int)($_SERVER['CONTENT_LENGTH']??0)>65536)json_out(['error'=>'Payload too large'],413);$raw=file_get_contents('php://input',false,null,0,65537);try{json_out(d5_zachat_webhook($raw,(string)($_SERVER['HTTP_X_ZACHAT_SIGNATURE']??''),(string)($_SERVER['HTTP_X_ZACHAT_TIMESTAMP']??''),(string)($_SERVER['HTTP_X_ZACHAT_DELIVERY']??''),(string)($_SERVER['HTTP_X_ZACHAT_EVENT']??'')));}catch(InvalidArgumentException){json_out(['error'=>'Webhook rejected'],403);}catch(Throwable $error){error_log('ZaChat webhook failed: '.get_class($error));json_out(['error'=>'Webhook unavailable'],503);}}
 if($path==='/api/webhooks/zalo'){
   header('Cache-Control: no-store');if($_SERVER['REQUEST_METHOD']!=='POST')json_out(['error'=>'POST required'],405);
   if((int)($_SERVER['CONTENT_LENGTH']??0)>65536)json_out(['error'=>'Payload too large'],413);
   $raw=file_get_contents('php://input',false,null,0,65537);if(strlen($raw)>65536)json_out(['error'=>'Payload too large'],413);
   try{json_out(d5_zalo_webhook($raw,(string)($_SERVER['HTTP_X_ZEVENT_SIGNATURE']??''),(string)($_SERVER['HTTP_X_ZEVENT_SERVER']??'')));}catch(InvalidArgumentException){json_out(['error'=>'Receipt rejected'],403);}catch(Throwable $ex){error_log('Zalo receipt processing failed: '.get_class($ex));json_out(['error'=>'Receipt unavailable'],503);}
 }
 if(preg_match('~^/media/([0-9]+)/(original|thumb|medium|large)$~',$path,$media))serve_media((int)$media[1],$media[2]);
 if($path==='/api/health'){header('Cache-Control: no-store');try{sql('SELECT 1');json_out(['status'=>'ok']);}catch(Throwable){json_out(['status'=>'unavailable'],503);}}
 if(in_array($path,['/api/price','/api/bookings','/api/contact'],true)){
   if($_SERVER['REQUEST_METHOD']!=='POST')json_out(['error'=>'Chỉ hỗ trợ POST'],405);
   try { if((int)($_SERVER['CONTENT_LENGTH']??0)>20000)json_out(['error'=>'Yêu cầu quá lớn'],413);verify_csrf();$a=json_decode(file_get_contents('php://input'),true,32,JSON_THROW_ON_ERROR);if(!is_array($a))throw new InvalidArgumentException('Dữ liệu chưa hợp lệ.');
     if($path==='/api/contact')json_out(contact_submit($a),201);if($path==='/api/price'){rate_limit('price:'.client_ip(),120,600);$t=trip_input($a);json_out(['price'=>quote_trip($t),'pickup'=>$t['pickup'],'dropoff'=>$t['dropoff']]);}$result=create_booking($a);try{optional_booking_email($result['code']);}catch(Throwable $ex){error_log('Optional notification failed');}json_out($result,201);
   }catch(InvalidArgumentException|JsonException $ex){json_out(['error'=>$ex instanceof JsonException?'Dữ liệu chưa hợp lệ.':$ex->getMessage()],422);}catch(Throwable $ex){error_log('24H booking API: '.$ex->getMessage());json_out(['error'=>'Không thể lưu yêu cầu. Vui lòng thử lại hoặc gọi 0922 399 222.'],503);}
 }
 $redirect=sql('SELECT destination,status FROM x24_redirects WHERE source=? AND published=1 AND deleted_at IS NULL',[$path])->fetch();if($redirect){header('Location: '.$redirect['destination'],true,(int)$redirect['status']);exit;}
 if($path==='/robots.txt'){header('Content-Type: text/plain; charset=utf-8');$b=brand();echo !empty($b['launchApproved'])?"User-agent: *\nDisallow: /admin\nDisallow: /api/\nDisallow: /install/\nSitemap: ".config()['site_url']."/sitemap.xml":"User-agent: *\nDisallow: /\n";exit;}
 if($path==='/sitemap.xml'){header('Content-Type: application/xml; charset=utf-8');$paths=['/','/tuyen-xe','/bang-gia','/dat-xe','/doi-xe','/tin-tuc','/lien-he','/dich-vu','/faq'];foreach(sql('SELECT slug FROM x24_pages WHERE published=1')->fetchAll() as $r)$paths[]='/'.$r['slug'];foreach(routes() as $r)$paths[]='/tuyen-xe/'.$r['slug'];foreach(sql('SELECT slug FROM x24_service_types WHERE published=1 AND deleted_at IS NULL')->fetchAll() as $r)$paths[]='/dich-vu/'.$r['slug'];foreach(sql('SELECT slug FROM x24_posts WHERE published=1')->fetchAll() as $r)$paths[]='/tin-tuc/'.$r['slug'];echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';foreach($paths as $p)echo '<url><loc>'.e(config()['site_url'].$p).'</loc></url>';echo '</urlset>';exit;}
 require __DIR__.'/app/views.php';require __DIR__.'/app/pages.php';
 if(str_starts_with($path,'/admin')){header('Cache-Control: no-store');header('X-Robots-Tag: noindex, nofollow');require __DIR__.'/app/admin.php';exit;}
 ob_start();
 $p=null;$r=null;$post=null;$title='Xe Ghép Hà Nội Hà Nam Nội Bài';
 $known=['/','/dat-xe','/tuyen-xe','/bang-gia','/doi-xe','/lien-he','/tin-tuc','/dich-vu','/faq'];
 $service=null;if(str_starts_with($path,'/dich-vu/')){$service=sql('SELECT * FROM x24_service_types WHERE slug=? AND published=1 AND deleted_at IS NULL',[substr($path,9)])->fetch();$title=$service?$service['name']:'Không tìm thấy trang';}
 elseif(str_starts_with($path,'/tuyen-xe/')){$r=sql('SELECT * FROM x24_routes WHERE slug=? AND published=1',[substr($path,10)])->fetch();$title=$r?'Xe ghép '.$r['origin'].' – '.$r['destination']:'Không tìm thấy trang';}
 elseif(str_starts_with($path,'/tin-tuc/')){$post=sql('SELECT * FROM x24_posts WHERE slug=? AND published=1',[substr($path,9)])->fetch();$title=$post?$post['title']:'Không tìm thấy trang';}
 elseif(!in_array($path,$known,true)){$p=sql('SELECT * FROM x24_pages WHERE slug=? AND published=1',[ltrim($path,'/')])->fetch();$title=$p?$p['title']:'Không tìm thấy trang';}
 else $title=['/dat-xe'=>'Đặt xe','/tuyen-xe'=>'Tuyến xe','/bang-gia'=>'Bảng giá và báo giá','/doi-xe'=>'Phương tiện','/lien-he'=>'Liên hệ','/tin-tuc'=>'Cẩm nang di chuyển','/dich-vu'=>'Dịch vụ vận chuyển','/faq'=>'Câu hỏi thường gặp'][$path]??$title;
 $missing=!in_array($path,$known,true)&&!$p&&!$r&&!$post&&!$service;if($missing)http_response_code(404);header_view($title,$path,$p['description']??$r['description']??$post['description']??'');
 if($path==='/')home();elseif($path==='/dat-xe')booking_page();elseif($path==='/tuyen-xe'){banner('Chọn tuyến cho hành trình của bạn.','Hà Nội, Hà Nam và Nội Bài. Điểm đón trả và giờ đón được xác nhận theo yêu cầu.');echo '<section class="container section"><h2 class="sr-only">Danh sách tuyến</h2>';route_rows(true);echo '</section>';}
 elseif($path==='/bang-gia'){banner('Minh bạch trước mỗi hành trình.','Giá công khai chỉ gồm mức đã xác nhận. Chưa có giá? Hãy gửi yêu cầu tư vấn.');echo '<section class="container section">';pricing();echo '</section>';final_cta();}
 elseif($path==='/doi-xe'){banner('Phù hợp với từng chuyến đi.','Phương tiện thực tế, sức chứa và hành lý được xác nhận trước chuyến.');echo '<section class="container section"><h2 class="sr-only">Lựa chọn phương tiện</h2>';fleet();echo '<p class="notice">Ảnh concept AI được ghi rõ; không trình bày như đội xe thực tế.</p></section>';}
 elseif($path==='/lien-he')contact_page();elseif($path==='/dich-vu'){banner('Lựa chọn cho mỗi hành trình.','Xe ghép, xe riêng và đưa đón sân bay theo nhu cầu.');services_markup();}elseif($path==='/faq'){banner('Giải đáp cùng XE GHÉP 24H.','Thông tin cần biết trước khi gửi yêu cầu đặt xe.');faq();}elseif($service){banner($service['name'],$service['description']);echo '<section class="container section prose"><img src="'.e($service['image_path']).'" width="1000" height="650" alt="Ảnh AI minh họa dịch vụ"><h2>Tư vấn theo hành trình của bạn</h2><p>'.e($service['description']).'</p><a class="button accent" href="/dat-xe">Gửi yêu cầu tư vấn</a></section>';final_cta();}elseif($p)content_page($p);elseif($r)route_page($r);elseif($post){banner($post['title'],$post['description']);echo '<article class="container section prose article-body">'.e($post['body']).'</article>';}
 elseif($path==='/tin-tuc'){banner('Cẩm nang cho mỗi hành trình.','Nội dung tư vấn được nhà xe kiểm tra và duyệt xuất bản.');echo '<section class="container section">';$posts=sql('SELECT * FROM x24_posts WHERE published=1 ORDER BY id DESC')->fetchAll();if(!$posts)echo '<div class="empty-state"><h2>Chưa có bài viết được xuất bản</h2><p>Các bài viết sẽ hiển thị sau khi kiểm tra và phê duyệt.</p></div>';foreach($posts as $post)echo '<article class="form-card"><h2><a href="/tin-tuc/'.e($post['slug']).'">'.e($post['title']).'</a></h2><p>'.e($post['description']).'</p></article>';echo '</section>';}
 else {banner('Đổi hướng một chút, hành trình vẫn tiếp tục.','Trang bạn tìm không tồn tại hoặc đã được thay đổi.');echo '<section class="container section"><a class="button accent" href="/">Về trang chủ</a></section>';}
 footer_view();echo public_image_metadata(ob_get_clean());
}catch(Throwable $ex){error_log('HanoiRide application error: '.$ex->getMessage());http_response_code(503);header('Cache-Control: no-store');header('X-Robots-Tag: noindex, nofollow');echo '<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Temporarily unavailable | HanoiRide</title><link rel="stylesheet" href="/assets/pass.css"><main class="pass"><header><a class="wordmark" href="/">hanoiride.</a></header><section><h1>A pause in the journey.</h1><p>We could not complete your request. Please try again shortly. A request is saved only when you receive its reference.</p><a href="/" class="button">Return to HanoiRide</a></section></main></html>';}
