<?php
function hr_partner_fields(): array {
    return [
        'company'=>['Company',150,true], 'country'=>['Country',100,true],
        'person'=>['Contact name',120,true], 'role'=>['Job title',100,false],
        'email'=>['Work email',190,true], 'phone'=>['Phone',32,false],
        'whatsapp'=>['WhatsApp',32,false], 'website'=>['Company website',250,false],
        'volume'=>['Estimated trips per month',60,false], 'services'=>['Services of interest',300,false],
        'requirements'=>['Operational requirements',1000,false], 'message'=>['Tell us about your request',1800,true],
    ];
}

function hr_partner_enquiries(string $path): bool {
    if(!in_array($path,['/partners/apply','/admin/partner-enquiries'],true)) return false;
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex, nofollow');
    if($path==='/admin/partner-enquiries') {
        hr_partner_admin();
        return true;
    }
    $types=['Hotel','Travel agency','Tour operator','Corporate','Other'];
    $error='';
    if($_SERVER['REQUEST_METHOD']==='POST') {
        try {
            verify_csrf();
            $data=[];
            foreach(hr_partner_fields() as $key=>[$label,$max,$required]) {
                $data[$key]=hr_text($_POST,$key,$required?1:0,$max);
            }
            $data['type']=(string)($_POST['type']??'');
            if(!in_array($data['type'],$types,true)||!filter_var($data['email'],FILTER_VALIDATE_EMAIL)||($_POST['consent']??'')!=='1') throw new InvalidArgumentException('Check your organisation type, work email and consent.');
            if($data['website']!==''&&(!filter_var($data['website'],FILTER_VALIDATE_URL)||!in_array(parse_url($data['website'],PHP_URL_SCHEME),['https','http'],true))) throw new InvalidArgumentException('Enter a complete company website URL.');
            rate_limit('partner-enquiry:'.client_ip(),5,3600);
            $id=bin2hex(random_bytes(16));
            $data+=['status'=>'new','notes'=>'','assigned'=>'','created'=>date(DATE_ATOM),'consent'=>true];
            save_setting('hr_partner_enquiry_v4_'.$id,['cipher'=>encrypt_secret(d5_json($data))]);
            $_SESSION['hr_partner_received']=$id;
            redirect('/partners/apply');
        } catch(InvalidArgumentException $e) {
            http_response_code(422);
            $error=$e->getMessage();
        }
    }
    $receipt=$_SESSION['hr_partner_received']??'';
    unset($_SESSION['hr_partner_received']);
    v3_head('Partner with HanoiRide');
    ?><section class="v3-content"><h1>Partner with HanoiRide</h1>
    <?php if($receipt): ?><p role="status">We received your enquiry. Reference <?=e(strtoupper(substr($receipt,0,12)))?>.</p><?php else: ?>
    <p>Tell us what your organisation needs from a transport partner in Hanoi.</p>
    <?php if($error): ?><p role="alert"><?=e($error)?></p><?php endif; ?>
    <form method="post" class="journey-widget"><?php csrf_field(); ?>
    <label>Organisation type<select name="type" required><option value="">Choose an organisation type</option><?php foreach($types as $type): ?><option <?=($_POST['type']??'')===$type?'selected':''?>><?=e($type)?></option><?php endforeach; ?></select></label>
    <?php foreach(hr_partner_fields() as $key=>[$label,$max,$required]): ?><label><?=e($label)?><?=$required?'':' (optional)'?>
    <?php if($max>=300): ?><textarea name="<?=$key?>" maxlength="<?=$max?>" rows="3" <?=$required?'required':''?>><?=e((string)($_POST[$key]??''))?></textarea>
    <?php else: ?><input name="<?=$key?>" type="<?=['email'=>'email','website'=>'url','phone'=>'tel','whatsapp'=>'tel'][$key]??'text'?>" maxlength="<?=$max?>" value="<?=e((string)($_POST[$key]??''))?>" <?=$required?'required':''?>><?php endif; ?></label><?php endforeach; ?>
    <label class="v3-name-sign"><input type="checkbox" name="consent" value="1" required> I agree to share these details with HanoiRide for this enquiry.</label>
    <a href="/privacy-policy">Privacy policy</a><button class="button" type="submit">Send partnership enquiry</button></form>
    <?php endif; ?></section><?php v3_footer();
    return true;
}

function hr_partner_admin(): void {
    require_once __DIR__.'/admin-ui.php';
    $actor=require_admin('settings.manage');
    $statuses=['new'=>'Mới','reviewing'=>'Đang xem xét','contacted'=>'Đã liên hệ','closed'=>'Đã đóng'];
    $id=(string)($_GET['id']??'');
    $prefix='hr_partner_enquiry_v4_';
    $pattern='hr!_partner!_enquiry!_v4!_%';
    if($_SERVER['REQUEST_METHOD']==='POST'&&($_POST['op']??'')==='export') {
        try {verify_csrf();} catch(InvalidArgumentException) {http_response_code(400);return;}
        $entries=sql("SELECT name,value FROM x24_settings WHERE name LIKE ? ESCAPE '!' ORDER BY name",[$pattern]);
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="hanoiride-partner-enquiries.csv"');
        $out=fopen('php://output','wb');
        fwrite($out,"\xEF\xBB\xBF");
        $columns=['type',...array_keys(hr_partner_fields()),'status','assigned','notes','created'];
        fputcsv($out,['reference',...$columns],',','"','');
        while($entry=$entries->fetch()) {
            $data=json_decode(decrypt_secret(json_decode($entry['value'],true)['cipher']),true);
            if(!is_array($data)) continue;
            $values=[strtoupper(substr($entry['name'],strlen($prefix),12))];
            foreach($columns as $column) {
                $value=(string)($data[$column]??'');
                $values[]=preg_match('/^[\s\p{C}]*[=+@-]|^[\t\r\n]/u',$value)?"'".$value:$value;
            }
            fputcsv($out,$values,',','"','');
        }
        fclose($out);
        return;
    }
    $row=null;
    $error='';
    if(preg_match('/^[a-f0-9]{32}$/D',$id)) {
        $stored=sql('SELECT value FROM x24_settings WHERE name=?',[$prefix.$id])->fetchColumn();
        if(is_string($stored)) $row=json_decode(decrypt_secret(json_decode($stored,true)['cipher']),true);
    }
    if($_SERVER['REQUEST_METHOD']==='POST') {
        try {
            verify_csrf();
            if(($_POST['op']??'')==='convert') {
                if(!$row||!can('cms.manage',$actor)) throw new InvalidArgumentException('Cần quyền CMS để tạo hồ sơ đối tác.');
                $partnerId=hr_partner_convert($prefix.$id,(string)($_POST['revision']??''));
                redirect('/admin/directory?kind=partners&edit='.$partnerId);
            }
            $status=(string)($_POST['status']??'');
            if(!$row||!isset($statuses[$status])) throw new InvalidArgumentException('Yêu cầu hoặc trạng thái không hợp lệ.');
            if(!hash_equals(hash('sha256',$stored),(string)($_POST['revision']??''))) throw new InvalidArgumentException('Yêu cầu đã thay đổi. Hãy tải lại.');
            $row['status']=$status;
            $row['notes']=hr_text($_POST,'notes',0,3000);
            $row['assigned']=hr_text($_POST,'assigned',0,150);
            $new=d5_json(['cipher'=>encrypt_secret(d5_json($row))]);
            if(sql('UPDATE x24_settings SET value=?,updated_at=CURRENT_TIMESTAMP WHERE name=? AND BINARY value=?',[$new,$prefix.$id,$stored])->rowCount()!==1) throw new InvalidArgumentException('Yêu cầu đã thay đổi. Hãy tải lại.');
            audit('hanoiride_partner_enquiry_update',$id);
            redirect('/admin/partner-enquiries?id='.$id);
        } catch(InvalidArgumentException $e) {
            http_response_code(422);
            $error=$e->getMessage();
        }
    }
    $page=max(1,min(10000,(int)($_GET['page']??1)));
    $offset=($page-1)*30;
    $count=(int)sql("SELECT COUNT(*) FROM x24_settings WHERE name LIKE ? ESCAPE '!'",[$pattern])->fetchColumn();
    $entries=sql("SELECT name,value FROM x24_settings WHERE name LIKE ? ESCAPE '!' ORDER BY updated_at DESC,name DESC LIMIT 30 OFFSET $offset",[$pattern])->fetchAll();
    admin_start($actor,'','Yêu cầu hợp tác');
    flash_message($error,true);
    ?><section class="panel"><h2>Hộp thư hợp tác</h2>
    <form method="post" action="/admin/partner-enquiries"><?php csrf_field(); ?><button class="button" name="op" value="export">Xuất CSV</button></form>
    <ul><?php foreach($entries as $entry): $item=json_decode(decrypt_secret(json_decode($entry['value'],true)['cipher']),true); if(!$item)continue; ?>
    <li><a href="/admin/partner-enquiries?id=<?=e(substr($entry['name'],strlen($prefix)))?>"><?=e($item['company'])?></a> · <?=e($statuses[$item['status']]??'')?> · <?=e(substr($item['created'],0,10))?></li><?php endforeach; ?></ul>
    <?php if($page>1): ?><a href="?page=<?=$page-1?>">Trang trước</a><?php endif; ?>
    <?php if($count>$offset+30): ?><a href="?page=<?=$page+1?>">Trang sau</a><?php endif; ?></section>
    <?php if($row): ?><section class="panel"><h2><?=e($row['company'])?></h2><p><?=e($row['type'])?></p><dl>
    <?php foreach(hr_partner_fields() as $key=>[$label]): ?><dt><?=e($label)?></dt><dd><?=nl2br(e($row[$key]))?></dd><?php endforeach; ?></dl>
    <form method="post" class="editor-grid"><?php csrf_field(); ?><input type="hidden" name="revision" value="<?=e(hash('sha256',$stored))?>">
    <label>Trạng thái<select name="status"><?php foreach($statuses as $key=>$label): ?><option value="<?=$key?>" <?=$row['status']===$key?'selected':''?>><?=e($label)?></option><?php endforeach; ?></select></label>
    <label>Người phụ trách<input name="assigned" maxlength="150" value="<?=e($row['assigned'])?>"></label>
    <label>Ghi chú nội bộ<textarea name="notes" maxlength="3000"><?=e($row['notes'])?></textarea></label>
    <button class="button">Lưu xử lý</button></form>
    <?php if(can('cms.manage',$actor)): ?>
    <?php if(!empty($row['partner_id'])): ?><p><a href="/admin/directory?kind=partners&amp;edit=<?=e($row['partner_id'])?>">Mở hồ sơ đối tác</a></p>
    <?php else: ?><form method="post"><?php csrf_field(); ?><input type="hidden" name="revision" value="<?=e(hash('sha256',$stored))?>"><button class="button" name="op" value="convert">Tạo hồ sơ đối tác bản nháp</button></form><?php endif; ?>
    <?php endif; ?></section><?php endif;
    admin_end();
}

function hr_partner_convert(string $key,string $revision): string {
    $pdo=db();
    $pdo->beginTransaction();
    try {
        $stored=sql('SELECT value FROM x24_settings WHERE name=? FOR UPDATE',[$key])->fetchColumn();
        $row=is_string($stored)?json_decode(decrypt_secret(json_decode($stored,true)['cipher']),true):null;
        if(!$row) throw new InvalidArgumentException('Không tìm thấy yêu cầu.');
        if(!empty($row['partner_id'])) {
            $pdo->commit();
            return $row['partner_id'];
        }
        if(!hash_equals(hash('sha256',$stored),$revision)) throw new InvalidArgumentException('Yêu cầu đã thay đổi. Hãy tải lại.');
        $directory='hr_directory_v4_partners';
        sql('INSERT IGNORE INTO x24_settings(name,value) VALUES (?,?)',[$directory,'{}']);
        $entries=json_decode(sql('SELECT value FROM x24_settings WHERE name=? FOR UPDATE',[$directory])->fetchColumn(),true)['entries']??[];
        if(count($entries)>=200) throw new InvalidArgumentException('Danh mục đã đạt giới hạn 200 mục.');
        $id=bin2hex(random_bytes(12));
        $source=$row['website'];
        $entries[$id]=['id'=>$id,'status'=>'draft','name'=>$row['company'],'address'=>'','city'=>'','description'=>'',
            'source'=>parse_url($source,PHP_URL_SCHEME)==='https'?$source:''];
        $row['partner_id']=$id;
        save_setting($directory,['entries'=>$entries]);
        save_setting($key,['cipher'=>encrypt_secret(d5_json($row))]);
        audit('hanoiride_partner_enquiry_convert',$id);
        $pdo->commit();
        return $id;
    } catch(Throwable $error) {
        $pdo->rollBack();
        throw $error;
    }
}
