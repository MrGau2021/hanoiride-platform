# Proposed Windows local task runner

Status: design only. No service or remote port created.

Use an outbound polling process under a dedicated non-administrator Windows account. Poll only a configured private repository through gh/API. Allowlist owner numeric GitHub identities. Require a structured task, approval of the exact issue revision by an allowlisted owner, a target repository and allowed paths. Recheck approval before execution. A label alone is insufficient authorization.

Check out approved work in a dedicated task worktree. Keep production configs, local database directories and secrets outside that worktree. Do not treat a worktree as a security sandbox. Apply actual filesystem/network controls and retain Codex sandbox and approval controls. Invoke codex exec with a structured argument list, fixed working directory, configured time/token budget and a sanitized task file. Do not interpolate issue text into PowerShell.

Task states: proposed, approved, running, needs approval, failed, ready for review, canceled. Persist issue revision, branch, commit and sanitized test results. Screenshot artifacts stay private until a customer-data review. Use an exclusive repository lock to avoid overlapping runs.

Use a supervised child process, cancellation token and process-tree termination for stop requests. Poll stop/approval state at bounded intervals. Never execute arbitrary commands from issue comments or change sandbox settings on task instruction.

Allowlist test commands and define which can access paid APIs or external notification providers. Default to mocks and synthetic data. Failed security checks stop PR publication. Secret-scan the indexed diff before commit and check report artifacts before upload.

PR publication requires a configured authorization policy, allowed repository and clean secret scan. The runner must never merge or deploy production. Approvals involving credentials, paid operations or consequential external changes go to the owner.

Initial implementation prerequisites are GitHub repository approval, local gh authentication, Codex sandbox verification and a narrowly scoped pilot task. A Codex SDK integration is optional; CLI subprocess execution avoids an SDK dependency.
