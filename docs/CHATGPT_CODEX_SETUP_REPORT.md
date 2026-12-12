# ChatGPT–Codex setup report

Date: 2026-12-12

## Discovery

| Item | Observed state |
| --- | --- |
| Workspace | D:/Codex/web xeghephanam |
| HanoiRide source | hanoiride/ |
| Public host | https://quocte.noibainow.com/ |
| XE GHÉP / earlier sources | src/, public/, supabase/ (Next.js/React/Supabase), hosting-php/ (earlier PHP/SQLite), hosting-mysql/ and production-src/ (copied MySQL PHP trees) |
| Git | 2.56.0.windows.4 available; workspace is not a repository |
| Branches / remotes / history | Unavailable because no source repository was discovered |
| GitHub connection | No configured source remote; authentication NOT TESTED |
| Codex CLI | 0.174.0-alpha.17 available; codex exec help succeeds |
| Codex SDK | @openai/codex-sdk not found in workspace node_modules; SDK import NOT TESTED |
| GitHub CLI | gh not found in PATH |
| PHP | Bundled .runtime/php/php.exe, 8.4.28 |
| PDO drivers | pdo_mysql and pdo_sqlite present |
| Other PHP modules | openssl, mbstring, fileinfo, GD, zip present; cURL absent from this CLI module listing |
| Current application database | MySQL/MariaDB; inspect local config privately for exact connection |
| Isolated test DB | .runtime/hanoiride-v3-mariadb/, local MariaDB on 3312 |
| Other DB locations | hanoiride/database/, hosting-mysql/database/, hosting-php/database/, production-src/database/, .runtime/* database/data trees |
| Upload/runtime paths | storage/, media/, uploads/ wherever configured, plus .runtime and deployment copies |
| Private config | */config/database.php, */config/deployment.php, .env*, INSTALL-KEY and ADMIN_ACCESS outputs |
| Packages | dist/, release/, *.zip; private runtime outputs must stay local |
| Build scripts | scripts/package-hanoiride-ultra.php, scripts/sync-hanoiride-v3.php; other scripts must be reviewed for target roots before running |

## Protection

Workspace .gitignore and hanoiride/.gitignore exclude credentials, runtime data, SQL, database files, archives, copied deployments and private outputs. Ignore rules do not remove previously committed files. No Git history exists in the inspected source directories, so historical secret scanning is NOT APPLICABLE here. No history was rewritten.

The source-only pattern scan covers 1,062 files and detected zero credential-shaped strings. It identifies 24 potentially sensitive file paths without printing values. See BRIDGE_SCAN_FINDINGS.json for scope, exclusions and paths. Pattern detection is incomplete by design. Before the first commit, inspect the staged file list and run a dedicated secret scanner over that exact tree. Packaging and screenshot outputs require a separate private review.

Configuration and customer data may be stored in encrypted database settings. Encryption does not make a database suitable for GitHub. Whole database files and SQL dumps remain excluded.

## Website and test status

The source release metadata is 0.8.9-staging. Subsequent homepage and WhatsApp patches exist locally and in separate update ZIPs. A unified V5 release is incomplete. Hosting was not modified in this setup, and its current UI/release state was not re-audited.

Available commands from the workspace:
- .runtime/php/php.exe -l hanoiride/index.php
- .runtime/php/php.exe scripts/audit-home-062.php
- .runtime/php/php.exe scripts/audit-hanoiride-whatsapp.php
- Other audit scripts under scripts/ and suites under tests/{e2e,integration,mysql,php,unit,zero}.
- npm run build, npm run lint, npm run typecheck, npm test, npm run test:e2e apply to the legacy Next.js application.

Some audits mutate an isolated database or require the local CGI harness. Read them first and confirm their safety guards. CLI cURL availability needs attention before real HTTP-provider tests. Do not infer the hosting module list from local PHP.

## GitHub workflow

1. ChatGPT proposes a task issue with scope, acceptance criteria, allowed API effects and required evidence.
2. The owner approves a specific issue revision and assigns Codex.
3. Codex creates task/<issue>-<slug>, implements, tests and updates project reports.
4. Codex creates a PR linked to the approved issue with screenshots and test evidence.
5. ChatGPT reviews the actual diff and evidence when supplied through an available GitHub connection.
6. Codex resolves review findings.
7. The owner approves merge and deployment separately. No automatic merge or production deploy.

Creating a GitHub repository, pushing, granting account permissions or paid service activation is outside this setup. ChatGPT and Codex do not gain an automatic live connection merely from these files.

## Remaining requirements

- Owner confirms GitHub owner/account, private repository name and whether only hanoiride/ or the full multi-site workspace is the repository root.
- Install/authenticate GitHub CLI through official channels when authorized. Credentials are entered locally.
- Initialize the approved source repository, inspect ignore coverage and staged files, run secret scanning and approve the initial commit/push.
- Configure branch protection, PR review and owner approval policy after repository creation.
- Implement and security-test the runner separately. No runner, public listener, remote control service or new scheduled job was installed here.
- Complete V5 UI/AI and release acceptance independently from this bridge setup.
