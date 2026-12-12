<?php
namespace X24\Notifications;
final class MessageTemplateService {
    public const VARIABLES=['brand_name','customer_name','customer_phone','booking_code','trip_code','pickup_address','dropoff_address','pickup_date','pickup_time','passenger_count','service_type','total_price','driver_name','driver_phone','driver_photo_url','vehicle_brand','vehicle_model','vehicle_color','vehicle_plate','vehicle_seats','vehicle_photo_url','trip_detail_url','hotline','website_url'];
    public const REQUIRED=['brand_name','customer_name','customer_phone','booking_code','pickup_address','dropoff_address','pickup_date','pickup_time','passenger_count','service_type','total_price','hotline','website_url'];
    public function validate(string $template): void {if(mb_strlen($template)>15000)throw new \InvalidArgumentException('Mẫu tin nhắn quá dài.');preg_match_all('/\{\{\s*([^{}]+?)\s*\}\}/u',$template,$matches);foreach($matches[1] as $name)if(!in_array($name,self::VARIABLES,true))throw new \InvalidArgumentException('Biến không được hỗ trợ: '.$name);if(preg_match('/\{\{[^}]*$|^[^{]*\}\}/u',$template))throw new \InvalidArgumentException('Cú pháp biến chưa hoàn chỉnh.');}
    public function render(string $template,array $values): string {
        $this->validate($template);$blocks=[];foreach(preg_split('/\n\s*\n/u',str_replace("\r\n","\n",$template)) as $block){$lines=[];foreach(explode("\n",$block) as $line){preg_match_all('/\{\{\s*([a-z_]+)\s*\}\}/u',$line,$matches);$omit=false;foreach($matches[1] as $key)if(!isset($values[$key])||(string)$values[$key]===''){if(in_array($key,self::REQUIRED,true))throw new \InvalidArgumentException('Thiếu thông tin bắt buộc cho tin nhắn: '.$key);$omit=true;}if(!$omit)$lines[]=preg_replace_callback('/\{\{\s*([a-z_]+)\s*\}\}/u',fn($m)=>(string)($values[$m[1]]??''),$line);}
            if(count($lines)===1&&preg_match('/^(THÔNG TIN |Xem chi tiết)/u',$lines[0]))continue;if($lines)$blocks[]=implode("\n",$lines);}
        $result=trim(implode("\n\n",$blocks));if(preg_match('/\{\{|\}\}|\b(?:undefined|null)\b/i',$result))throw new \InvalidArgumentException('Mẫu còn dữ liệu chưa hoàn chỉnh.');return $result;
    }
    public function parameters(array $template,array $context): array {
        $schema=json_decode($template['provider_schema']??'{}',true,64,JSON_THROW_ON_ERROR);if(($schema['status']??'')!=='ENABLE'||($schema['templateTag']??'')==='PROMOTION')throw new \InvalidArgumentException('Mẫu ZBS chưa được duyệt/kích hoạt cho giao dịch phù hợp.');$map=json_decode($template['parameter_map'],true,32,JSON_THROW_ON_ERROR);$params=[];$known=[];
        foreach($schema['listParams']??[] as $field){$name=(string)($field['name']??'');if(!preg_match('/^[A-Za-z0-9_]{1,100}$/',$name))throw new \InvalidArgumentException('Tên tham số provider không được hỗ trợ.');$known[]=$name;$variable=$map[$name]??'';if($variable!==''&&!in_array($variable,self::VARIABLES,true))throw new \InvalidArgumentException('Biến ánh xạ không hợp lệ.');$value=$variable!==''?($context['values'][$variable]??''):'';if(strtoupper((string)($field['type']??'STRING'))==='NUMBER'&&$variable==='total_price')$value=$context['raw_total']??'';$value=(string)$value;
            if($value===''&&!empty($field['require'])&&empty($field['acceptNull']))throw new \InvalidArgumentException('Thiếu tham số ZBS bắt buộc: '.$name);if($value===''){if(!empty($field['acceptNull']))$params[$name]='';continue;}
            if(isset($field['minLength'])&&mb_strlen($value)<(int)$field['minLength']||isset($field['maxLength'])&&mb_strlen($value)>(int)$field['maxLength'])throw new \InvalidArgumentException('Tham số ZBS vượt giới hạn ký tự: '.$name);$params[$name]=$value;
        }
        foreach(array_keys($map) as $key)if(!in_array($key,$known,true))throw new \InvalidArgumentException('Ánh xạ có tham số ngoài mẫu đã duyệt.');return $params;
    }
}
