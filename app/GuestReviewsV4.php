<?php
function hr_review_token(int $bookingId,int $expires): string {
    $payload=$bookingId.'.'.$expires;
    return $payload.'.'.hash_hmac('sha256','hanoiride-review:'.$payload,config()['secret']);
}

function hr_guest_review_controller(string $path): bool {
    if($path==='/reviews') {
        $reviews=sql("SELECT r.name,r.body, JSON_UNQUOTE(JSON_EXTRACT(s.value,'$.rating')) AS rating
            FROM x24_settings s JOIN x24_reviews r ON r.id=CAST(JSON_UNQUOTE(JSON_EXTRACT(s.value,'$.review_id')) AS UNSIGNED)
            JOIN x24_bookings b ON s.name=CONCAT('hr_verified_review_',b.id)
            WHERE s.name LIKE 'hr!_verified!_review!_%' ESCAPE '!' AND b.status='completed'
            AND b.anonymized_at IS NULL AND r.published=1 AND r.verified=1 AND r.consent_confirmed=1 AND r.deleted_at IS NULL
            ORDER BY r.id DESC LIMIT 30")->fetchAll();
        v3_head('Guest reviews');
        ?><section class="v3-content"><h1>Guest reviews</h1>
        <?php if(!$reviews): ?><p>Reviews from completed HanoiRide trips will appear here after moderation.</p><?php endif; ?>
        <?php foreach($reviews as $review): ?><article class="vehicle-result"><div>
        <h2><?=e($review['name'])?></h2><p><?=e((string)$review['rating'])?> / 5 · Completed trip</p><p><?=nl2br(e($review['body']))?></p></div></article><?php endforeach; ?>
        </section><?php v3_footer();
        return true;
    }
    if($path==='/admin/review-invite') {
        require_once __DIR__.'/admin-ui.php';
        $actor=require_admin('bookings.manage');
        $booking=trim((string)($_POST['booking']??''));
        $url='';
        if($_SERVER['REQUEST_METHOD']==='POST') {
            try {
                verify_csrf();
                $id=sql("SELECT id FROM x24_bookings WHERE code=? AND status='completed' AND anonymized_at IS NULL",[$booking])->fetchColumn();
                if($id&&!setting('hr_verified_review_'.$id)) {
                    $url=rtrim(config()['site_url'],'/').'/review/'.hr_review_token((int)$id,time()+14*86400);
                    audit('hanoiride_review_invite',(int)$id);
                }
            } catch(InvalidArgumentException) {http_response_code(400);}
        }
        admin_start($actor,'','Mời khách đánh giá');
        ?><section class="panel"><p>Tạo link riêng cho đơn đã hoàn thành. Link có hiệu lực 14 ngày và chỉ nhận một đánh giá.</p>
        <form method="post"><?php csrf_field(); ?><label>Mã đơn<input name="booking" required maxlength="40" value="<?=e($booking)?>"></label><button class="button">Tạo link</button></form>
        <?php if($url): ?><label>Link gửi thủ công<input readonly value="<?=e($url)?>"></label>
        <?php elseif($booking!==''): ?><p>Không tìm thấy chuyến đủ điều kiện hoặc chuyến đã có đánh giá.</p><?php endif; ?>
        <p><a href="/admin?tab=reviews">Duyệt đánh giá</a></p></section><?php admin_end();
        return true;
    }
    if(!str_starts_with($path,'/review/')) return false;
    header('Referrer-Policy: no-referrer');
    $token=substr($path,8);
    $bookingId=0;
    if(preg_match('/^(\d{1,18})\.(\d{1,12})\.[a-f0-9]{64}$/D',$token,$parts)
        && (int)$parts[2]>time() && hash_equals(hr_review_token((int)$parts[1],(int)$parts[2]),$token)) {
        $bookingId=(int)sql("SELECT id FROM x24_bookings WHERE id=? AND status='completed' AND anonymized_at IS NULL",[(int)$parts[1]])->fetchColumn();
    }
    $error='';
    $key='hr_verified_review_'.$bookingId;
    if($bookingId&&$_SERVER['REQUEST_METHOD']==='POST') {
        try {
            verify_csrf();
            $name=hr_text($_POST,'name',2,80);
            $body=hr_text($_POST,'body',10,1500);
            $rating=filter_var($_POST['rating']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>5]]);
            if($rating===false||($_POST['consent']??'')!=='1') throw new InvalidArgumentException('Choose a rating and confirm permission to publish your review.');
            $pdo=db();
            $pdo->beginTransaction();
            try {
                $locked=sql("SELECT id FROM x24_bookings WHERE id=? AND status='completed' AND anonymized_at IS NULL FOR UPDATE",[$bookingId])->fetchColumn();
                if(!$locked) throw new InvalidArgumentException('This invitation is no longer available.');
                if(!setting($key)) {
                    sql('INSERT INTO x24_reviews(name,body,verified,published,consent_confirmed) VALUES (?,?,1,0,1)',[$name,$body]);
                    save_setting($key,['review_id'=>(int)$pdo->lastInsertId(),'rating'=>$rating]);
                }
                $pdo->commit();
            } catch(Throwable $e) {$pdo->rollBack();throw $e;}
            redirect($path);
        } catch(InvalidArgumentException $e) {http_response_code(422);$error=$e->getMessage();}
    }
    if(!$bookingId) http_response_code(404);
    v3_head('Review your HanoiRide trip');
    ?><section class="v3-content"><h1>Review your HanoiRide trip</h1>
    <?php if(!$bookingId): ?><p>This invitation is invalid or has expired.</p>
    <?php elseif(setting($key)): ?><p role="status">Your review was received and is awaiting moderation.</p>
    <?php else: ?><form method="post" class="journey-widget"><?php csrf_field(); ?>
    <?php if($error): ?><p role="alert"><?=e($error)?></p><?php endif; ?>
    <label>Display name<input name="name" maxlength="80" required></label>
    <label>Rating<select name="rating" required><option value="">Choose a rating</option><?php for($n=5;$n>=1;$n--): ?><option value="<?=$n?>"><?=$n?> / 5</option><?php endfor; ?></select></label>
    <label>Review<textarea name="body" minlength="10" maxlength="1500" required></textarea></label>
    <label class="v3-name-sign"><input type="checkbox" name="consent" value="1" required> I agree that HanoiRide may publish my display name, rating and review.</label>
    <button class="button">Submit review</button></form><?php endif; ?></section><?php v3_footer();
    return true;
}
