<?php
// Public business contact/payment instructions. Never a payment-verification endpoint.
function hr_international(): array {return array_replace(['whatsapp'=>'84922399222','whatsapp_enabled'=>true,'paypal_email'=>'thuongmaidichvu24h@gmail.com','paypal_enabled'=>true,'bank_name'=>'Vietcombank','bank_account'=>'4562999999','bank_holder'=>'NGUYEN TRI QUYET','bank_swift'=>'','bank_enabled'=>true],setting('hr_international'));}
function hr_whatsapp_url(string $message=''): string {$s=hr_international();return !empty($s['whatsapp_enabled'])&&preg_match('/^[1-9][0-9]{7,14}$/D',$s['whatsapp'])?'https://wa.me/'.$s['whatsapp'].($message!==''?'?text='.rawurlencode($message):''):'';}
function hr_payment_methods(): array {$methods=array_filter(v3_pricing()['payments'],fn($v)=>$v===true);$s=hr_international();if($s['paypal_enabled']&&filter_var($s['paypal_email'],FILTER_VALIDATE_EMAIL))$methods['paypal_prepaid']=true;if($s['bank_enabled']&&$s['bank_name']&&$s['bank_account']&&$s['bank_holder'])$methods['bank_prepaid']=true;return $methods;}
function hr_payment_label(string $method): string {return ['arrival'=>'Pay on arrival','cash'=>'Cash on arrival','bank'=>'Bank transfer — arrange with our team','paypal_prepaid'=>'Pay in advance · PayPal invoice','bank_prepaid'=>'Pay in advance · bank transfer','to_agree'=>'Arrange with our team'][$method]??'Arrange with our team';}
function hr_international_save(array $a): void {require_admin('settings.manage');$s=hr_international();foreach(['whatsapp'=>20,'paypal_email'=>190,'bank_name'=>100,'bank_account'=>50,'bank_holder'=>150,'bank_swift'=>20] as $key=>$max)$s[$key]=hr_text($a,$key,0,$max);$s['whatsapp']=preg_replace('/[\s+().-]/','',$s['whatsapp']);foreach(['whatsapp','paypal','bank'] as $key)$s[$key.'_enabled']=!empty($a[$key.'_enabled']);if($s['whatsapp_enabled']&&!preg_match('/^[1-9][0-9]{7,14}$/D',$s['whatsapp']))throw new InvalidArgumentException('WhatsApp cần số quốc tế hợp lệ.');if($s['paypal_enabled']&&!filter_var($s['paypal_email'],FILTER_VALIDATE_EMAIL))throw new InvalidArgumentException('Email PayPal chưa hợp lệ.');if($s['bank_enabled']&&(!$s['bank_name']||!$s['bank_account']||!$s['bank_holder']))throw new InvalidArgumentException('Cần đủ thông tin ngân hàng.');save_setting('hr_international',$s);audit('international_contact_payment_settings','updated_no_messages_or_payment');}
function hr_international_panel(): void {$s=hr_international();?><section class="panel"><h2>WhatsApp & thanh toán cho khách quốc tế</h2><p>PayPal dùng quy trình gửi invoice sau khi điều hành xác nhận; chưa có API Checkout/webhook. Chuyển khoản kiểm tra thủ công. Việc chọn phương thức không xác nhận đã thu tiền.</p><form method="post" class="editor-grid"><?php csrf_field();?><input type="hidden" name="op" value="international"><?php foreach(['whatsapp'=>'Số WhatsApp quốc tế','paypal_email'=>'Email nhận PayPal','bank_name'=>'Tên ngân hàng','bank_account'=>'Số tài khoản','bank_holder'=>'Tên người thụ hưởng','bank_swift'=>'SWIFT/BIC (tùy chọn, cần ngân hàng xác nhận)'] as $key=>$label):?><label><?=e($label)?><input name="<?=$key?>" value="<?=e($s[$key])?>" maxlength="190"></label><?php endforeach;?><?php foreach(['whatsapp'=>'Hiện WhatsApp','paypal'=>'Cho chọn trả trước qua PayPal invoice','bank'=>'Cho chọn trả trước qua ngân hàng'] as $key=>$label):?><label class="check"><input type="checkbox" name="<?=$key?>_enabled" <?=$s[$key.'_enabled']?'checked':''?>><?=e($label)?></label><?php endforeach;?><button class="button">Lưu WhatsApp & thanh toán</button></form></section><?php }
function hr_payment_instructions(array $booking,array $snapshot): void {$method=$snapshot['payment_method']??'';if($method==='bank_prepaid'&&hr_bank_transfer_display($booking,$snapshot))return;if(!in_array($method,['paypal_prepaid','bank_prepaid'],true))return;$s=hr_international();?><section class="payment-instructions"><span class="eyebrow">YOUR PAYMENT PLAN</span><h2><?=e($method==='paypal_prepaid'?'PayPal, arranged personally.':'Bank transfer, with a clear reference.')?></h2><p>Wait for our team to confirm your vehicle, final amount and cancellation terms before paying. Your payment is awaiting verification; choosing this option does not complete a payment.</p><?php if($method==='paypal_prepaid'):?><p>We will arrange a PayPal invoice from <strong><?=e($s['paypal_email'])?></strong> after confirming your transfer. Check the recipient and invoice currency before you pay. PayPal currency conversion and fees may apply.</p><?php else:?><dl><dt>Bank</dt><dd><?=e(hr_bank_display_name($s['bank_name']))?></dd><dt>Beneficiary</dt><dd><?=e($s['bank_holder'])?></dd><dt>Account number</dt><dd><?=e($s['bank_account'])?></dd><dt>Currency</dt><dd>VND</dd><dt>Payment reference</dt><dd><?=e($booking['code'])?></dd><?php if($s['bank_swift']):?><dt>SWIFT/BIC</dt><dd><?=e($s['bank_swift'])?></dd><?php endif;?></dl><p>For transfers from abroad, ask us for verified international bank instructions. Your bank may charge fees; the VND amount received must match the agreed fare.</p><?php endif;?><?php $url=hr_whatsapp_url('Hello HanoiRide, please help arrange payment for booking '.$booking['code'].'.');if($url):?><a class="button" href="<?=e($url)?>" target="_blank" rel="noopener noreferrer">Arrange payment on WhatsApp ↗</a><?php endif;?></section><?php }
function hr_contact_page(string $path): bool {
    if($path!=='/contact') return false;
    $error='';
    if($_SERVER['REQUEST_METHOD']==='POST') {
        try {
            verify_csrf();
            contact_submit($_POST,true);
            $_SESSION['hr_contact_received']=true;
            redirect('/contact');
        } catch(InvalidArgumentException $e) {
            http_response_code(422);
            $error='Check your name, message, contact details and consent. If you recently sent several messages, try again later.';
        }
    }
    $received=!empty($_SESSION['hr_contact_received']);
    unset($_SESSION['hr_contact_received']);
    v3_head('Contact HanoiRide');
    ?><section class="international-contact v3-content"><h1>Contact HanoiRide</h1>
    <p>Ask about your route, luggage, airport meeting point or an existing booking. Include your booking reference if you have one.</p>
    <section class="contact-guidance"><h2>Hanoi office</h2><?php hr_office_details(); ?>
    <p><?php hr_whatsapp_cta('button','Chat on WhatsApp'); ?></p></section>
    <div class="contact-guidance"><h2>Send an enquiry</h2>
    <?php if($received): ?><p role="status">Your enquiry has been received.</p><?php endif; ?>
    <?php if($error): ?><p role="alert"><?=e($error)?></p><?php endif; ?>
    <form method="post" action="/contact" class="journey-widget"><?php csrf_field(); ?>
    <label>Name<input name="name" autocomplete="name" required minlength="2" maxlength="100" value="<?=e((string)($_POST['name']??''))?>"></label>
    <div class="widget-row"><label>WhatsApp<input type="tel" name="phone" autocomplete="tel" maxlength="32" placeholder="+44 7700 900123" value="<?=e((string)($_POST['phone']??''))?>"></label>
    <label>Email<input type="email" name="email" autocomplete="email" maxlength="190" value="<?=e((string)($_POST['email']??''))?>"></label></div>
    <p>Enter WhatsApp with the country code, or provide an email address for a reply.</p>
    <label>Message<textarea name="body" rows="5" minlength="10" maxlength="3000" required><?=e((string)($_POST['body']??''))?></textarea></label>
    <label hidden>Website<input name="website" tabindex="-1" autocomplete="off"></label>
    <label class="v3-name-sign"><input type="checkbox" name="consent" value="1" required> I agree to share these details with HanoiRide for this enquiry.</label>
    <a href="/privacy-policy">Privacy policy</a><button type="submit" class="button">Send enquiry</button>
    </form></div></section><?php
    v3_footer();
    return true;
}
