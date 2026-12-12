<?php
namespace X24\Notifications;
interface NotificationProviderInterface {public function send(array $message): ProviderResult;}
final class ProviderResult {
    public function __construct(public string $status,public ?string $messageId=null,public ?string $category=null,public ?string $code=null,public bool $retryable=false,public ?int $httpStatus=null) {}
}
interface HttpTransportInterface {public function request(string $method,string $url,array $headers=[],?string $body=null): array;}
final class OfficialHttpTransport implements HttpTransportInterface {
    public function request(string $method,string $url,array $headers=[],?string $body=null): array {
        $parts=parse_url($url);if(($parts['scheme']??'')!=='https'||!in_array($parts['host']??'',['business.openapi.zalo.me','openapi.zalo.me','oauth.zaloapp.com'],true)||isset($parts['user'])||isset($parts['port']))throw new \InvalidArgumentException('Endpoint không thuộc API Zalo được hỗ trợ.');
        $lines=['Accept: application/json'];foreach($headers as $key=>$value){if(preg_match('/[\r\n]/',$key.$value))throw new \InvalidArgumentException('Header không hợp lệ.');$lines[]=$key.': '.$value;}
        if(function_exists('curl_init')){$handle=curl_init($url);curl_setopt_array($handle,[CURLOPT_CUSTOMREQUEST=>$method,CURLOPT_HTTPHEADER=>$lines,CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>4,CURLOPT_TIMEOUT=>8,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS]);if($body!==null)curl_setopt($handle,CURLOPT_POSTFIELDS,$body);$response=curl_exec($handle);$status=(int)curl_getinfo($handle,CURLINFO_RESPONSE_CODE);$error=$response===false;curl_close($handle);if($error)return ['status'=>$status,'body'=>null,'uncertain'=>true];if(strlen($response)>1048576)return ['status'=>$status,'body'=>null,'uncertain'=>true];return ['status'=>$status,'body'=>$response,'uncertain'=>false];}
        if(!filter_var(ini_get('allow_url_fopen'),FILTER_VALIDATE_BOOLEAN))throw new \RuntimeException('Hosting cần cURL hoặc HTTPS stream wrapper để sử dụng API; chế độ thủ công vẫn hoạt động.');
        $context=stream_context_create(['http'=>['method'=>$method,'header'=>implode("\r\n",$lines),'content'=>$body??'','timeout'=>8,'ignore_errors'=>true,'follow_location'=>0,'protocol_version'=>1.1],'ssl'=>['verify_peer'=>true,'verify_peer_name'=>true,'peer_name'=>$parts['host']]]);$response=@file_get_contents($url,false,$context,0,1048577);$status=0;foreach($http_response_header??[] as $line)if(preg_match('~^HTTP/\S+\s+(\d{3})~',$line,$match))$status=(int)$match[1];return ['status'=>$status,'body'=>$response===false||strlen($response)>1048576?null:$response,'uncertain'=>$response===false];
    }
}
