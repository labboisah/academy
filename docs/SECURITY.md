# Security

- Authenticate and authorize every protected operation.
- Require authenticated applicant accounts to verify their email before
  accessing admissions, invoices, or guardian application management. Keep
  verification links signed and time-limited (24 hours by default, configurable
  with `AUTH_VERIFICATION_EXPIRE` in minutes), and rate-limit resend requests.
- Prefer granular permissions and policies over role checks in Blade.
- Protect private uploads and use authorized download routes.
- Verify payment callbacks and use idempotency.
- Never log credentials, tokens or unnecessary personal data.
- Bootstrap the initial Super Admin with `ACADEMY_ADMIN_EMAIL` and a unique
  `ACADEMY_ADMIN_PASSWORD` supplied through local environment configuration or
  a secret manager. Never commit the populated values. The password must be
  at least 8 characters, and rerunning the seeder does not reset an existing
  account's password.
- Use secure cookies, CSRF protection and production debug-disabled settings.
- Review dependencies and high-risk findings before go-live.
- Rate-limit login attempts and password reset requests.
- Suspend accounts server-side and invalidate sessions on access.
- Use granular Spatie permissions and policies for sensitive resources.
- Audit account status changes; audit records are append-only operational
  history and are restricted to `audit.view`.

## Payment security

- Never mark a payment successful from a browser redirect alone.
- Verify Paystack and Flutterwave callbacks server-side.
- Verify Paystack HMAC SHA-512 signatures and Flutterwave webhook secrets.
- Treat gateway references and idempotency keys as unique.
- Store only safe provider metadata; never log gateway secrets or full payloads.

## AlignEx handshake

All AlignEx synchronization and result callbacks use an HMAC-SHA256 signature
with a timestamp and reject stale or invalid signatures. Integration secrets
are environment-only values. Result callbacks are replay-safe by external
attempt/exam identity and must not bypass the Academy result approval flow.

## Certificates and reporting

Certificate verification tokens are generated from cryptographically secure
random bytes; only their SHA-256 hashes are stored. Public verification is
rate-limited and reveals no student number, email, or revocation reason.
Certificate PDFs use private storage and an authenticated, ownership- or
permission-checked download route. Revocation invalidates verification and
downloads.

Reporting endpoints validate filters and enforce student self-scope,
instructor offering scope, or the relevant administrative permission. CSV
exports exclude financial data, sanitize formula-leading values, and stream
paginated records. Finance totals are aggregate-only.

Communication deliveries are scoped to their recipient. The final email
failure record retains only the exception class, not provider error text or
message content. Announcement HTML is sanitized server-side before it is
rendered; uploaded attachments remain on private storage and download routes
require an announcement-recipient delivery or the communication-management
permission.

## Production hardening review

- `.env` is ignored, no `.env` path is tracked or present in Git history, and
  the reviewed credential-pattern search found no matches in tracked files.
  A dedicated history/entropy secret scanner was not available; run an
  approved scanner before release.
- `.env.example` defaults `APP_DEBUG` to `false`. Session cookies default to
  `Secure` when `APP_ENV=production`; set `SESSION_SECURE_COOKIE=true`
  explicitly in production.
- Global responses include anti-sniffing, same-origin framing, referrer, and
  permissions-policy headers. A content security policy is not enabled until
  the Livewire/Vite asset policy has been tested. Configure HTTPS and HSTS at
  the TLS-terminating web server.
- Password reset UI uses the same response for existing and unknown addresses,
  with five requests per minute per email/IP pair and ten per minute per IP.
- `/up` is Laravel's built-in health route. It returns `up` only after
  database, cache, queue connection, and configured default filesystem probes
  succeed. It does not check mail, payment gateways, AlignEx, TLS, or backup
  freshness.
- Composer and npm audits reported no known advisories at review time. Repeat
  dependency audits in CI and immediately before each release.
- The application has not received an independent penetration test or
  dedicated automated secret-history scan. Do not interpret these repository
  checks as certification.

## Privacy and legal review

The application handles applicant and student identity/contact information,
academic records, assessment results, payment references, and private uploaded
documents. Academy leadership and its privacy/legal owner must confirm lawful
purposes, notices/consent where applicable, data minimization, retention and
deletion, access/correction requests, processor contracts, cross-border
transfers, breach response, and any impact assessment required by the Nigeria
Data Protection Act and related obligations. This document does not claim
legal compliance or certification.
