# Functional results

PASS: 19 PHP request checks in an isolated MySQL/MariaDB database. UK, Australia, Singapore, US and Korea number scenarios; saved pending state; encrypted flight metadata; replay idempotency; round-trip inputs; invalid consent/time/party/bags/terminal rejected; customer linkage; international number not assumed to be Zalo; no notification logs/queue created by requests.

PASS: 71 HTTP checks: 18 English public routes, noindex, protected app/config/SQL/storage paths, unknown-token 404, missing-CSRF rejection, English 404, session-only confirmation privacy and bundled assets.

PASS browser: UK journey→vehicle preference→passenger→review→database save→HR reference. Admin login and new request visible; CMS save persists. Review name formatting corrected and rechecked; +44 normalized. Mobile menu/Escape, secure pass, welcome sign and seven homepage widths checked. No messages or payments sent. These are simulated personas, not real user research.

PASS update archive test: actual ZIP extracted into configured isolated root; hashes of every existing table content plus DB/deployment/runtime config preserved. SQL and source never use production customer data.

FAIL fresh zero-installation: actual staging ZIP extracted to clean root, first request HTTP 503 DB-CONFIG. No database import or configuration edit was made in that root. Configured functional tests used a separate provisioned MySQL test database and are not evidence of zero installation.

NOT TESTED: full driver/vehicle assignment and conflict regression for international requests, actual upload/backup/restore in this revision, cross-browser suite, real WhatsApp/email/flight tracking/payment integrations, production hosting deployment. Airport welcome sign print/PDF control exists but actual exported PDF was not verified. Semantic international numbering-plan validation is not provided; normalization and E.164-shaped length/syntax are checked.
