# HanoiRide agent instructions

Scope is this PHP/MySQL application. The parent workspace also contains XE GHÉP 24H and the legacy Next.js application. Modify those only under a task explicitly naming them.

Work only on owner-approved tasks. Create a task branch after Git is initialized. Never merge main, push, create a remote repository, deploy production or activate paid APIs without the applicable owner authorization. Current setup authorizes local preparation only.

Read PROJECT_CONTEXT.md, PROJECT_STATUS.md and TASK_QUEUE.md before implementation. Inspect the source and callers before editing. Preserve bookings, admin accounts, settings, uploaded media and secrets. Use versioned additive migrations. Test upgrades using an isolated copy and synthetic data. No production database resets or seed imports.

Keep credentials server-side and encrypted through existing helpers. Never print tokens or private trip links in logs or reports. Check the index and staged diff for sensitive files before every commit. Screenshots must exclude customer data, private URLs and admin secrets.

Follow existing PHP conventions and reuse validation, permissions, CSRF, pricing and dispatch services. Verify PHP syntax and relevant regression scripts. Browser-test visual changes at desktop and mobile sizes, retain screenshots privately and record actual results. Do not claim API delivery, performance scores, accessibility conformance or production readiness without evidence.

Do not send messages, collect payments or run live API calls with costs under routine tests. An explicit scoped sending authorization is required. WhatsApp serves consenting customers and Zalo serves drivers.

Update QA_REPORT.md, PROJECT_STATUS.md, TASK_QUEUE.md and CHANGELOG.md with each deliverable. Include changed files, test results, package hash and remaining limitations in the PR. Secrets and production data belong outside Git. Keep the existing sandbox and approval controls enabled.
