<?php
namespace X24\Notifications;

final class ZaChatHttpTransport implements HttpTransportInterface {
    public function request(string $method,string $url,array $headers=[],?string $body=null): array {
        $p=parse_url($url);if(($p['scheme']??'')!=='https'||($p['host']??'')!=='api.zachat.vn'||isset($p['user'])||isset($p['pass'])||isset($p['port'])||!str_starts_with($p['path']??'','/api/v1/'))throw new \InvalidArgumentException('Endpoint ZaChat không hợp lệ.');
        $timeout=$method==='GET'?8:40;$lines=['Accept: application/json'];foreach($headers as $key=>$value){if(preg_match('/[\r\n]/',$key.$value))throw new \InvalidArgumentException('Header không hợp lệ.');$lines[]=$key.': '.$value;}
        if(function_exists('curl_init')){$ch=curl_init($url);curl_setopt_array($ch,[CURLOPT_CUSTOMREQUEST=>$method,CURLOPT_HTTPHEADER=>$lines,CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>4,CURLOPT_TIMEOUT=>$timeout,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS]);if($body!==null)curl_setopt($ch,CURLOPT_POSTFIELDS,$body);$response=curl_exec($ch);$status=(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE);curl_close($ch);return ['status'=>$status,'body'=>$response===false||strlen($response)>1048576?null:$response,'uncertain'=>$response===false||strlen($response)>1048576];}
        if(!filter_var(ini_get('allow_url_fopen'),FILTER_VALIDATE_BOOLEAN))throw new \RuntimeException('Cần cURL hoặc HTTPS stream wrapper.');$context=stream_context_create(['http'=>['method'=>$method,'header'=>implode("\r\n",$lines),'content'=>$body??'','timeout'=>$timeout,'ignore_errors'=>true,'follow_location'=>0],'ssl'=>['verify_peer'=>true,'verify_peer_name'=>true,'peer_name'=>'api.zachat.vn']]);$response=@file_get_contents($url,false,$context,0,1048577);$status=0;foreach($http_response_header??[] as $line)if(preg_match('~^HTTP/\S+\s+(\d{3})~',$line,$m))$status=(int)$m[1];return ['status'=>$status,'body'=>$response===false||strlen($response)>1048576?null:$response,'uncertain'=>$response===false||strlen($response)>1048576];
    }
}

final class ZaChatProvider implements NotificationProviderInterface {
    public function __construct(private HttpTransportInterface $http,private string $key){}
    public function send(array $message): ProviderResult {
        $account=(string)($message['account_id']??'');$thread=(string)($message['thread_id']??'');$tracking=(string)($message['tracking_id']??'');$text=(string)($message['text']??'');
        if(!preg_match('/^acc_[A-Za-z0-9_-]{1,120}$/',$account)||!preg_match('/^[0-9]{5,80}$/',$thread)||!preg_match('/^[a-f0-9]{40}$/',$tracking)||trim($text)===''||mb_strlen($text)>2000)return new ProviderResult('failed',null,'personal_configuration');
        try{\rate_limit('zachat-send:'.$account,10,60);}catch(\InvalidArgumentException){return new ProviderResult('failed',null,'rate_limit','LOCAL_RATE',true,429);}
        $health=$this->http->request('GET','https://api.zachat.vn/api/v1/accounts',['Authorization'=>'Bearer '.$this->key]);if(!empty($health['uncertain'])||(int)($health['status']??0)!==200)return new ProviderResult('failed',null,'account_check_failed',null,false,(int)($health['status']??0));
        try{$accounts=json_decode((string)$health['body'],true,32,JSON_THROW_ON_ERROR);}catch(\JsonException){return new ProviderResult('failed',null,'account_check_failed');}if(!is_array($accounts)||!is_array($accounts['data']??null))return new ProviderResult('failed',null,'account_check_failed');$selected=null;foreach($accounts['data'] as $a)if(is_array($a)&&($a['id']??'')===$account)$selected=$a;if(!$selected||($selected['channel']??'')!=='zalo_personal'||!is_array($selected['capabilities']??null)||!in_array('send_text',$selected['capabilities'],true))return new ProviderResult('failed',null,'permission_denied');if(($selected['is_online']??false)!==true)return new ProviderResult('failed',null,'account_offline');
        $body=json_encode(['idempotency_key'=>$tracking,'type'=>'text','text'=>$text],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
        $response=$this->http->request('POST','https://api.zachat.vn/api/v1/accounts/'.rawurlencode($account).'/threads/'.$thread.'/messages',['Authorization'=>'Bearer '.$this->key,'Content-Type'=>'application/json'],$body);
        return self::interpret($response,$account,$thread);
    }
    public static function interpret(array $r,string $account,string $thread): ProviderResult {
        $http=(int)($r['status']??0);if(!empty($r['uncertain'])||!is_string($r['body']??null)||$http>=500||$http===0)return new ProviderResult('unknown',null,'provider_uncertain',null,false,$http);
        try{$data=json_decode($r['body'],true,32,JSON_THROW_ON_ERROR);}catch(\JsonException){return new ProviderResult('unknown',null,'invalid_provider_response',null,false,$http);}
        if(!is_array($data))return new ProviderResult('unknown',null,'invalid_provider_response',null,false,$http);
        if($http===429)return new ProviderResult('failed',null,'rate_limit','RATE_LIMITED',true,429);
        if($http>=400){$code=(string)($data['error']['code']??'HTTP'.$http);$category=match($code){'UNAUTHORIZED'=>'token_invalid','PLAN_EXPIRED','PLAN_NOT_INCLUDED'=>'plan_unavailable','ACCOUNT_OFFLINE'=>'account_offline','USER_NOT_FOUND','THREAD_NOT_VISIBLE'=>'recipient_unavailable','FORBIDDEN_SCOPE','ORG_SUSPENDED'=>'permission_denied',default=>'provider_rejected'};return new ProviderResult('failed',null,$category,preg_match('/^[A-Z0-9_]{1,64}$/',$code)?$code:'PROVIDER_ERROR',false,$http);}
        if($http===202&&($data['status']??'')==='pending')return new ProviderResult('accepted',null,null,null,false,202);
        $m=$data['message']??null;if(!in_array($http,[200,201],true)||($data['status']??'')!=='sent'||!is_array($m)||!preg_match('/^[A-Za-z0-9_-]{1,190}$/',(string)($m['id']??'')))return new ProviderResult('unknown',null,'invalid_provider_response',null,false,$http);
        if(($m['account_id']??'')!==$account||($m['thread_id']??'')!==$thread||($m['is_group']??null)!==false||($m['direction']??'')!=='out')return new ProviderResult('unknown',null,'recipient_response_mismatch',null,false,$http);
        if(!empty($data['unsent_text']))return new ProviderResult('unknown',(string)$m['id'],'partial_send',null,false,$http);
        return new ProviderResult('accepted',(string)$m['id'],null,null,false,$http);
    }
}
