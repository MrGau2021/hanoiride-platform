<?php
foreach(['NotificationProviderInterface','ManualZaloProvider','ZbsTemplateProvider','MessageTemplateService','ZaChatProvider'] as $file)require_once ROOT.'/app/Services/Notifications/'.$file.'.php';
foreach(['Support','BookingMaps','ZaloConfig','ZaChat','DriverDispatch','Privacy','FleetService','FleetQuickImport','BookingService','Notifications','Webhook','ZaChatWebhook','Queue'] as $file)require_once __DIR__.'/'.$file.'.php';
foreach(['Admin','FleetPages','BookingPages','TripAdminPage','NotificationPages','ZaChatPage','DriverDispatchPage'] as $file)require_once __DIR__.'/'.$file.'.php';
