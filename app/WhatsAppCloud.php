<?php
const HR_WA_TEST_PHONE_ID = '1472066762660934';
const HR_WA_CONSENT_VERSION = 'booking-updates-v1';

function hr_wa_settings(): array {
    return setting('hr_whatsapp_cloud',[]) + [
        'app_id'=>'1507028731434580','waba_id'=>'1178167874805622','phone_id'=>HR_WA_TEST_PHONE_ID,
        'graph_version'=>'v27.0','template'=>'hanoiride_booking_confirmed','language'=>'en_US',
        'token'=>'','secret'=>'','verify'=>'','enabled'=>false,'verified'=>'',
    ];
}

function hr_wa_can_send(array $settings): bool {
    $release=json_decode((string)@file_get_contents(ROOT.'/config/release.json'),true);
    return ($release['environment']??'')==='production' && $settings['enabled']===true
        && $settings['phone_id']!==HR_WA_TEST_PHONE_ID
        && $settings['token']!=='' && $settings['secret']!=='' && $settings['verify']!==''
        && hash_equals(hr_wa_verification($settings),(string)$settings['verified']);
}

function hr_wa_profile(array $settings): string {
    $parts=[];
    foreach(['app_id','waba_id','phone_id','graph_version','template','language'] as $field) $parts[]=$settings[$field];
    return hash('sha256',implode(':',$parts));
}

function hr_wa_verification(array $settings): string {
    return hash('sha256',hr_wa_profile($settings).$settings['token']);
}

function hr_wa_phone_hash(string $phone): string {
    return hash_hmac('sha256','wa-recipient:'.ltrim($phone,'+'),config()['secret']);
}

function hr_wa_record_consent(array $input,array $data): ?array {
    if(($input['whatsapp_opt_in']??null)!=='1') return null;
    return ['version'=>HR_WA_CONSENT_VERSION,'at'=>time(),'phone_hash'=>hr_wa_phone_hash($data['phone'])];
}

function hr_wa_eligible(array $booking,array $metadata): bool {
    $phone=(string)($booking['phone']??'');
    $consent=$metadata['whatsapp_consent']??[];
    if(($booking['status']??'')!=='confirmed'||!isset($booking['confirmed_price'])
        ||!empty($booking['anonymized_at'])||!preg_match('/^\+[1-9]\d{7,14}$/D',$phone)
        ||($consent['version']??'')!==HR_WA_CONSENT_VERSION||empty($consent['at'])) return false;
    $hash=hr_wa_phone_hash($phone);
    if(!hash_equals($hash,(string)($consent['phone_hash']??''))) return false;
    return empty(setting('hr_wa_stop_'.$hash));
}

/** Invoked in the existing confirmation transaction. Obsolete or duplicate jobs are never sent. */
function hr_wa_enqueue(int $id): void {
    $s=hr_wa_settings();
    if(!hr_wa_can_send($s)) return;
    $booking=sql('SELECT * FROM x24_bookings WHERE id=?',[$id])->fetch();
    if(!$booking||!hr_wa_eligible($booking,hr_booking_metadata($id))) return;
    hr_wa_insert_job($booking,$s);
}

function hr_wa_insert_job(array $booking,array $settings): void {
    $job=['status'=>'queued','created'=>time(),'profile'=>hr_wa_profile($settings)];
    sql('INSERT IGNORE INTO x24_settings(name,value) VALUES (?,?)',['hr_wa_job_'.(int)$booking['id'],d5_json($job)]);
}

function hr_wa_callback_id(int $id): string {
    return $id.'.'.hash_hmac('sha256','wa-confirmation:'.$id,config()['secret']);
}

function hr_wa_graph(array $settings,string $method,string $resource,?array $body=null): array {
    if(!function_exists('curl_init')) throw new RuntimeException('cURL is required for WhatsApp.');
    if(!preg_match('/^v\d{1,3}\.0$/D',$settings['graph_version'])||!preg_match('~^\d{5,32}/(?:messages|phone_numbers|message_templates)(?:\?[A-Za-z0-9_=&,%+.-]+)?$~D',$resource)) throw new InvalidArgumentException('Invalid Graph API request.');
    $token=decrypt_secret($settings['token']);
    if(!preg_match('/^[A-Za-z0-9._-]{20,4500}$/D',$token)) throw new InvalidArgumentException('Invalid stored access token.');
    $url='https://graph.facebook.com/'.$settings['graph_version'].'/'.$resource;
    $handle=curl_init($url);
    curl_setopt_array($handle,[CURLOPT_CUSTOMREQUEST=>$method,CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$token,'Content-Type: application/json','Accept: application/json'],
        CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>12,
        CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS]);
    if($body!==null) curl_setopt($handle,CURLOPT_POSTFIELDS,d5_json($body));
    $raw=curl_exec($handle);
    $status=(int)curl_getinfo($handle,CURLINFO_RESPONSE_CODE);
    $curlError=curl_errno($handle);
    curl_close($handle);
    if(!is_string($raw)||strlen($raw)>1048576) return ['status'=>$status,'uncertain'=>true,'curl_errno'=>$curlError];
    $response=json_decode($raw,true,32);
    return ['status'=>$status,'uncertain'=>!is_array($response),'data'=>$response];
}

function hr_wa_payload(array $booking,array $settings,string $privateUrl): array {
    return [
        'messaging_product'=>'whatsapp','to'=>ltrim($booking['phone'],'+'),'type'=>'template',
        'biz_opaque_callback_data'=>hr_wa_callback_id((int)$booking['id']),
        'template'=>[
            'name'=>$settings['template'],'language'=>['code'=>$settings['language']],
            'components'=>[['type'=>'body','parameters'=>[
                ['type'=>'text','text'=>$booking['code']],
                ['type'=>'text','text'=>str_replace('T',' ',substr($booking['pickup_datetime']??$booking['departure'],0,16))],
                ['type'=>'text','text'=>$privateUrl],
            ]]],
        ],
    ];
}

function hr_wa_process(int $id,array $settings,callable $transport): bool {
    $key='hr_wa_job_'.$id;
    $pdo=db();
    $pdo->beginTransaction();
    try {
        // Match dispatch's lock order: booking, then queue record.
        $booking=sql('SELECT * FROM x24_bookings WHERE id=? FOR UPDATE',[$id])->fetch();
        $raw=sql('SELECT value FROM x24_settings WHERE name=? FOR UPDATE',[$key])->fetchColumn();
        $job=$raw?json_decode($raw,true):[];
        if(($job['status']??'')!=='queued') {$pdo->commit();return false;}
        if(!$booking||!hr_wa_eligible($booking,hr_booking_metadata($id))||$job['profile']!==hr_wa_profile($settings)
            ||$job['created']<time()-86400
            ||strtotime($booking['pickup_datetime']??$booking['departure'])<=time()) {
            $job['status']='skipped';save_setting($key,$job);$pdo->commit();return false;
        }
        $token=sql('SELECT token_cipher FROM x24_booking_access_tokens WHERE booking_id=? AND revoked_at IS NULL AND expires_at>UTC_TIMESTAMP() ORDER BY id DESC LIMIT 1',[$id])->fetchColumn();
        $origin=rtrim((string)config()['site_url'],'/');
        if(!$token||!filter_var($origin,FILTER_VALIDATE_URL)||parse_url($origin,PHP_URL_SCHEME)!=='https'
            ||!preg_match('/^[A-Za-z0-9_-]{43}$/D',$token=decrypt_secret($token))) {
            $job['status']='skipped';save_setting($key,$job);$pdo->commit();return false;
        }
        $payload=hr_wa_payload($booking,$settings,$origin.'/chuyen-di/'.$token);
        $job['status']='processing';save_setting($key,$job);
        $pdo->commit();
    } catch(Throwable $e) {if($pdo->inTransaction())$pdo->rollBack();throw $e;}
    try {
        $result=$transport($settings,'POST',$settings['phone_id'].'/messages',$payload);
        $message=(string)($result['data']['messages'][0]['id']??'');
        $status=(int)($result['status']??0);
        if(!$result['uncertain']&&$status>=200&&$status<300&&preg_match('/^wamid\.[A-Za-z0-9_+=\/-]{6,250}$/D',$message)) {
            $outcome='accepted';
        } else {
            // No automatic resend after errors: a timeout or interruption may have sent the message.
            $outcome=(!$result['uncertain']&&$status>=400&&$status<500)?'failed':'unknown';
        }
    } catch(Throwable) {$outcome='unknown';$message='';}
    $pdo->beginTransaction();
    try {
        $current=json_decode(sql('SELECT value FROM x24_settings WHERE name=? FOR UPDATE',[$key])->fetchColumn(),true);
        if(($current['status']??'')==='processing') $current['status']=$outcome;
        if($outcome==='accepted'&&empty($current['message_hash'])) $current['message_hash']=hash('sha256',$message);
        $current['checked']=time();save_setting($key,$current);
        $pdo->commit();
    } catch(Throwable $e) {if($pdo->inTransaction())$pdo->rollBack();throw $e;}
    return true;
}

function hr_wa_job_rows(bool $queuedOnly=false): array {
    $filter=$queuedOnly?" AND JSON_UNQUOTE(JSON_EXTRACT(value,'$.status'))='queued'":'';
    $order=$queuedOnly?'ASC':'DESC';
    return sql("SELECT name,value FROM x24_settings WHERE name LIKE 'hr!_wa!_job!_%' ESCAPE '!'".$filter." ORDER BY updated_at $order,name $order LIMIT 25")->fetchAll();
}
