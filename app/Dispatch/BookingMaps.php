<?php
function d5_map_point(string $value,string $label='Vị trí'): ?array {
    $value=trim($value);if($value==='')return null;if(mb_strlen($value)>2048||preg_match('/[\x00-\x1f\x7f<>]/u',$value))throw new InvalidArgumentException($label.': nội dung chưa hợp lệ hoặc quá dài.');
    if(preg_match('/^([+-]?[0-9]{1,3}(?:\.[0-9]+)?)\s*[,;]\s*([+-]?[0-9]{1,3}(?:\.[0-9]+)?)$/',$value,$m)){
        $lat=(float)$m[1];$lng=(float)$m[2];if(abs($lat)>90||abs($lng)>180)throw new InvalidArgumentException($label.': vĩ độ cần trong -90 đến90, kinh độ -180 đến180.');$format=fn(float $n)=>$n==0?'0':rtrim(rtrim(sprintf('%.8F',$n),'0'),'.');$query=$format($lat).','.$format($lng);return ['kind'=>'coordinates','input'=>$value,'label'=>$query,'url'=>'https://www.google.com/maps/search/?api=1&query='.rawurlencode($query)];
    }
    if(preg_match('~^(?:https?://|//|www\.|[a-z][a-z0-9+.-]*:)~i',$value)){
        $p=parse_url($value);$host=mb_strtolower((string)($p['host']??''));$path=$p['path']??'/';$decoded=rawurldecode($value);
        $hostOk=in_array($host,['google.com','www.google.com','maps.google.com','google.com.vn','www.google.com.vn','maps.google.com.vn'],true)&&($path==='/maps'||str_starts_with($path,'/maps/')||(str_starts_with($host,'maps.google.')&&$path==='/'));
        $short=($host==='maps.app.goo.gl'&&preg_match('~^/[A-Za-z0-9_-]{3,128}/?$~',$path))||($host==='goo.gl'&&preg_match('~^/maps/[A-Za-z0-9_-]{3,128}/?$~',$path));
        if(strtolower($p['scheme']??'')!=='https'||!filter_var($value,FILTER_VALIDATE_URL)||isset($p['user'])||isset($p['pass'])||isset($p['port'])||strlen($value)>2048||preg_match('/[\x00-\x1f\x7f\\\\]/',$decoded)||str_contains(rawurldecode($path),'/../')||(!$hostOk&&!$short))throw new InvalidArgumentException($label.': chỉ nhận link HTTPS của Google Maps, tên địa điểm hoặc tọa độ.');
        return ['kind'=>'url','input'=>$value,'label'=>'Vị trí chia sẻ trên Google Maps','url'=>$value];
    }
    if(mb_strlen($value)<2||mb_strlen($value)>300)throw new InvalidArgumentException($label.': tên địa điểm cần từ2 đến300 ký tự.');$url='https://www.google.com/maps/search/?api=1&query='.rawurlencode($value);if(strlen($url)>2048)throw new InvalidArgumentException($label.': rút gọn tên địa điểm hoặc dùng link Chia sẻ Google Maps.');return ['kind'=>'query','input'=>$value,'label'=>$value,'url'=>$url];
}
function d5_driver_map_url(?array $point): string {
    if(!$point||($point['kind']??'')==='query')return '';
    $url=(string)($point['url']??'');$path=(string)(parse_url($url,PHP_URL_PATH)??'');
    if(($point['kind']??'')==='coordinates'||str_starts_with($path,'/maps/search')){
        parse_str((string)(parse_url($url,PHP_URL_QUERY)??''),$query);
        $target=($point['kind']??'')==='coordinates'?($point['label']??''):($query['query']??'');
        $params=['api'=>'1','destination'=>$target,'travelmode'=>'driving','dir_action'=>'navigate'];
        if(!empty($query['query_place_id']))$params['destination_place_id']=$query['query_place_id'];
        elseif(!preg_match('/^[+-]?[0-9]+(?:\.[0-9]+)?\s*,\s*[+-]?[0-9]+(?:\.[0-9]+)?$/D',$target))return '';
        return 'https://www.google.com/maps/dir/?'.http_build_query($params,'','&',PHP_QUERY_RFC3986);
    }
    // Explicit Google share links retain the location supplied by the customer.
    return ($point['kind']??'')==='url'?$url:'';
}
function d5_maps_input(array $input): array {return ['pickup'=>d5_map_point(input_text($input,'pickup_map',0,2048),'Vị trí đón'),'dropoff'=>d5_map_point(input_text($input,'dropoff_map',0,2048),'Vị trí trả')];}
function d5_maps_any(array $maps): bool {return !empty($maps['pickup'])||!empty($maps['dropoff']);}
function d5_maps_save(int $id,array $maps): void {if(d5_maps_any($maps))save_setting('booking_maps_'.$id,['cipher'=>encrypt_secret(d5_json($maps))]);}
function d5_booking_maps(int $id): array {$stored=setting('booking_maps_'.$id);if(empty($stored['cipher']))return ['pickup'=>null,'dropoff'=>null];$maps=json_decode(decrypt_secret($stored['cipher']),true,32,JSON_THROW_ON_ERROR);return ['pickup'=>$maps['pickup']??null,'dropoff'=>$maps['dropoff']??null];}
function d5_map_address(array $input,string $field,?array $point): string {$value=input_text($input,$field,0,300);if($value===''&&$point)$value=$point['kind']==='url'?($field==='pickup'?'Vị trí đón theo Google Maps':'Vị trí trả theo Google Maps'):mb_substr(($point['kind']==='coordinates'?'Tọa độ ':'Địa điểm: ').$point['label'],0,300);return input_text([$field=>$value],$field,5,300);}
function d5_maps_admin_panel(int $id): void {$maps=d5_booking_maps($id);if(!d5_maps_any($maps))return;echo '<section class="form-card"><h2>Vị trí đón / trả Google Maps</h2>';foreach(['pickup'=>'Mở vị trí đón','dropoff'=>'Mở vị trí trả'] as $key=>$label)if($maps[$key])echo '<p><a class="button soft" href="'.e($maps[$key]['url']).'" target="_blank" rel="noopener noreferrer">'.e($label).' ↗</a> <span>'.e($maps[$key]['label']).'</span></p>';echo '</section>';}
