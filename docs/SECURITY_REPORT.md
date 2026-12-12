# Security status

PASS scoped checks: CSRF rejection, prepared SQL, escaped public fields, encrypted flight/contact metadata, session-scoped confirmation, unchanged secure-token lookup with invalid-token 404, private path denials in test harness, no secrets/config/database inside update archive. Admin uses existing roles/session authentication. Contact numbers are not automatically registered as messaging recipients. Requests do not trigger external notification or payment APIs.

Update archive excludes database/, storage/, existing database/deployment config and vendor data. Admin accounts remain in the existing database. Existing privacy anonymization now also removes encrypted hr_booking metadata for linked customers.

NOT TESTED in this revision: Apache/LiteSpeed deny-rule execution, upload script execution, restore exploit paths, live webhook signatures/cron, provider delivery, exhaustive penetration tests, real hosting permissions. Local harness applies equivalent deny rules but does not prove .htaccess compatibility. No compliance certification claimed.

NEEDS CONFIGURATION: MySQL connection for new installations; staging access authentication at hosting layer. Noindex is not access control. Production archive remains staging/fail-closed until legal/operator/domain approval; no public launch flag enabled.
