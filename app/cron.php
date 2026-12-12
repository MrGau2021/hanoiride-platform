<?php
// This entry point is CLI-only. Never add a public HTTP cron bypass.
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/bootstrap.php';
$role=sql("SELECT id FROM x24_roles WHERE name='admin'")->fetchColumn();
if(!$role){fwrite(STDERR,"Notification role unavailable.\n");exit(1);}
$actor=['id'=>null,'role_id'=>(int)$role,'name'=>'Scheduler'];
$lock=fopen(STORAGE.'/locks/notification-cron.lock','c+');
if(!$lock||!flock($lock,LOCK_EX|LOCK_NB)){fwrite(STDERR,"Notification scheduler already running.\n");exit(2);}
try{$result=d5_process_queue($actor,true);save_setting('dispatch_cron',['last_run'=>gmdate('c'),'processed'=>$result['processed']]);echo json_encode(['processed'=>$result['processed'],'scheduler'=>$result['scheduler']],JSON_THROW_ON_ERROR).PHP_EOL;}catch(Throwable $error){error_log('Dispatch CLI failed: '.get_class($error));fwrite(STDERR,"Notification scheduler failed. Inspect private logs.\n");exit(1);}finally{flock($lock,LOCK_UN);fclose($lock);}
