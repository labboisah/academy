# Production readiness report

## Recommendation: No-Go

The application has passing automated checks and a successful isolated SQLite
backup/restore exercise, but it is not verified against a production-like
Ubuntu/Nginx/PHP-FPM/MySQL environment. Do not send live student, financial,
or assessment traffic until every blocked critical gate below has an owner,
evidence, and approval.

## Go-live gates

| Gate | Status | Evidence and remaining action | Owner |
|---|---|---|---|
| Application regression suite | Verified | Prompt 13 full-suite results are recorded in [TESTING.md](./TESTING.md). | Engineering |
| Dependency advisories | Verified | `composer audit --no-interaction` and `npm.cmd audit --audit-level=low` reported no known advisories. Repeat in CI/release pipeline. | Engineering |
| PHP runtime requirements | Verified locally | `composer check-platform-reqs --no-interaction` passed on PHP 8.3.16. Verify PHP-FPM, `pdo_mysql`, and extensions on the target host. | Infrastructure |
| Authentication and authorization | Verified in application tests | Login throttling, role/permission checks, scoped downloads, callback signatures, and sensitive workflows have feature coverage. Repeat role smoke tests against staging. | Engineering / Academy admin |
| Password reset privacy and abuse limits | Verified | Known and unknown addresses receive the same response; requests are limited by email+IP and IP. See `IdentityTest`. | Engineering |
| Security response headers | Verified in application tests | Baseline headers are asserted by `FoundationTest`. CSP is intentionally not enabled until the Livewire/Vite asset policy is tested. | Engineering |
| HTTPS, TLS, firewall, and HSTS | Blocked | No production host, domain, certificate, or firewall configuration was supplied. Apply and verify the TLS-only Nginx configuration in [DEPLOYMENT.md](./DEPLOYMENT.md). | Infrastructure |
| Production secrets and environment | Blocked | No production secret store or environment was available. Set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://…`, secure cookies, least-privilege database credentials, and provider secrets outside Git. | Infrastructure / Security |
| Secret exposure review | Not verified | `.env` is ignored, no `.env` file is tracked or present in Git history, and the tracked-file credential-pattern search found no matches. A dedicated history scanner was unavailable; run an approved secret scanner before release. | Security |
| Dependency service readiness | Verified locally | `/up` now checks database, cache, queue connection, and configured default filesystem. The live production versions of these services are unverified. | Infrastructure |
| Clean migration and restore | Verified for SQLite only | A temporary SQLite database migrated and seeded, was backed up, deliberately rolled back by one migration, restored, and checked for all applied migrations and seeded role rows. Restore exercise: 11.53 seconds; this is not a MySQL result or RTO. | Engineering |
| MySQL clean install and upgrade path | Blocked | No isolated MySQL test server/database was provisioned. Run clean-install and prior-release upgrade rehearsals on MySQL 8 before production. | Database administrator |
| Production backup automation and restore | Blocked | No production backup job, encryption key, off-site retention, monitoring, or restore target was available. Complete and evidence the runbook in [BACKUP_AND_RECOVERY.md](./BACKUP_AND_RECOVERY.md). | Infrastructure / Database administrator |
| Payment provider sandbox | Not verified | Automated provider tests use HTTP fakes. Perform Paystack and Flutterwave sandbox checkout, callback, replay, and refund/reconciliation checks with approved sandbox accounts. | Finance / Integration owner |
| AlignEx end-to-end CBT | Not verified | Signed callback and package flows are covered by automated tests; no live Academy-to-AlignEx environment round trip was run. Verify candidate, exam package, result, retries, and replay in both sandboxes. | Assessment / Integration owner |
| Queue worker and email delivery | Not verified | Queue retry and replay commands exist; no production mail gateway, worker service, bounce handling, or end-to-end email was available. | Infrastructure / Communications |
| Scheduler | Not applicable today | `php artisan schedule:list` reports no scheduled tasks. Install the scheduler trigger before any scheduled feature is enabled. | Engineering |
| Private/public storage and recovery | Not verified | Application authorization and private-disk use are covered in feature tests. Production object-store policy, versioning, backup, permissions, and restore are unverified. | Infrastructure |
| Query performance and capacity | Not verified | Reports are scoped and paginated and regression tests pass. No representative production-sized database or completed load test was available. The local `ab` attempt did not complete and provides no throughput evidence. | Engineering / Infrastructure |
| OPcache and PHP-FPM tuning | Not verified | CLI PHP does not establish FPM OPcache or worker settings. Verify on the target runtime and monitor memory/latency. | Infrastructure |
| NDPA/privacy operations | Blocked | No legal/privacy owner, retention schedule, processing inventory, processor agreements, or incident contacts were provided. Obtain review against the academy's actual obligations; this report is not a compliance certification. | Academy leadership / Privacy owner |
| Staff training, support, and incident response | Blocked | No named support contacts, trained administrators, or approved incident escalation path were supplied. Complete [OPERATIONS.md](./OPERATIONS.md) ownership fields before launch. | Academy leadership |
| Post-launch stabilization evidence | Blocked | The first production release has not occurred; no production logs, support cases, user feedback, or measured performance were provided. Begin the review in [OPERATIONS.md](./OPERATIONS.md) after an approved pilot. | Academy leadership / Engineering |

## Verified implementation changes

- Production debug is disabled in `.env.example`; production sessions default
  to secure cookies unless explicitly overridden.
- Baseline anti-sniffing, framing, referrer, and permissions headers are added
  globally.
- Password reset responses no longer disclose whether an address exists and
  have short-window email+IP and IP-only limits.
- `/up` uses Laravel's built-in health route instead of a shadowing custom
  route and probes the database, cache, queue, and configured filesystem.
- Local exam answer submission rejects a question belonging to another exam.

## Required release decision

Reassess only after blocked gates have evidence. If production TLS, secret
management, MySQL migration/upgrade, monitored backups with a verified restore,
payment and AlignEx sandbox round trips, queue/email delivery, and named
operational owners are still unverified, the recommendation remains **No-Go**.
