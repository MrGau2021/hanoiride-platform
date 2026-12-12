<?php
namespace X24\Notifications;
class ZbsTemplateProvider implements NotificationProviderInterface {
    public function __construct(private HttpTransportInterface $transport,private string $accessToken) {}
    public function send(array $message): ProviderResult {
        $uid=($message['recipient_type']??'phone')==='uid';$url=$uid?'https://openapi.zalo.me/v3.0/oa/message/template':'https://business.openapi.zalo.me/message/template';$recipient=(string)($message['recipient']??'');
        if($uid){if(!preg_match('/^[0-9]{5,80}$/',$recipient))return new ProviderResult('failed',null,'invalid_recipient');$body=['user_id'=>$recipient];}else{try{$phone=\d5_phone($recipient);}catch(\InvalidArgumentException){return new ProviderResult('failed',null,'invalid_recipient');}$body=['phone'=>'84'.substr($phone,1),'tracking_id'=>$message['tracking_id']];}
        if(!preg_match('/^[A-Za-z0-9_-]{1,190}$/',(string)($message['template_id']??'')))return new ProviderResult('failed',null,'invalid_template');$body['template_id']=(string)$message['template_id'];$body['template_data']=$message['template_data'];
        try{$response=$this->transport->request('POST',$url,['access_token'=>$this->accessToken,'Content-Type'=>'application/json'],json_encode($body,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));}catch(\Throwable){return new ProviderResult('unknown',null,'network_error');}
        return self::interpret($response,$uid);
    }
    public static function interpret(array $response,bool $uid=false): ProviderResult {
        $status=(int)($response['status']??0);if($status===429)return new ProviderResult('failed',null,'rate_limit','HTTP429',true,429);if(!empty($response['uncertain'])||$status===0||$status===408||$status>=500)return new ProviderResult('unknown',null,'provider_timeout',null,false,$status);
        try{$data=json_decode($response['body']??'',true,32,JSON_THROW_ON_ERROR);}catch(\Throwable){return new ProviderResult('unknown',null,'invalid_response',null,false,$status);}
        if(!array_key_exists('error',$data))return new ProviderResult('unknown',null,'invalid_response',null,false,$status);$error=(int)$data['error'];
        if($error===0&&$status>=200&&$status<300){$id=(string)($data['data'][$uid?'message_id':'msg_id']??'');return $id!==''?new ProviderResult('accepted',$id,null,'0',false,$status):new ProviderResult('unknown',null,'missing_message_id','0',false,$status);}
        $category=match($error){-124=>'token_invalid',-104=>'app_secret_invalid',-109,-111,-1121,-1122,-1124,-113,-1131,-116,-121,-122,-130,-131,-132,-153,-249=>'invalid_template',-108=>'invalid_recipient',-118,-139,-140,-141=>'recipient_ineligible',-115,-126,-137=>'insufficient_balance',-144,-1441,-147,-1471,-1472,-160=>'quota_exceeded',-117,-120,-125,-135,-1351,-136,-138,-1381,-145=>'permission_denied',-133=>'quiet_hours',-100=>'unknown_error',default=>'provider_error'};
        return new ProviderResult($error===-100?'unknown':'failed',null,$category,(string)$error,false,$status);
    }
}
