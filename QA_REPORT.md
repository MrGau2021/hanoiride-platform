# QA report

Setup scope: local inspection and documentation. No website feature edits, database reset, live messages or GitHub push in this setup.

Checks performed: workspace structure, Git repository discovery, root git status/rev-parse, git/codex version, codex exec help, local PHP version/modules, dependency SDK presence, source pattern scan and ignore review.

Findings:
- No .git found in inspected source directories. Runtime, dependency, artifact and release trees were pruned. Current root is not inside a Git repository.
- No branches, remotes or commit history available to audit.
- 24 sensitive file candidates located. Values were not printed. Exact paths and scanner scope are in docs/BRIDGE_SCAN_FINDINGS.json.
- Zero credential-shaped string matches in 1,062 source files under scanner scope. The scan excludes .runtime, dist, release, artifacts, vendor, node_modules and .next. These excluded locations must remain untracked.
- .gitignore expanded to exclude archives, SQL, database files, runtime data, credentials, private outputs and copied deployment sources.
- GitHub authentication and first-commit index protection are NOT TESTED until repository initialization and GitHub CLI setup.
- No new application regression or performance run was required for documentation/ignore-only setup.

Prior QA evidence is recorded in PROJECT_STATUS.md. It does not establish complete V5 acceptance.

## Security foundation validation — 2026-12-12

- PASS: PHP application syntax checks.
- PASS: tests/whatsapp-test-recipient.php covers absent, malformed and explicitly configured recipient.
- PASS: 12 public homepage tariff checks.
- PASS: isolated WhatsApp checkout, consent, mock delivery, de-duplication, webhook and opt-out. External sends 0.
- Recovered: initial regression returned DB-CONNECTION because isolated MariaDB was stopped. Started existing test database and reran successfully.
- Manual review: send_one_test verifies notifications.send before dispatch; UI hides send controls without that permission.
- NOT TESTED: live sender, paid APIs, production deployment, full browser matrix.
- No schema migration required. Existing settings, booking and one-use marker records retained.
