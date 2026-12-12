<?php
function v3_capacity_ready(): bool {
 if(array_key_exists('hr_capacity_ready',$GLOBALS))return $GLOBALS['hr_capacity_ready'];$rows=sql("SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='x24_bookings' AND CONSTRAINT_TYPE='CHECK' AND CONSTRAINT_NAME IN('hr_booking_passengers_15','hr_booking_vehicle_16')")->fetchAll(PDO::FETCH_COLUMN);$state=setting('hr_capacity_v1');return $GLOBALS['hr_capacity_ready']=count($rows)===2&&!empty($state['complete']);
}
function v3_capacity_upgrade(array $input): void {
 require_admin('settings.manage');require_admin('backups.manage');if(empty($input['confirm_capacity']))throw new InvalidArgumentException('Cần đồng ý tạo backup trước khi nâng cấp.');if(v3_capacity_ready())return;
 $p=db();$name='hr_capacity_'.substr(hash('sha256',(string)sql('SELECT DATABASE()')->fetchColumn()),0,24);$lock=sql('SELECT GET_LOCK(?,5)',[$name]);if((int)$lock->fetchColumn()!==1)throw new InvalidArgumentException('Đang có nâng cấp khác. Vui lòng thử lại.');$fileLock=$GLOBALS['data_lock']??null;$exclusive=false;
 try{unset($GLOBALS['hr_capacity_ready']);if(v3_capacity_ready())return;if(is_resource($fileLock)){$deadline=microtime(true)+5;do{$exclusive=flock($fileLock,LOCK_EX|LOCK_NB);if(!$exclusive)usleep(25000);}while(!$exclusive&&microtime(true)<$deadline);if(!$exclusive)throw new InvalidArgumentException('Website đang có thao tác dữ liệu. Thử lại khi ít truy cập.');}
  $state=setting('hr_capacity_v1');if(empty($state['backup'])){$state=['complete'=>false,'backup'=>dispatch_migration_backup($p),'started_at'=>gmdate(DATE_ATOM)];save_setting('hr_capacity_v1',$state);}if(!is_file(STORAGE.'/backups/'.$state['backup']['filename'])||!hash_equals($state['backup']['sha256'],hash_file('sha256',STORAGE.'/backups/'.$state['backup']['filename'])))throw new RuntimeException('Capacity migration snapshot unavailable');
  $maria=str_contains((string)$p->query('SELECT VERSION()')->fetchColumn(),'MariaDB');
  foreach(['passengers'=>['hr_booking_passengers_15','CHECK(passengers BETWEEN 1 AND 15)'],'vehicle'=>['hr_booking_vehicle_16','CHECK(vehicle IN(4,5,7,16))']] as $field=>[$constraint,$definition]){
   // MariaDB inline CHECKs belong to the column and are replaced by MODIFY.
   if($maria)$p->exec('ALTER TABLE x24_bookings MODIFY COLUMN `'.$field.'` BIGINT NOT NULL');
   $q="SELECT tc.CONSTRAINT_NAME,cc.CHECK_CLAUSE FROM information_schema.TABLE_CONSTRAINTS tc JOIN information_schema.CHECK_CONSTRAINTS cc ON cc.CONSTRAINT_SCHEMA=tc.CONSTRAINT_SCHEMA AND cc.CONSTRAINT_NAME=tc.CONSTRAINT_NAME ".($maria?'AND cc.TABLE_NAME=tc.TABLE_NAME ':'')."WHERE tc.TABLE_SCHEMA=DATABASE() AND tc.TABLE_NAME='x24_bookings' AND tc.CONSTRAINT_TYPE='CHECK'";$checks=$p->query($q)->fetchAll(PDO::FETCH_ASSOC);$exists=false;
   foreach($checks as $check)if($check['CONSTRAINT_NAME']===$constraint)$exists=true;
   if(!$exists)$p->exec('ALTER TABLE x24_bookings ADD CONSTRAINT `'.$constraint.'` '.$definition);
   foreach($checks as $check){if($check['CONSTRAINT_NAME']===$constraint||!preg_match('/\b'.$field.'\b/i',$check['CHECK_CLAUSE']))continue;$clause=preg_replace('/[`\s()0-9,<>!=]+/','',strtolower($check['CHECK_CLAUSE']));$clause=str_replace([$field,'between','and','in'],'',$clause);if($clause!=='')throw new RuntimeException('Unrecognized compound capacity constraint; manual review required');$identifier=str_replace('`','``',$check['CONSTRAINT_NAME']);$p->exec('ALTER TABLE x24_bookings DROP '.($maria?'CONSTRAINT':'CHECK').' `'.$identifier.'`');}
  }
  $state['complete']=true;$state['completed_at']=gmdate(DATE_ATOM);save_setting('hr_capacity_v1',$state);audit('booking_capacity_upgrade','15 passengers / vehicle 16; existing rows preserved');
 }finally{unset($GLOBALS['hr_capacity_ready']);if($exclusive&&is_resource($fileLock))flock($fileLock,LOCK_SH);sql('SELECT RELEASE_LOCK(?)',[$name]);}
}
