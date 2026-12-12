# Known issues and release blockers

No production release or production support dataset was provided for this
review. This list contains verified pre-launch gaps and documented operational
risks, not claims about incidents affecting live users. Production logs and
student records were not accessed.

| ID | Severity | Status | Issue / impact | Owner and next action |
|---|---|---|---|---|
| PRE-01 | Critical release gate | Blocked | Production is not deployed or verified; Prompt 13 recommendation is No-Go. | Academy leadership and Infrastructure: assign owners, close all Verified/Blocked gates in `PRODUCTION_READINESS.md`, and approve a controlled pilot. |
| PRE-02 | High release gate | Blocked | MySQL clean install, prior-schema upgrade, and rollback compatibility have not been tested on an isolated MySQL 8 instance. | Database administrator: rehearse migrations against clean and upgrade fixtures on MySQL 8. |
| PRE-03 | High release gate | Blocked | Automated, encrypted, off-site database and private-file backups and a production-like restore are not configured or verified. | Infrastructure/DBA: approve recovery targets and retention, implement monitored backups, and complete a MySQL plus file restore rehearsal. |
| PRE-04 | High release gate | Not verified | Paystack/Flutterwave sandbox and live Academy-to-AlignEx round trips have not been run; automated provider tests use fakes. | Finance and integration owners: run approved provider/AlignEx sandbox scenarios including replay, failures, and reconciliation. |
| PRE-05 | High release gate | Not verified | Production mail transport, queue worker supervision, alerting, and failure replay have not been verified. Email delivery is at-least-once and can duplicate if the worker fails after provider acceptance but before the delivery row is updated. | Infrastructure/Communications: configure the worker and mail gateway, monitor failures, document duplicate handling, and run a delivery/retry rehearsal. |
| PRE-06 | High release gate | Blocked | TLS, firewall, production secret management, PHP-FPM configuration, and HSTS are not verified on a host. | Infrastructure/Security: deploy the reviewed runbook, validate secure cookies/headers, and audit the environment without exposing secrets. |
| PRE-07 | High release gate | Blocked | No approved retention schedule, privacy owner, processing inventory, or legal/privacy review is recorded. | Academy leadership/privacy owner: assess actual Nigeria Data Protection Act obligations and approve notices, retention, rights handling, processors, and incident escalation. |
| PRE-08 | Medium release gate | Not verified | No representative production-sized load test or query profile exists. A bounded local `ab` attempt did not finish, so no capacity result is available. | Engineering/Infrastructure: profile and load-test a representative staging database and publish measured limits. |
| PRE-09 | Medium operational | Blocked | Support contacts, staff training, incident ownership, and an approved support/ticket process have not been supplied. The application does not provide a production support-case system. | Academy leadership: name owners, select the system of record, train staff, and test escalation. |
| PRE-10 | Medium security | Not verified | No dedicated secret-history scanner or independent penetration test was available. Existing repository checks are not a security certification. | Security: run an approved secret scanner over repository history and commission an appropriately scoped security review before launch. |
| ARCH-01 | Product scope | Not planned | The application is intentionally single-academy: no tenant identifiers, tenant-aware authorization, provisioning, per-tenant billing, or tenant isolation. It must not be marketed as SaaS. | Product/Architecture: use `SAAS_READINESS.md` and real pilot requirements before approving a separate multi-tenant programme. |
| OPS-01 | Operational risk | Known behavior | Email queue delivery is at-least-once; under a narrow worker/provider failure window, retries may send duplicates. | Communications owner: inspect delivery status before retrying and coordinate with the mail provider; revisit idempotent delivery after observing actual provider capabilities. |

## Post-launch incident review

There are no verified post-launch incidents to track or regression-test because
the first production release has not occurred. Do not create speculative
production defects. After a controlled release, record each real issue in the
academy-approved tracker with severity, impact, safe evidence, owner, fix, and
a regression test. Update this document only from verified reports.
