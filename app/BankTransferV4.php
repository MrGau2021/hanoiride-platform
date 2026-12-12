<?php
function hr_is_vietcombank(string $name): bool {
    $normalized=strtolower(trim($name));
    return in_array($normalized,[
        'vietcombank','vcb','vietcombank (vcb)',
        'joint stock commercial bank for foreign trade of vietnam',
        'joint stock commercial bank for foreign trade of vietnam (vietcombank / vcb)',
    ],true);
}

function hr_bank_display_name(string $name): string {
    return hr_is_vietcombank($name)
        ? 'Joint Stock Commercial Bank for Foreign Trade of Vietnam (Vietcombank / VCB)'
        : $name;
}

function hr_vietqr_field(string $tag,string $value): string {
    return $tag.str_pad((string)strlen($value),2,'0',STR_PAD_LEFT).$value;
}

function hr_vietqr_crc(string $value): string {
    $crc=0xffff;
    foreach(str_split($value) as $character) {
        $crc^=ord($character)<<8;
        for($bit=0;$bit<8;$bit++) {
            $crc=(($crc<<1)^(($crc&0x8000)?0x1021:0))&0xffff;
        }
    }
    return sprintf('%04X',$crc);
}

function hr_bank_transfer_details(array $booking,array $snapshot,array $settings): ?array {
    if(($snapshot['payment_method']??'')!=='bank_prepaid'
        || ($snapshot['payment_status']??'')!=='unpaid'
        || ($booking['status']??'')!=='confirmed'
        || !empty($booking['anonymized_at'])
        || !isset($booking['confirmed_price'])
        || empty($settings['bank_enabled'])) return null;
    $amount=(int)$booking['confirmed_price']+(int)($booking['confirmed_surcharge']??0);
    $reference=(string)($booking['code']??'');
    if($amount<1||!preg_match('/^HR-[A-Z0-9]{12}$/D',$reference)) return null;
    $account=trim((string)$settings['bank_account']);
    $holder=trim((string)$settings['bank_holder']);
    if($account===''||$holder==='') return null;
    $payload=null;
    if(hr_is_vietcombank((string)$settings['bank_name'])
        && preg_match('/^\d{6,19}$/D',$account)
        && preg_match('/^[A-Z ]{2,25}$/D',strtoupper($holder))
        && $amount<500000000) {
        $beneficiary=hr_vietqr_field('00','970436').hr_vietqr_field('01',$account);
        $network=hr_vietqr_field('00','A000000727').hr_vietqr_field('01',$beneficiary).hr_vietqr_field('02','QRIBFTTA');
        $data='000201010212'.hr_vietqr_field('38',$network).'5303704'
            .hr_vietqr_field('54',(string)$amount).'5802VN'
            .hr_vietqr_field('59',strtoupper($holder))
            .hr_vietqr_field('62',hr_vietqr_field('08',$reference)).'6304';
        $payload=$data.hr_vietqr_crc($data);
    }
    return ['amount'=>$amount,'reference'=>$reference,'payload'=>$payload];
}

function hr_bank_transfer_display(array $booking,array $snapshot): bool {
    $settings=hr_international();
    $transfer=hr_bank_transfer_details($booking,$snapshot,$settings);
    if(!$transfer) return false;
    ?><section class="payment-instructions bank-transfer"><h2>Bank transfer in VND</h2>
    <dl><dt>Bank</dt><dd><?=e(hr_bank_display_name($settings['bank_name']))?></dd>
    <dt>Beneficiary</dt><dd><?=e($settings['bank_holder'])?></dd>
    <dt>Account number</dt><dd><?=e($settings['bank_account'])?></dd>
    <dt>Confirmed amount</dt><dd><?=e(number_format($transfer['amount']))?> VND</dd>
    <dt>Transfer reference</dt><dd><strong><?=e($transfer['reference'])?></strong></dd>
    <?php if($settings['bank_swift']): ?><dt>SWIFT/BIC</dt><dd><?=e($settings['bank_swift'])?></dd><?php endif; ?></dl>
    <?php if($transfer['payload']): ?><p>Scan with a banking app that supports VietQR. Verify the beneficiary, amount and reference in the app before confirming.</p>
    <canvas data-transfer-qr="<?=e($transfer['payload'])?>" width="244" height="244" hidden role="img" aria-label="VietQR for the confirmed transfer amount"></canvas>
    <script defer src="<?=e(x24_asset_url('qrcode-generator-1.4.4.js'))?>"></script>
    <script defer src="<?=e(x24_asset_url('vietqr-transfer.js'))?>"></script><?php endif; ?>
    <p>For international transfers or if you have already paid, contact the team to verify the payment instructions or receipt.</p>
    </section><?php
    return true;
}
