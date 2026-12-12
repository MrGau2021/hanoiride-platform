<?php
require dirname(__DIR__).'/app/WhatsAppAdmin.php';
$previous=getenv('HR_WHATSAPP_TEST_RECIPIENT');
try {
    foreach(['', 'not-a-phone', '+00', '+1234567', "+447700900123
injected"] as $invalid) {
        putenv('HR_WHATSAPP_TEST_RECIPIENT='.$invalid);
        if(hr_wa_test_recipient()!=='') throw new RuntimeException('Invalid recipient accepted');
    }
    putenv('HR_WHATSAPP_TEST_RECIPIENT=+447700900123');
    if(hr_wa_test_recipient()!=='+447700900123') throw new RuntimeException('Configured recipient rejected');
    echo "PASS: missing and malformed recipient disabled; valid explicit recipient accepted. No transport used.
";
} finally {
    putenv($previous===false?'HR_WHATSAPP_TEST_RECIPIENT':'HR_WHATSAPP_TEST_RECIPIENT='.$previous);
}
