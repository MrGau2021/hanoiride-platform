# Project status

Recorded 2026-12-12.

Implemented in source: PHP/MySQL booking, Maps integration, pricing and capacity matching, dispatch/admin, private trip pass, public name sign, bank-transfer QR, hotel/partner/content directories, customer WhatsApp and separate driver Zalo.

Evidence from recent work: one owner-authorized WhatsApp test from admin was accepted by Meta and received by the owner. Homepage tariff audit passed 12 checks. Local WhatsApp audit passed checkout consent, mock delivery, duplicate protection, webhook and opt-out with zero external sends.

Homepage V5 is partial. Header navigation, service editorial section, FAQ assistance, fleet category images and contact CTA changes exist. Last fleet changes have not received full responsive visual review. No complete V5 release approval exists.

Hana AI, approved knowledge management, AI draft tools, AI cost dashboard and end-to-end live AI verification remain unimplemented. Five design refinement rounds, global benchmark, responsive matrix and measured performance are incomplete.

Blockers for the GitHub bridge: no Git repository, branches or remote detected. GitHub CLI is absent from PATH. Repository creation/push awaits owner confirmation. No existing Git history is available for historical secret scanning. Source pattern scan found zero credential-shaped strings under its documented scope, which is not proof that all files are clean.

Do not equate a ZIP filename with production acceptance. No production deployment is authorized by this setup.

## 2026-12-12 — Security foundation branch

Repository main is now published at MrGau2021/hanoiride-platform, baseline 1c9cf46. Development branch task/security-foundation contains the first security changes. Earlier bridge blockers above are historical.

The staging one-time WhatsApp recipient now comes only from private server environment HR_WHATSAPP_TEST_RECIPIENT. Missing or malformed values disable the test. Sending requires notifications.send as well as settings.manage and CSRF. Existing operational data and schema are unchanged.

Full security audit, V5 visual acceptance and Hana implementation remain open. This branch is a scoped security foundation, not platform completion.
