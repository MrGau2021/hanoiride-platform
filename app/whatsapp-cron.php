<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/bootstrap.php';
require __DIR__.'/Airport.php';
require __DIR__.'/WhatsAppCloud.php';
$lock=fopen(STORAGE.'/locks/whatsapp-cron.lock','c+');
if(!$lock||!flock($lock,LOCK_EX|LOCK_NB)) exit(2);
try {
    $count=0;
    $settings=hr_wa_settings();
    if(hr_wa_can_send($settings)) {
        foreach(array_slice(hr_wa_job_rows(true),0,10) as $job) {
            $settings=hr_wa_settings();
            if(!hr_wa_can_send($settings)) break;
            $id=(int)substr($job['name'],strlen('hr_wa_job_'));
            if(hr_wa_process($id,$settings,'hr_wa_graph')) $count++;
        }
    }
    echo "WhatsApp jobs processed: $count".PHP_EOL;
} catch(Throwable $error) {
    error_log('WhatsApp CLI: '.get_class($error));
    exit(1);
} finally {flock($lock,LOCK_UN);fclose($lock);}
