# Testing

## Local commands

```powershell
php artisan test
vendor\bin\pint --test
npm.cmd run build
composer validate --strict
```

## Test layers

- Unit tests for calculations and domain rules.
- Feature tests for routes, validation and authorization.
- Livewire tests for component actions.
- Integration tests for payment providers and workflows.
- Regression tests for fixed defects.

## Stage 1-2 baseline

Public and protected routes, health endpoint, academy defaults and the
responsive public shell are covered by `tests/Feature/FoundationTest.php`.

Verified on 2026-12-11:

- `php artisan test`: 6 passed, 11 assertions.
- `npm.cmd run build`: passed.
- `composer validate --strict`: passed.
- `vendor\bin\pint --test`: passed.
- `git diff --check`: passed.

## Identity stage - 2026-12-11

- `php artisan migrate:fresh --seed --force --ansi`: passed.
- `php artisan test`: 14 passed, 32 assertions.
- Coverage includes login success/failure, suspended accounts, role direct-URL
  protection, account status auditing, privilege escalation and audit access.

## Academy configuration stage - 2026-12-11

- `php artisan migrate:fresh --seed --force --ansi`: passed.
- `php artisan test --compact --filter=AcademyConfigurationTest`: 9 passed,
  17 assertions.

- Full suite after Prompt 4: `php artisan test`: 23 passed, 49 assertions.
- `npm.cmd run build`: passed.
- `composer validate --strict`: passed.
- `vendor\bin\pint --dirty --format agent`: passed.
- Composer and npm dependency audits: no vulnerabilities.

## Admissions stage - 2026-12-11

- `php artisan migrate:fresh --seed --force --ansi`: passed.
- `php artisan test --compact --filter=AdmissionsTest`: 8 passed,
  16 assertions.

- Full suite after Prompt 5: `php artisan test`: 31 passed, 65 assertions.
- `npm.cmd run build`: passed.
- `composer validate --strict`: passed.
- `vendor\bin\pint --dirty --format agent`: passed.
- Composer and npm audits: no vulnerabilities.

## Attendance stage - 2026-12-11

- `php artisan migrate:fresh --seed --force --ansi`: passed.
- `php artisan test --compact --filter=AttendanceTest`: 6 passed, 10 assertions.
- Full suite after Prompt 8: `php artisan test`: 53 passed, 109 assertions.
- `npm.cmd run build`: passed.
- `composer validate --strict`: passed.
- `vendor\bin\pint --dirty --format agent`: passed.
- Composer audit: no vulnerabilities.

## AlignEx handshake - 2026-12-11

- Academy: `php artisan test --compact --filter=AssessmentTest`: 8 passed,
  19 assertions.
- AlignEx: `php artisan test --compact --filter=KernelBridgeAcademySyncTest`:
  3 passed, 5 assertions.
- Academy full suite after handshake: `php artisan test`: 68 passed,
  138 assertions.
- Academy `npm.cmd run build`: passed.

## AlignEx candidate package workflow - 2026-12-11

- Academy assessment/package tests: 9 passed, 24 assertions.
- AlignEx package acknowledge/confirm tests: 2 passed, 9 assertions.
- npm audit: not verified due to registry connection timeout; repeat when network
  connectivity is restored.

## Learning stage - 2026-12-11

- `php artisan migrate:fresh --seed --force --ansi`: passed.
- `php artisan test --compact --filter=LearningTest`: 7 passed, 10 assertions.
- Full suite after Prompt 9: `php artisan test`: 60 passed, 119 assertions.
- `npm.cmd run build`: passed.

## Assessment stage - 2026-12-11

- `php artisan migrate:fresh --seed --force --ansi`: passed.
- `php artisan test --compact --filter=AssessmentTest`: 5 passed, 11 assertions.
- Full suite after Prompt 10: `php artisan test`: 65 passed, 130 assertions.
- `npm.cmd run build`: passed.
- `composer validate --strict`: passed.
- `vendor\bin\pint --dirty --format agent`: passed.
- Composer audit: no vulnerabilities.
- Full suite after Prompt 9: `php artisan test`: 60 passed, 119 assertions.
- `npm.cmd run build`: passed.
- `composer validate --strict`: passed.
- `vendor\bin\pint --dirty --format agent`: passed.
- Composer audit: no vulnerabilities.

## Finance stage - 2026-12-11

- `php artisan migrate:fresh --seed --force --ansi`: passed.
- `php artisan test --compact --filter=FinanceTest`: 8 passed, 21 assertions.
- Full suite after Prompt 7: `php artisan test`: 47 passed, 99 assertions.
- `npm.cmd run build`: passed.
- `composer validate --strict`: passed.
- `vendor\bin\pint --dirty --format agent`: passed.
- Composer and npm audits: no vulnerabilities.

## Academic structure stage - 2026-12-11

- `php artisan migrate:fresh --seed --force --ansi`: passed.
- `php artisan test --compact --filter=AcademicStructureTest`: 8 passed,
  13 assertions.

## Certificates, communication, and reporting - 2026-12-11

- Focused Prompt 11 tests: 16 passed, 74 assertions across certificate
  eligibility/issuance/revocation/public verification, announcement
  audience/retry/read ownership/email escaping, and reporting scopes/totals/
  CSV safety/query bounds.
- Full Academy suite: `php artisan test --compact`: 86 passed,
  226 assertions.
- `vendor\bin\pint --dirty --format agent`: passed; new Prompt 11 PHP files
  were also formatted.
- `composer validate --strict`: passed.
- `npm.cmd run build`: passed. Vite reported only the optional `fontaine`
  optimization package warning.

## End-to-end workflow integration - Prompt 12

- Admissions: 10 focused tests passed, 23 assertions, including duplicate-email
  privacy and the database uniqueness constraint.
- Finance: 17 focused tests passed, 56 assertions, including invoice checkout,
  verified callbacks, idempotency, provider failures and payment reconciliation.
- Learning: 13 focused tests passed, 31 assertions, including instructor
  offering isolation.
- Academic structure: 9 focused tests passed, 14 assertions, including batch
  capacity across multiple offerings.
- Full Academy suite: `php artisan test --compact`: 110 passed, 310 assertions.
- `vendor\bin\pint --dirty --format agent`: passed.
- `vendor\bin\pint --test`: passed.
- `composer validate --strict`: passed.
- `npm.cmd run build`: passed; Vite reported the optional `fontaine`
  optimization-package warning.
- `git diff --check` and `git diff --cached --check`: passed.
- Migrations are exercised by the SQLite in-memory feature suite; no local
  non-test database was reset. Payment-provider calls use HTTP fakes, so live
  sandbox checkout remains an operational verification.
- Migrations are exercised by the SQLite in-memory `RefreshDatabase` feature
  tests; no local non-test database was reset.

- Full suite after Prompt 6: `php artisan test`: 39 passed, 78 assertions.
- `npm.cmd run build`: passed.
- `composer validate --strict`: passed.
- `vendor\bin\pint --dirty --format agent`: passed.
- Composer and npm audits: no vulnerabilities.

## Production hardening - Prompt 13

- Focused security and boundary tests:
  `php artisan test --compact tests/Feature/FoundationTest.php tests/Feature/IdentityTest.php tests/Feature/AssessmentTest.php`:
  32 passed, 100 assertions.
- Full Academy suite: `php artisan test --compact`: 116 passed,
  333 assertions.
- Health tests verify the built-in `/up` route checks readiness, fails closed
  when the database probe fails, and includes the baseline security headers.
- Identity tests verify generic known/unknown reset responses and per-email/IP
  plus per-IP throttling. Assessment tests reject questions from another exam.
- Isolated restore rehearsal: clean SQLite migration and seed, backup,
  simulated rollback, restore, migration-status check, and role-row check all
  passed in 11.53 seconds. This does not validate production MySQL or file
  backups; see `BACKUP_AND_RECOVERY.md`.
- `composer audit --no-interaction`: no known advisories.
- `npm.cmd audit --audit-level=low`: zero vulnerabilities.
- `composer check-platform-reqs --no-interaction`: passed on PHP 8.3.16.
- `composer validate --strict`: passed.
- `php artisan schedule:list`: no scheduled tasks are registered.
- An `ab` run against the temporary local PHP development server with 100
  requests and concurrency 10 did not complete within 60 seconds and was
  stopped. No latency or throughput result is claimed; run representative
  load tests against a production-like staging stack.
- Production MySQL migration/upgrade, payment and AlignEx sandbox round trips,
  mail, TLS, PHP-FPM OPcache, backup automation, and production restore remain
  unverified.

## Prompt 14 - Pre-launch stabilization review

- Reviewed source and regression coverage for payments, admissions conversion,
  course enrolment, result approval, certificates, and communication retries.
- Focused regression command:
  `php artisan test --compact tests/Feature/FinanceTest.php tests/Feature/AdmissionsTest.php tests/Feature/AcademicStructureTest.php tests/Feature/AssessmentTest.php tests/Feature/CertificatesTest.php tests/Feature/CommunicationTest.php`:
  63 passed, 191 assertions.
- No production logs, student data, support tickets, user feedback, or live
  performance measurements were accessed or supplied. Post-launch triage and
  a capacity claim are therefore **Not verified**.
- SaaS readiness is an architecture assessment only; no tenant code was
  introduced. See `SAAS_READINESS.md` and `KNOWN_ISSUES.md`.
- This stage changes documentation only; no frontend build was run.
