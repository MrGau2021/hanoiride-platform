<?php
/** Independent, opt-in service tariffs. Missing rates never inherit airport prices. */
function hr_service_tariffs(): array {
    return array_replace(['version'=>1,'vehicles'=>[]], setting('hr_service_tariffs_v4'));
}
function hr_service_tariff_version(array $journey): int {
    return in_array($journey['journey']??'', ['city','intercity'], true)
        ? (int)hr_service_tariffs()['version'] : 0;
}
function hr_service_quote(array $journey, array $vehicle, array $routing, bool $notice): array {
    $empty=['total_vnd'=>null,'lines'=>[],'rule_id'=>null,'estimated'=>true,'reason'=>'custom_quote'];
    if(!$notice || $journey['round_trip'] || $journey['water'] || $journey['english_driver']) return $empty;
    $rates=hr_service_tariffs()['vehicles'][$vehicle['id']]??[];
    $route=$routing['route'];
    if($journey['journey']==='city') {
        if(!$routing['in_area'] || !isset($journey['city_minutes'],$rates['city_first_four'],$rates['city_extra_hour'])) return $empty;
        if(($route['seconds']??0)>$journey['city_minutes']*60) return $empty;
        $hours=intdiv(max(0,$journey['city_minutes']-240)+59,60);
        $lines=[['name'=>'First four hours','amount_vnd'=>$rates['city_first_four']]];
        if($hours) $lines[]=['name'=>"Additional hours ($hours)",'amount_vnd'=>$hours*$rates['city_extra_hour']];
        $rule='city_hourly_v4';
    } else {
        if(empty($route['airport_scope_allowed']) || !isset($rates['intercity_under_50'],$rates['intercity_from_50'])) return $empty;
        $meters=$route['meters'];
        if($meters<=0) return $empty;
        $rate=$meters<50000?$rates['intercity_under_50']:$rates['intercity_from_50'];
        $lines=[['name'=>'Intercity fare · full route distance','amount_vnd'=>intdiv($meters*$rate+999,1000)]];
        $rule='intercity_distance_v4';
    }
    $total=array_sum(array_column($lines,'amount_vnd'));
    if($total>1000000000) return $empty;
    return ['total_vnd'=>$total,'lines'=>$lines,'rule_id'=>$rule,'estimated'=>true,'reason'=>'priced_request'];
}
function hr_service_tariffs_save(array $input): void {
    require_admin('settings.manage');
    $old=hr_service_tariffs(); $rows=[];
    foreach(v3_pricing()['vehicles'] as $vehicle) {
        $id=$vehicle['id']; $raw=$input['service_rates'][$id]??[]; $row=[];
        foreach(['city_first_four','city_extra_hour','intercity_under_50','intercity_from_50'] as $field) {
            $value=trim((string)($raw[$field]??''));
            if($value!==''&&!preg_match('/^[0-9]{1,9}$/D',$value)) throw new InvalidArgumentException('Giá phải là số nguyên VND hoặc để trống.');
            $row[$field]=$value===''?null:(int)$value;
        }
        $rows[$id]=$row;
    }
    save_setting('hr_service_tariffs_v4',['version'=>(int)$old['version']+1,'vehicles'=>$rows]);
    audit('hanoiride_service_tariffs','saved');
}
function hr_service_tariffs_panel(): void {
    $settings=hr_service_tariffs();
    ?><section class="panel"><h2>City tour & liên tỉnh — cấu hình giá V4</h2>
    <p>City tour: block 4 giờ đầu + giá mỗi giờ thêm. Liên tỉnh: hai mức VND/km, dưới 50 km và từ 50 km trở lên. Điền đủ hai ô của dịch vụ để bật báo giá cho nhóm xe. Xóa một mức để chuyển về báo giá thủ công.</p>
    <form method="post"><?php csrf_field(); ?><input type="hidden" name="op" value="service_tariffs_v4">
    <?php foreach(v3_pricing()['vehicles'] as $vehicle): $row=$settings['vehicles'][$vehicle['id']]??[]; ?>
    <fieldset><legend><?=e($vehicle['name'])?></legend><div class="editor-grid">
    <?php foreach(['city_first_four'=>'4 giờ đầu (VND/trọn xe)','city_extra_hour'=>'Mỗi giờ thêm (VND/giờ)','intercity_under_50'=>'Dưới 50 km (VND/km)','intercity_from_50'=>'Từ 50 km (VND/km)'] as $field=>$label): ?>
    <label><?=e($label)?><input type="number" min="0" max="999999999" step="1" name="service_rates[<?=e($vehicle['id'])?>][<?=$field?>]" value="<?=e((string)($row[$field]??''))?>" placeholder="Chưa cấu hình"></label>
    <?php endforeach; ?></div></fieldset><?php endforeach; ?>
    <p>Từ đúng 50 km, mức thứ hai áp dụng cho toàn bộ quãng đường. Phần vượt 4 giờ được làm tròn lên từng giờ.</p>
    <button class="button">Lưu giá dịch vụ</button></form></section><?php
}
