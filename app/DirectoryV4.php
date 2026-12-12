<?php
function hr_directory_rows(string $kind): array {
    return (setting('hr_directory_v4_'.$kind)['entries']??[])+hr_directory_defaults($kind);
}

function hr_directory_defaults(string $kind): array {
    if($kind!=='hotels') return [];
    $entries=[];
    foreach([
        'metropole'=>['Sofitel Legend Metropole Hanoi','15 Ngo Quyen Street, Hoan Kiem Ward','https://www.sofitel-legend-metropole-hanoi.com/location/'],
        'jw-marriott'=>['JW Marriott Hotel Hanoi','8 Do Duc Duc Road, Tu Liem Ward','https://www.marriott.com/en-us/hotels/hanjw-jw-marriott-hotel-hanoi/overview/'],
        'lotte-hanoi'=>['Lotte Hotel Hanoi','54 Lieu Giai Street, Giang Vo Ward','https://app.lottehotel.com/hanoi-hotel/en'],
        'capella'=>['Capella Hanoi','11 Le Phung Hieu Street, Hoan Kiem','https://capellahotels.com/en/capella-hanoi/contact-thank-you'],
        'ic-westlake'=>['InterContinental Hanoi Westlake','5 Tu Hoa Street, Tay Ho Ward','https://www.ihg.com/intercontinental/hotels/us/en/hanoi/hanhb/hoteldetail/directions'],
        'ic-landmark72'=>['InterContinental Hanoi Landmark72','Keangnam Hanoi Landmark Tower, Lot E6, Cau Giay New Urban Area','https://www.ihg.com/intercontinental/hotels/vn/vi/hanoi/hanha/hoteldetail/directions'],
        'melia'=>['Meliá Hanoi','44B Ly Thuong Kiet Street, Cua Nam Ward','https://www.melia.com/en/hotels/vietnam/hanoi/melia-hanoi'],
        'pan-pacific'=>['Pan Pacific Hanoi','1 Thanh Nien Road, Ba Dinh Ward','https://www.panpacific.com/en/hotels-and-resorts/pp-hanoi.html'],
    ] as $id=>[$name,$address,$source]) {
        $entries[$id]=['id'=>$id,'status'=>'published','name'=>$name,'address'=>$address,'source'=>$source,'city'=>'Hanoi','description'=>''];
    }
    return $entries;
}

function hr_directory_controller(string $path): bool {
    if($path==='/gallery') return hr_public_gallery();
    if(preg_match('~^/hotels/([a-z0-9-]{2,40})$~D',$path,$parts)) return hr_hotel_detail($parts[1]);
    $routes=['/hotels'=>'hotels','/partners'=>'partners','/admin/directory'=>'admin'];
    if(!isset($routes[$path])) return false;
    $kind=$routes[$path];
    if($kind==='admin') {
        hr_directory_admin();
        return true;
    }
    $title=$kind==='hotels'?'Hotel directory':'HanoiRide partners';
    $query=trim(substr((string)($_GET['q']??''),0,120));
    $city=trim(substr((string)($_GET['city']??''),0,100));
    $entries=array_filter(hr_directory_rows($kind),static function(array $row) use($query,$city): bool {
        return $row['status']==='published' && ($city===''||$row['city']===$city)
            && ($query===''||stripos($row['name'].' '.$row['city'].' '.$row['address'],$query)!==false);
    });
    v3_head($title);
    ?><section class="v3-content"><h1><?=e($title)?></h1>
    <?php if($kind==='hotels'): ?><p>Use this directory to find your hotel when planning a transfer. HanoiRide operates independently of the hotels listed here.</p>
    <form action="/hotels" method="get" class="journey-widget"><label>Hotel or district<input name="q" value="<?=e($query)?>" maxlength="120"></label><label>City<input name="city" value="<?=e($city)?>" maxlength="100"></label><button class="button">Find hotels</button></form><?php endif; ?>
    <?php if(!$entries): ?><p><?=$query!==''||$city!==''?'No matching listings.':'Verified listings will appear here when published.'?></p><?php endif; ?>
    <?php foreach($entries as $row): ?><article class="vehicle-result"><?php hr_directory_photo($row); ?><div><h2><?php if($kind==='hotels'): ?><a href="/hotels/<?=e($row['id'])?>"><?=e($row['name'])?></a><?php else: ?><?=e($row['name'])?><?php endif; ?></h2>
    <p><?=e($row['address'])?> <?=e($row['city'])?></p><p><?=nl2br(e($row['description']))?></p>
    <a href="<?=e($row['source'])?>" rel="noopener noreferrer">Official website</a>
    <?php if($kind==='hotels'): ?><p><a href="/booking?<?=e(http_build_query(['stay'=>$row['id'],'direction'=>'pickup']))?>">Book a ride to this hotel</a> · <a href="/booking?<?=e(http_build_query(['stay'=>$row['id'],'direction'=>'dropoff']))?>">Book a ride from this hotel</a></p><?php endif; ?>
    </div></article><?php endforeach; ?>
    <?php if($kind==='partners'): ?><p><a class="button" href="/partners/apply">Apply for a partnership</a></p><?php endif; ?>
    <p><?php hr_whatsapp_cta('', $kind==='hotels'?'Ask about your hotel transfer':'Discuss a partnership'); ?></p>
    </section><?php v3_footer();
    return true;
}

function hr_directory_photo(array $row): void {
    $image=$row['image']??'';
    if(!$image||empty($row['image_rights'])||!asset_path($image)) return;
    ?><figure class="directory-photo"><img src="<?=e($image)?>" width="720" height="480" loading="lazy" decoding="async" alt="<?=e($row['image_alt'])?>">
    <figcaption><?=e($row['image_credit'])?><?php if(!empty($row['image_source'])): ?> · <a href="<?=e($row['image_source'])?>" rel="noopener noreferrer">Photo source</a><?php endif; ?></figcaption></figure><?php
}

function hr_public_gallery(): bool {
    v3_head('HanoiRide photo gallery','See HanoiRide campaign imagery and photos approved for display in our hotel and partner directories.');
    ?><section class="v3-content"><h1>HanoiRide photo gallery</h1>
    <h2>Hanoi in photographs</h2><div class="directory-gallery"><?php hr_editorial_photo('noibai');hr_editorial_photo('hoankiem');hr_editorial_photo('vanmieu'); ?></div>
    <h2>Transfer campaign</h2><p>Illustrations of the arrival experience. Your confirmed vehicle and driver details come with your trip arrangements.</p>
    <div class="directory-gallery">
    <?php hr_campaign_driver_photo();hr_fleet_campaign(); ?>
    <?php foreach([
        ['/assets/images/hanoiride-arrival-050.webp','Vehicle at an illustrative airport pickup area'],
        ['/assets/images/hanoiride-city-050.webp','Illustrated hotel entrance framed by trees'],
    ] as [$src,$alt]): ?>
        <figure class="directory-photo"><img src="<?=e($src)?>" alt="<?=e($alt)?>" width="720" height="480" loading="lazy" decoding="async"><figcaption>HanoiRide campaign illustration · AI-generated</figcaption></figure>
    <?php endforeach; ?></div>
    <?php $approved=[];foreach(['hotels','partners'] as $kind) foreach(hr_directory_rows($kind) as $row) {
        if($row['status']==='published'&&!empty($row['image_rights'])&&!empty($row['image'])&&asset_path($row['image'])) $approved[]=$row;
    } ?>
    <?php if($approved): ?><h2>Directory photography</h2><div class="directory-gallery"><?php foreach($approved as $row) hr_directory_photo($row); ?></div><?php endif; ?>
    <p><a href="/hotels">Find your hotel</a> · <a href="/fleet">Compare vehicle categories</a></p>
    </section><?php v3_footer();
    return true;
}

function hr_hotel_detail(string $id): bool {
    $row=hr_directory_rows('hotels')[$id]??null;
    if(($row['status']??'')!=='published') {
        http_response_code(404);
        v3_head('Hotel not found');
        ?><section class="v3-content"><h1>Hotel not found</h1><p><a href="/hotels">Browse the hotel directory</a></p></section><?php
        v3_footer();
        return true;
    }
    v3_head($row['name'].' transfers', 'Plan a HanoiRide pickup or drop-off at '.$row['name'].' in '.$row['city'].'.');
    ?><section class="v3-content hotel-detail"><p><a href="/hotels">All hotels</a></p><h1><?=e($row['name'])?></h1>
    <p><?=e($row['address'])?>, <?=e($row['city'])?></p>
    <p><a class="button" href="/booking?stay=<?=e($id)?>&amp;direction=pickup">Book a ride to this hotel</a>
    <a class="button" href="/booking?stay=<?=e($id)?>&amp;direction=dropoff">Book a ride from this hotel</a></p>
    <?php hr_directory_photo($row); ?>
    <section class="v3-legal"><h2>Pickup and drop-off</h2>
    <p>Confirm which entrance your hotel recommends for vehicle access. If you are leaving from the hotel, include the lobby or pickup point in your booking notes.</p>
    <?php if($row['description']!==''): ?><p><?=nl2br(e($row['description']))?></p><?php endif; ?>
    <p>HanoiRide operates independently of this hotel. <a href="<?=e($row['source'])?>" rel="noopener noreferrer">Official hotel website</a></p></section>
    </section><?php v3_footer();
    return true;
}

function hr_directory_admin(): void {
    require_once __DIR__.'/admin-ui.php';
    $actor=require_admin('cms.manage');
    $kind=($_GET['kind']??'')==='partners'?'partners':'hotels';
    $url='/admin/directory?kind='.$kind;
    $rows=hr_directory_rows($kind);
    $error='';
    if($_SERVER['REQUEST_METHOD']==='POST') {
        try {
            verify_csrf();
        } catch(InvalidArgumentException $e) {
            http_response_code(400);
            admin_start($actor,'','CMS · Khách sạn và đối tác');
            flash_message($e->getMessage(),true);
            admin_end();
            return;
        }
        try {
            $id=(string)($_POST['id']??'');
            $status=(string)($_POST['status']??'draft');
            if(!in_array($status,['draft','published','archived'],true)) throw new InvalidArgumentException('Trạng thái không hợp lệ.');
            $entry=['status'=>$status];
            foreach(['name'=>150,'address'=>240,'city'=>100,'description'=>2500,'source'=>500] as $key=>$limit) {
                $entry[$key]=hr_text($_POST,$key,$key==='name'?2:0,$limit);
            }
            if($entry['source']!==''&&(!filter_var($entry['source'],FILTER_VALIDATE_URL)||parse_url($entry['source'],PHP_URL_SCHEME)!=='https')) throw new InvalidArgumentException('Website chính thức phải là địa chỉ HTTPS.');
            foreach(['image'=>300,'image_alt'=>180,'image_credit'=>200,'image_source'=>500,'place_id'=>256] as $key=>$max) {
                $entry[$key]=hr_text($_POST,$key,0,$max);
            }
            $entry['image_rights']=($_POST['image_rights']??'')==='1';
            if($entry['image']!==''&&(!asset_path($entry['image'])||$entry['image_alt']===''||$entry['image_credit']==='')) throw new InvalidArgumentException('Chọn ảnh trong thư viện và nhập mô tả cùng thông tin ghi công.');
            if($entry['image_source']!==''&&(!filter_var($entry['image_source'],FILTER_VALIDATE_URL)||parse_url($entry['image_source'],PHP_URL_SCHEME)!=='https')) throw new InvalidArgumentException('Nguồn ảnh phải dùng HTTPS.');
            if($entry['place_id']!==''&&!preg_match('/^[A-Za-z0-9_-]{10,256}$/D',$entry['place_id'])) throw new InvalidArgumentException('Google Place ID không hợp lệ.');
            if($status==='published'&&($entry['source']===''||empty($_POST['verified'])||($kind==='hotels'&&($entry['address']===''||$entry['city']==='')))) throw new InvalidArgumentException('Cần nguồn chính thức, xác minh nội dung và địa chỉ đầy đủ khi công khai khách sạn.');
            $pdo=db();
            $pdo->beginTransaction();
            try {
                $key='hr_directory_v4_'.$kind;
                sql('INSERT IGNORE INTO x24_settings(name,value) VALUES (?,?)',[$key,'{}']);
                $stored=json_decode(sql('SELECT value FROM x24_settings WHERE name=? FOR UPDATE',[$key])->fetchColumn(),true);
                $rows=($stored['entries']??[])+hr_directory_defaults($kind);
                if($id==='') {
                    if(count($rows)>=200) throw new InvalidArgumentException('Danh mục đã đạt giới hạn 200 mục.');
                    $id=bin2hex(random_bytes(12));
                } elseif(!isset($rows[$id])||!hash_equals(hash('sha256',d5_json($rows[$id])),(string)($_POST['revision']??''))) {
                    throw new InvalidArgumentException('Mục này đã được thay đổi. Tải lại trước khi chỉnh sửa.');
                }
                $rows[$id]=['id'=>$id]+$entry;
                save_setting($key,['entries'=>$rows]);
                audit('hanoiride_directory_'.$kind,$id);
                $pdo->commit();
            } catch(Throwable $e) {
                $pdo->rollBack();
                throw $e;
            }
            redirect($url.'&edit='.$id);
        } catch(InvalidArgumentException $e) {$error=$e->getMessage();}
    }
    $row=$rows[(string)($_GET['edit']??'')]??[];
    admin_start($actor,'','CMS · Khách sạn và đối tác');
    flash_message($error,true);
    ?><section class="panel"><p><a href="/admin/directory?kind=hotels">Khách sạn</a> · <a href="/admin/directory?kind=partners">Đối tác</a> · <a href="<?=e($url)?>">Thêm mục</a> · <a href="/<?=e($kind)?>">Xem danh mục công khai</a></p>
    <ul><?php foreach($rows as $item): ?><li><a href="<?=e($url.'&edit='.$item['id'])?>"><?=e($item['name'])?></a> · <?=e($item['status'])?></li><?php endforeach; ?></ul></section>
    <section class="panel"><h2><?=$row?'Chỉnh sửa mục':'Thêm mục'?></h2><form method="post" class="editor-grid"><?php csrf_field(); ?>
    <input type="hidden" name="id" value="<?=e($row['id']??'')?>"><input type="hidden" name="revision" value="<?=e(hash('sha256',d5_json($row)))?>">
    <?php foreach(['name'=>'Tên','address'=>'Địa chỉ và quận','city'=>'Thành phố','source'=>'Website chính thức (HTTPS)'] as $key=>$label): ?><label><?=e($label)?><input name="<?=e($key)?>" value="<?=e($row[$key]??'')?>" <?=$key==='name'?'required':''?>></label><?php endforeach; ?>
    <label>Mô tả<textarea name="description" maxlength="2500" rows="5"><?=e($row['description']??'')?></textarea></label>
    <?php if($kind==='hotels'): ?><label>Google Place ID đã xác minh (tùy chọn)<input name="place_id" maxlength="256" value="<?=e($row['place_id']??'')?>"></label><?php endif; ?>
    <div><span>Ảnh hồ sơ</span><?php image_field('image',$row['image']??''); ?></div>
    <?php foreach(['image_alt'=>'Mô tả ảnh','image_credit'=>'Ghi công / giấy phép ảnh','image_source'=>'Nguồn ảnh (HTTPS)'] as $field=>$label): ?><label><?=e($label)?><input name="<?=e($field)?>" value="<?=e($row[$field]??'')?>"></label><?php endforeach; ?>
    <label class="check"><input type="checkbox" name="image_rights" value="1" <?=!empty($row['image_rights'])?'checked':''?>>Đã xác minh quyền hiển thị ảnh này</label>
    <label>Trạng thái<select name="status"><?php foreach(['draft'=>'Bản nháp','published'=>'Công khai','archived'=>'Lưu trữ'] as $status=>$label): ?><option value="<?=e($status)?>" <?=($row['status']??'draft')===$status?'selected':''?>><?=e($label)?></option><?php endforeach; ?></select></label>
    <label class="check"><input type="checkbox" name="verified" value="1">Đã xác minh nguồn và có quyền công khai thông tin này</label><button class="button">Lưu mục</button></form></section><?php
    admin_end();
}

function hr_directory_booking_draft(array $draft): array {
    $id=(string)($_GET['stay']??$_GET['hotel']??'');
    $hotel=hr_directory_rows('hotels')[$id]??null;
    if(!$hotel||$hotel['status']!=='published') {
        $service=(string)($_GET['service']??'');
        return in_array($service,['city','intercity'],true)?['journey'=>$service]:$draft;
    }
    $direction=($_GET['direction']??'')==='dropoff'?'dropoff':'pickup';
    $point=($direction==='pickup'?'dropoff':'pickup');
    return ['journey'=>$direction,'currency'=>(int)v3_pricing()['vnd_per_usd']>0?'USD':'VND',
        $point=>['text'=>$hotel['name'].', '.$hotel['address'].', '.$hotel['city'],'place_id'=>$hotel['place_id']??'']];
}
