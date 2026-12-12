<?php
function v3_pricing_options(array $pricing): array {
 foreach($pricing['rules'] as &$rule){if(($rule['type']??'')!=='airport_band')continue;$found=false;foreach($rule['surcharges']??[] as $fee)if(($fee['option']??'')==='english_driver'||($fee['id']??'')==='english_driver')$found=true;if(!$found)$rule['surcharges'][]=['id'=>'english_driver','name'=>'English-speaking driver request','amount'=>100000,'option'=>'english_driver','enabled'=>true];}unset($rule);return $pricing;
}
function v3_english_driver_hint(): string {$amounts=[];foreach(v3_pricing()['rules'] as $r)if(!empty($r['enabled'])&&!empty($r['verified']))foreach($r['surcharges']??[] as $f)if(($f['option']??'')==='english_driver'&&!empty($f['enabled'])&&isset($f['amount']))$amounts[(int)$f['amount']]=true;return count($amounts)===1?number_format((int)array_key_first($amounts)).' VND per transfer':'surcharge shown in your quote';}
