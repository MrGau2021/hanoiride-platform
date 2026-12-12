<?php
function hr_wa_webhook(string $path): bool {
    if($path!=='/api/webhooks/whatsapp') return false;
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex, nofollow');
    $settings=hr_wa_settings();
    $method=$_SERVER['REQUEST_METHOD'];
    if($method==='GET') {
        $challenge=(string)($_GET['hub_challenge']??'');
        $provided=(string)($_GET['hub_verify_token']??'');
        $expected=$settings['verify']!==''?decrypt_secret($settings['verify']):'';
        if($expected===''||($_GET['hub_mode']??'')!=='subscribe'||!hash_equals($expected,$provided)
            ||!preg_match('/^[0-9]{1,100}$/D',$challenge)) {
            http_response_code(403);
            return true;
        }
        header('Content-Type: text/plain; charset=utf-8');
        echo $challenge;
        return true;
    }
    if($method!=='POST'){http_response_code(405);return true;}
    $raw=file_get_contents('php://input',false,null,0,65537);
    if(!is_string($raw)||strlen($raw)>65536){http_response_code(413);return true;}
    $signature=(string)($_SERVER['HTTP_X_HUB_SIGNATURE_256']??'');
    $secret=$settings['secret']!==''?decrypt_secret($settings['secret']):'';
    if(!hr_wa_valid_signature($raw,$signature,$secret)){http_response_code(403);return true;}
    $event=json_decode($raw,true,32);
    if(!is_array($event)){http_response_code(400);return true;}
    hr_wa_webhook_event($event,$settings);
    return true;
}

function hr_wa_valid_signature(string $body,string $signature,string $secret): bool {
    return $secret!==''&&hash_equals('sha256='.hash_hmac('sha256',$body,$secret),$signature);
}

function hr_wa_webhook_event(array $event,array $settings): void {
    if(($event['object']??'')!=='whatsapp_business_account') return;
    foreach(($event['entry']??[]) as $entry) {
        if((string)($entry['id']??'')!==$settings['waba_id']) continue;
        foreach(($entry['changes']??[]) as $change) {
            $value=$change['value']??[];
            if(($change['field']??'')!=='messages'||(string)($value['metadata']['phone_number_id']??'')!==$settings['phone_id']) continue;
            foreach(($value['statuses']??[]) as $status) hr_wa_delivery_status($status);
            foreach(($value['messages']??[]) as $message) {
                $from=(string)($message['from']??'');
                $body=strtolower(trim((string)($message['text']['body']??'')));
                if(($message['type']??'')==='text'&&in_array($body,['stop','unsubscribe','opt out'],true)&&preg_match('/^[1-9]\d{7,14}$/D',$from)) {
                    sql('INSERT IGNORE INTO x24_settings(name,value) VALUES (?,?)',['hr_wa_stop_'.hr_wa_phone_hash($from),d5_json(['at'=>time()])]);
                }
            }
        }
    }
}

function hr_wa_delivery_status(array $received): void {
    $callback=(string)($received['biz_opaque_callback_data']??'');
    $status=(string)($received['status']??'');
    $message=(string)($received['id']??'');
    $rank=['processing'=>0,'unknown'=>0,'accepted'=>1,'sent'=>2,'failed'=>2,'delivered'=>3,'read'=>4];
    if(!preg_match('/^([1-9]\d{0,17})\.[a-f0-9]{64}$/D',$callback,$parts)
        ||!hash_equals(hr_wa_callback_id((int)$parts[1]),$callback)
        ||!in_array($status,['sent','delivered','read','failed'],true)
        ||!preg_match('/^wamid\.[A-Za-z0-9_+=\/-]{6,250}$/D',$message)) return;
    $key='hr_wa_job_'.(int)$parts[1];
    $hash=hash('sha256',$message);
    $pdo=db();$pdo->beginTransaction();
    try {
        $raw=sql('SELECT value FROM x24_settings WHERE name=? FOR UPDATE',[$key])->fetchColumn();
        $job=$raw?json_decode($raw,true):[];
        $current=(string)($job['status']??'');
        if(isset($rank[$current])&&($rank[$status]>$rank[$current]||($current==='sent'&&$status==='failed'))
            &&(empty($job['message_hash'])||hash_equals($job['message_hash'],$hash))) {
            $job['status']=$status;
            $job['message_hash']=$hash;
            $job['checked']=time();
            save_setting($key,$job);
        }
        $pdo->commit();
    } catch(Throwable $e) {if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
