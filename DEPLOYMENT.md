# Deployment and rollback

Active target is AZDIGI shared PHP hosting with an existing MySQL database and config/database.php. Preserve the actual hosted configuration, settings, media and accounts.

Before deployment, privately back up the database and document root. Verify backup integrity and store it outside public web paths and Git. Record the current release and archive hash. The setup phase did not obtain a new hosting backup.

Existing build command from workspace root:
HR_PACKAGE_VARIANT=v3 php scripts/package-hanoiride-ultra.php
In PowerShell set the process environment variable before invoking the bundled .runtime/php/php.exe. This builder creates archives under dist/hanoiride-v3 and physical hash assets. It labels a production archive even while source metadata remains staging. Treat it as a candidate until verified.

Review the complete ZIP member list before distribution. Full archives may carry local configuration or data and must be inspected. The bridge setup did not rebuild or approve them. Update archives must exclude database, storage, uploads, private config and site-specific server rules. Validate config/release.json changes separately.

Extract the final update archive into a clean test copy, verify data/config/media preservation and run relevant regression plus desktop/mobile browser checks. Upload only the reviewed update archive to the correct document root. Deployment requires explicit owner approval.

Rollback by restoring previous application files with the matching compatible database backup if schema changed. Do not blindly overwrite newer bookings with an old backup. Prefer backward-compatible additive schema changes and a tested recovery procedure.

Available isolated checks include PHP syntax, scripts/audit-home-062.php and scripts/audit-hanoiride-whatsapp.php. Review each audit preconditions before running: some create synthetic database records or call local HTTP. The parent npm build/lint/typecheck/test commands target the legacy Next.js app.

## Staging one-time WhatsApp testing

Set HR_WHATSAPP_TEST_RECIPIENT privately in the hosting process environment only when a specific one-time test is separately authorized. Use E.164 format. Leave it absent to disable the test. This value is never bundled into Git or a ZIP. The operator needs both settings.manage and notifications.send permissions. Existing one-use marker records are preserved, so this change does not re-enable a completed test.

No live API test or production rollout is implied by installing this change.
