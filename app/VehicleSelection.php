<?php
function v3_normalize_vehicle(array $v): array {
 if(!isset($v['luggage_mode']))$v['luggage_mode']=in_array($v['id']??'',['sedan','suv_mpv','van'],true)?'combined':'separate';if($v['luggage_mode']==='combined'&&isset($v['features']))$v['features']=str_replace('hand luggage to be agreed','total luggage allowance includes carry-on',$v['features']);return $v;
}
function v3_public_fleet(): array {
 $rows=[];foreach(v3_pricing()['vehicles'] as $v)if(!empty($v['enabled'])&&!empty($v['verified'])&&($v['passengers']<=7||v3_capacity_ready())){$row=[];foreach(['id','name','passengers','suitcases','carry_on','luggage_mode'] as $key)$row[$key]=$v[$key];$rows[]=$row;}usort($rows,fn($a,$b)=>$a['passengers']<=>$b['passengers']?:$a['suitcases']<=>$b['suitcases']?:strcmp($a['id'],$b['id']));return $rows;
}
function v3_capacity_label(array $v): string {
 $v=v3_normalize_vehicle($v);return $v['passengers'].' passengers · '.($v['luggage_mode']==='combined'?'up to '.$v['suitcases'].' luggage items total (suitcases + carry-on)':$v['suitcases'].' suitcases · '.$v['carry_on'].' carry-on bags');
}
function v3_party_fields(): void {
 $max=v3_capacity_ready()?15:7;?><fieldset class="party-fields"><legend>Passengers & luggage</legend><p class="party-help">Count every traveller, including children and infants. Each suitcase or carry-on bag counts as one luggage item.</p><div class="party-counts"><label>Adults<input name="adults" type="number" value="1" min="1" max="<?=$max?>" inputmode="numeric" required></label><label>Children<input name="children" type="number" value="0" min="0" max="<?=$max-1?>" inputmode="numeric" required></label><label>Infants<input name="infants" type="number" value="0" min="0" max="<?=$max-1?>" inputmode="numeric" required></label></div><div class="widget-row"><label>Suitcases<input name="suitcases" type="number" value="1" min="0" max="10" inputmode="numeric" required></label><label>Carry-on bags<input name="carry_on" type="number" value="0" min="0" max="10" inputmode="numeric" required></label></div><p id="party-summary" class="party-total" aria-live="polite">1 traveller · 1 luggage item</p><p id="fleet-match" class="fleet-match" role="status">We will match a vehicle category to your party and luggage.</p><small>Vehicle availability is confirmed by the operator. Child seats, oversized luggage and special requirements need confirmation.</small></fieldset><?php
}
function v3_sort_vehicle_quotes(array $options): array {
 usort($options,fn($a,$b)=>(($a['price']['total_vnd']??PHP_INT_MAX)<=>($b['price']['total_vnd']??PHP_INT_MAX))?:((int)($a['vehicle_snapshot']['passengers']??PHP_INT_MAX)<=>(int)($b['vehicle_snapshot']['passengers']??PHP_INT_MAX))?:strcmp($a['vehicle_id'],$b['vehicle_id']));foreach($options as $index=>&$option)$option['recommended']=$index===0&&$option['vehicle_id']!=='custom';unset($option);return $options;
}
