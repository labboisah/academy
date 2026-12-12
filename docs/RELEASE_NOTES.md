# Release notes

## Prompt 13 - Production hardening and readiness

### Application changes

- Replaced the custom `/up` response with Laravel's built-in health route and
  added database, cache, queue, and configured-filesystem probes.
- Added baseline global response headers: `X-Content-Type-Options`,
  `X-Frame-Options`, `Referrer-Policy`, and `Permissions-Policy`.
- Made password reset responses indistinguishable for known and unknown
  addresses and added email+IP and IP-only request limits.
- Made secure session cookies the default when `APP_ENV=production`; turned
  off debug in the environment template.
- Rejected local exam submissions that reference a question from another exam.

### Operational impact

- `/up` returns `{"status":"up"}` for JSON health probes only when application
  dependencies respond; monitors must send `Accept: application/json`.
- Reset requests now display a generic response and may be throttled after
  five requests per address/IP combination or ten per IP in one minute.
- Configure TLS/HSTS, production secrets, MySQL, email, payments, AlignEx,
  backups, workers, monitoring, privacy ownership, and support contacts before
  go-live. Details and unresolved gates are in
  [PRODUCTION_READINESS.md](./PRODUCTION_READINESS.md).

### Verification

See [TESTING.md](./TESTING.md) for actual test, audit, restore, build, and
formatting commands and results. The production recommendation remains
**No-Go** until infrastructure gates are evidenced.

## Prompt 14 - Pre-launch stabilization and SaaS assessment

This is an engineering documentation update, not a production application
release. No production deployment or user-data review was performed because
the first academy release has not occurred.

- Audited the payment, admissions conversion, course enrolment, result
  approval, certificate, and email retry flows against existing code and
  regression tests.
- Added a prioritized register of verified pre-launch blockers and documented
  how to collect privacy-safe evidence after a real release.
- Added a separate SaaS architecture assessment. The product remains
  single-academy; no tenant schema, tenant middleware, subscription billing,
  or provisioning code was introduced.
- Prompt 14's post-launch review remains **Blocked** pending a controlled
  production pilot and actual operational feedback.
