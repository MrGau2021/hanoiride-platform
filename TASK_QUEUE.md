# Task queue

| ID | Priority | Task | Acceptance | Status |
| --- | --- | --- | --- | --- |
| BR-01 | P0 | Select private GitHub repository and source boundary | Owner confirms account, repo name and root | Awaiting owner |
| BR-02 | P0 | Initialize Git and review first commit | All indexed files reviewed, sensitive paths excluded, no secrets | Blocked by BR-01 |
| BR-03 | P1 | Connect GitHub CLI | Owner signs in locally, gh auth status passes | Pending |
| BR-04 | P1 | Complete pre-push secret scan | Scan staged tree, packages and screenshots privately, report paths only | Pending |
| V5-01 | P1 | Complete visual homepage redesign | Five documented screenshot refinement rounds and responsive matrix | In progress |
| V5-02 | P1 | Implement Hana server integration | Admin encrypted key, provider, approved knowledge, limits, safe fallback, mock tests | Pending |
| V5-03 | P1 | Implement booking assistant tools | Backend validation, user review, no autonomous confirmation or payment | Pending |
| QA-01 | P1 | Run release regression | Booking/admin/Maps/dispatch/security and data-preserving update evidence | Pending |
| WA-01 | P1 | Verify official sender and webhook | Sender/template access, delivery evidence and owner-approved rollout | Pending |
| REL-01 | P1 | Build and verify release ZIP | Clean extraction and upgrade preserve configuration/media/data | Pending |
| RUN-01 | P2 | Design local runner implementation | Owner-approved issue identity, limited checkout, cancellation and PR controls | Proposal only |

| SEC-01 | P0 | Remove public personal test recipient and enforce send permission | Private server recipient, deny default, notification RBAC, no external sends during tests | Implemented on task/security-foundation |
| SEC-02 | P0 | Complete full application security review | Evidence for uploads, sessions, private links, SSRF, dispatch and pricing | Pending |
