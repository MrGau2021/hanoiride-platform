<?php
namespace X24\Notifications;
/** Test dependency only. Never selectable through admin/provider configuration. */
final class MockProvider implements NotificationProviderInterface {
    public int $calls=0;
    public function __construct(private string $outcome='accepted') {}
    public function send(array $message): ProviderResult {$this->calls++;return match($this->outcome){'accepted'=>new ProviderResult('accepted','mock-'.substr(hash('sha256',$message['tracking_id']),0,20)), 'failed'=>new ProviderResult('failed',null,'permission_denied','-117'), 'rate_limit'=>new ProviderResult('failed',null,'rate_limit','HTTP429',true,429),default=>new ProviderResult('unknown',null,'provider_timeout')};}
}
