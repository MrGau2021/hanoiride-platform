<?php
namespace X24\Notifications;
final class ManualZaloProvider implements NotificationProviderInterface {public function send(array $message): ProviderResult {return new ProviderResult('manual_pending');}}
