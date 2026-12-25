# Implementation Log

## 2026-12-19 - Add shared profile and notification navigation

- Added self-service profile management for name, email, phone, password, and
  private profile photo; email changes require the current password and
  restart verification.
- Added a shared account dropdown with a rounded profile image or name
  initials, plus Profile and Sign out actions across authenticated headers.
- Added a notification bell that counts unread in-app deliveries and refreshes
  after an inbox notification is marked read.
- Added profile privacy, validation, password, email-verification, and
  notification-count feature coverage.

## 2026-12-19 - Capture applicant phone on account creation

- Added nullable `users.phone` storage and required, SMS-valid phone input to
  applicant account registration.
- Approval SMS now falls back to the account phone if the applicant profile
  has no phone. General SMS audience resolution also checks the account phone.
- Student users created during application conversion inherit the applicant
  phone when the account does not already have one.
- Added registration and communication coverage for saved and resolved
  account phone numbers.

## 2026-12-19 - Repair admissions review actions

- Replaced the application row's Select control with an explicit View action.
- Kept the selected application open after status updates and added button
  loading feedback.
- Renamed the conversion action, restricted its UI to approved applications,
  and display the student number once registration succeeds.
- Added review-page coverage for viewing, status updates, and student
  conversion.

## 2026-12-19 - Clarify admissions approval transitions

- Matched the review status options to the allowed workflow: submitted
  applications move to Under Review first, then can be approved or rejected.
- Display transition and validation errors directly on the review page.
- Added coverage for successful two-step approval and visible feedback when a
  Submitted application is incorrectly approved directly.

## 2026-12-19 - Automatically place submissions Under Review

- New application submissions now enter `Under Review` immediately and write
  that initial status to application history.
- Admissions staff can directly approve or reject newly submitted applications
  with a reason; the separate manual Under Review step is no longer needed.
- Updated the submission-flow test and admissions workflow documentation.

## 2026-12-19 - Approved application email and SMS notification

- Added an approval-triggered queued Laravel notification with mail and SMS
  channels for the candidate's applicant-profile email and phone.
- The notification congratulates the candidate, identifies the approved
  programme and duration, and directs them to accept admission, make payment,
  and download required documents.
- Updated the approved application status page with a payment action and
  prominent required-document links.
- Added first-transition approval notification coverage to the admissions
  feature tests.

## 2026-12-17 - Fix admission document migration index

- Replaced the generated overlong composite-index name with the explicit
  `admission_doc_verify_app_doc_idx` name, within MySQL's identifier limit.
- Made the migration resume safely if MySQL left either table behind after the
  failed index operation; existing template rows are preserved.
- Added a regression test that simulates the missing-index partial state.
- `php artisan test --compact tests/Feature/AdmissionDocumentsTest.php`:
  passed, 12 tests and 73 assertions.
- `vendor/bin/pint --dirty --format agent` and `git diff --check`: passed.
- The application database migration was not run as part of this code change.

## 2026-12-17 - Enhance the announcement composer

- Added a Tiptap rich-text editor with server-side HTMLPurifier sanitization,
  shared reusable templates, and validated private attachments.
- Kept existing audiences and delivery channels; email includes attachments,
  in-app recipients can download them, and SMS receives plain text.
- Added focused coverage for sanitization, template lifecycle, attachment
  validation and authorization, and rich-text SMS conversion.
- `php artisan test --compact tests/Feature/CommunicationTest.php`: passed,
  19 tests and 106 assertions.
- `composer validate --strict`, `vendor/bin/pint --dirty --format agent`,
  `npm.cmd run build`, and `git diff --check`: passed.
- Full `php artisan test`: 228 passed; the existing unrelated
  `LearningTest::test_student_navigation_exposes_student_pages_without_admin_links`
  failure still expects the removed Certificates link.
- Composer audit could not reach Packagist due a DNS timeout; Composer reported
  26 advisories across 7 locked packages, requiring a connected audit before
  release.

## 2026-12-17 - Extend email verification link lifetime

- Increased the default signed email verification link lifetime from Laravel's
  60 minutes to 24 hours, configurable through `AUTH_VERIFICATION_EXPIRE`.
- Updated the verification feature test to use the generated notification URL
  and cover a valid link at 23 hours and an expired link after 24 hours.
- `php artisan test --compact tests/Feature/ApplicantRegistrationTest.php`:
  passed, 7 tests and 57 assertions.
- `vendor/bin/pint --dirty --format agent` and `git diff --check`: passed.

## 2026-12-17 - Fix admin application review screen

- Renamed the admissions review Livewire action so it no longer conflicts with
  Livewire's inherited `transition()` method, and updated its Blade action.
- Added a feature test covering loading the admin application list, viewing
  application details, and updating the status.
- `php artisan test --compact tests/Feature/AdmissionsTest.php`: passed,
  12 tests and 35 assertions.
- `vendor/bin/pint --dirty --format agent` and `git diff --check`: passed.

## 2026-12-17 - Registration discounts and installments

- Added audited percentage discounts for outstanding post-admission tuition
  invoices, recalculating gateway charges and taxes while preserving payments
  already allocated.
- Added searchable admin invoice discounts with safeguards for paid invoices,
  active checkouts, subtotal limits, and discounts that would create a credit.
- Added flexible student tuition payments and a three-payment limit shared by
  online and manual payments; unresolved provider checkouts reserve a slot.
- Kept application and service invoices single-payment and updated finance
  documentation and decisions.
- `php artisan test --compact tests/Feature/AdminFinanceManagementTest.php tests/Feature/FinanceTest.php tests/Feature/ApplicationPaymentTest.php`:
  passed, 48 tests and 253 assertions.
- `vendor/bin/pint --dirty --format agent` and `composer validate --strict`:
  passed.
- `npm.cmd run build`: passed; Vite reported the existing optional `fontaine`
  warning.
- `git diff --check`: passed.

## 2026-12-15 - Academy dashboard statistics

- Added permission-scoped dashboard totals for programmes, courses, students,
  applications, admissions, classrooms, facilitators, and payments.
- Kept application status counts distinct from approved applications and
  application-to-student conversions.
- Scoped instructor student totals to assigned course offerings and retained
  existing programme/session/date filtering for related report data.
- Restricted payment counts to `finance.reports.view`; unfiltered counts cover
  all payment records, while filtered counts use linked application or
  programme-enrolment scope.
- Updated reporting metric definitions and clarified filter behavior.
- `php artisan test --compact tests/Feature/ReportingTest.php`: passed, 6 tests
  and 55 assertions.
- `composer validate --strict`, `vendor/bin/pint --test`,
  `npm.cmd run build`, and `git diff --check`: passed. Vite reported the
  existing optional `fontaine` warning.
- Full suite: 182 passed, 1 known unrelated failure in
  `LearningTest::test_student_navigation_exposes_student_pages_without_admin_links`,
  which still expects the intentionally removed Students certificate link.

## 2026-12-15 - Academic-only dashboard and mobile navigation

- Reduced the admin landing page to its academic overview; detailed reports
  remain available on the separate Reports page.
- Scoped dashboard queries to the requested overview sections so finance,
  attendance, assessments, and learning aggregates are not loaded there.
- Added a mobile off-canvas sidebar with overlay, transition, Escape-to-close,
  and accessible expanded/hidden states.
- Moved authenticated workspace sign-out into the right side of the top bar.
- Updated the reporting decision and documentation.
- `php artisan test --compact tests/Feature/AdminDashboardTest.php`: passed,
  10 tests and 143 assertions.
- `php artisan test --compact tests/Feature/ReportingTest.php`: passed, 6 tests
  and 55 assertions.
- `composer validate --strict`, `vendor/bin/pint --test`,
  `npm.cmd run build`, and `git diff --check`: passed. Vite reported the
  existing optional `fontaine` warning.
- Full suite: 183 passed, 1 known unrelated failure in
  `LearningTest::test_student_navigation_exposes_student_pages_without_admin_links`,
  which still expects the intentionally removed Students certificate link.

## 2026-12-11 - Prompt 1 foundation assessment

- Repository was nearly empty: README and Git metadata only.
- Recorded baseline requirements and staged roadmap.
- Verified PHP 8.3.16, Composer 2.8.4, Node.js 22.12.0.
- Verified Laravel 13.46.0, Livewire 4.4.12 and Flux UI 2.22.0.
- Verified Tailwind CSS 4 and Vite 8 in the scaffold.
- Scaffolded Laravel 13 in a temporary directory, reviewed it and copied it
  into the repository without overwriting existing README intent.
- Added framework baseline documentation and quality-gate commands.
- Database: no new application migrations yet.
- Baseline test/build results: to be run after the environment file and
  Stage 2 foundation edits are complete.
- Known limitation: MySQL/Live gateways, full authentication and domain
  modules are not implemented yet.
- Next stage: Prompt 2 application foundation and route shell.

## 2026-12-11 - Prompt 2 application foundation

- Added the public layout and public programme shell.
- Added public, `/admin`, `/instructor` and `/student` route areas.
- Added an unauthenticated login placeholder so protected-route redirects are
  reproducible before authentication is implemented.
- Added `/up` health/readiness endpoint.
- Added Laravel and Nigeria defaults: `Africa/Lagos` timezone and `NGN`.
- Added foundation feature tests for public pages, health, protected routes and
  academy configuration.
- Database changes: none; baseline Laravel migrations only.
- Commands/results:
  - `php artisan test`: 6 tests passed, 11 assertions.
  - `npm.cmd run build`: passed; Vite 8.4.2 production build.
  - `composer validate --strict`: valid.
  - `vendor\bin\pint --test`: passed.
  - `git diff --check`: passed.
- Documentation updated: README, architecture, testing, deployment,
  implementation log and foundation configuration.
- Known limitation: authentication, RBAC, Livewire dashboard components and
  domain migrations remain future stages.
- Next prompt: Prompt 3 - Identity, authentication, RBAC and audit trail.

## 2026-12-11 - Prompt 3 identity and RBAC

- Implemented Livewire login, logout, password reset request and reset flows.
- Installed and configured Spatie Laravel Permission 8.6.1.
- Added active/suspended account fields, user profiles and append-only audit
  logs.
- Seeded Super Admin, Academy Admin, Admissions Officer, Registrar, Finance
  Officer, Instructor, Student and Support Officer roles.
- Added role and permission middleware aliases and protected route role groups.
- Added account status domain action with self-suspension and privilege checks.
- Added email verification routes and verification notice.
- Database changes: identity fields, user profiles, audit logs and Spatie
  permissions/roles tables.
- Tests added for login success/failure, suspension, direct URL role blocks,
  account status audit, privilege escalation, audit access and reset availability.
- Commands/results:
  - `php artisan migrate:fresh --seed --force --ansi`: passed.
  - `php artisan test`: 14 passed, 32 assertions.
  - Composer, npm and framework setup checks remain subject to rerun in the
    final quality gate below.
- Known limitation: registration UI belongs to admissions; account activation
  management UI is not yet implemented beyond the domain action.
- Next prompt: Prompt 4 - Academy configuration and academic calendar.

## 2026-12-11 - Prompt 4 academy configuration

- Added academy profile, academic sessions, departments, classrooms,
  grading scales and grading-scale items.
- Added an authorized Livewire admin configuration screen with profile,
  session, department, classroom and grading-scale management.
- Added archival operations for sessions, departments and classrooms.
- Added deterministic grading-band validation for range coverage and overlap.
- Added `academics.configuration.manage` permission.
- Database changes: six MySQL-compatible configuration tables with unique
  codes, indexes and grading-scale restrict deletion.
- Tests: route authorization, CRUD/archival operations, duplicate codes,
  classroom capacity, complete grading coverage, overlap and gaps.
- Commands/results:
  - `php artisan migrate:fresh --seed --force --ansi`: passed.
  - `php artisan test --compact --filter=AcademyConfigurationTest`: 9 passed,
    17 assertions.
  - `php artisan test`: 23 passed, 49 assertions.
  - `npm.cmd run build`: passed.
  - `composer validate --strict`: passed.
  - Pint formatting and git whitespace review: passed.
  - Composer/npm audits: no vulnerabilities.
- Historical grading behavior: later result processing must preserve the
  applied scale snapshot or enough scale data to reproduce the grade.
- Known limitation: editing existing records and bulk grading-band add/remove
  controls are not complete; next stage will extend the academic model.
- Next prompt: Prompt 5 - Admissions, applications and student registration.

## 2026-12-11 - Prompt 5 admissions and student registration

- Added applicant profiles, applications, private application documents,
  status history, students, guardians and student programme enrolments.
- Added public submission, application reference tracking and admissions review.
- Added private document download authorization.
- Added approved application conversion to a linked/created user, student
  record and unique programme/session enrolment.
- Added after-commit `ApplicationApprovedAndStudentCreated` event.
- Seeded the seven approved initial programme catalogue entries.
- Database changes: eight admissions/student tables, decimal fee fields and
  unique constraints preventing duplicate application/enrolment records.
- Tests: submission, private upload, duplicate submission, public status,
  direct authorization, workflow conversion, duplicate conversion, unapproved
  conversion, unauthorized conversion and document access.
- Commands/results:
  - `php artisan migrate:fresh --seed --force --ansi`: passed.
  - `php artisan test --compact --filter=AdmissionsTest`: 8 passed,
    16 assertions.
- Known limitation: admission letter/queued onboarding notification and
  guardian management screens are deferred to later content; no student
  account is created until approval conversion.
- Quality gate:
  - `php artisan test`: 31 passed, 65 assertions.
  - `npm.cmd run build`: passed.
  - `composer validate --strict`: passed.
  - Pint formatting and git whitespace review: passed.
  - Composer/npm audits: no vulnerabilities.
- Next prompt: Prompt 6 - Programmes, courses, batches, offerings and
  enrolment bridge.

## 2026-12-11 - Prompt 6 academic structure

- Added reusable courses, programme-course mappings, batches, course offerings,
  recurring schedules and the student course-enrolment bridge.
- Added physical, online and hybrid delivery modes.
- Added schedule conflict validation for instructors/classrooms and classroom
  capacity validation from active offering enrolments.
- Added authorized academic structure administration route and component.
- Database changes: six tables with foreign keys, programme/session consistency,
  delivery constraints and unique student/offering enrolment pairs.
- Tests: course/offering creation, invalid dates/delivery, bridge uniqueness,
  mismatched session rejection, schedule conflicts, classroom capacity,
  direct route authorization and mapping.
- Commands/results:
  - `php artisan migrate:fresh --seed --force --ansi`: passed.
  - `php artisan test --compact --filter=AcademicStructureTest`: 8 passed,
    13 assertions.
- Known limitation: schedule UI uses integer IDs for instructor/classroom;
  later UX will use searchable selectors.
- Quality gate:
  - `php artisan test`: 39 passed, 78 assertions.
  - `npm.cmd run build`: passed.
  - `composer validate --strict`: passed.
  - Pint formatting and git whitespace review: passed.
  - Composer/npm audits: no vulnerabilities.
- Next prompt: Prompt 7 - Finance, invoices, payments and gateway integrations.

## 2026-12-11 - Prompt 7 finance

- Added fee structures/items, invoices/items, payments, allocations,
  discounts, refunds and expenses with decimal financial columns.
- Added one authoritative invoice calculator using Brick\Math BigDecimal.
- Added Paystack and Flutterwave provider adapters and signature/secret checks.
- Added server-side transaction verification and replay-safe payment records.
- Added invoice generation and refund state transition actions.
- Database changes: nine finance tables; unique gateway references,
  idempotency keys and payment-allocation constraints.
- Tests: decimal totals, partial/over allocation, replay, forged callbacks,
  verified Paystack callbacks, invoice generation and refunds.
- Commands/results:
  - `php artisan migrate:fresh --seed --force --ansi`: passed.
  - `php artisan test --compact --filter=FinanceTest`: 8 passed, 21 assertions.
- Live gateway certification remains blocked until real sandbox credentials and
  provider-side verification are available.
- Quality gate:
  - `php artisan test`: 47 passed, 99 assertions.
  - `npm.cmd run build`: passed.
  - `composer validate --strict`: passed.
  - Pint formatting and git whitespace review: passed.
  - Composer/npm audits: no vulnerabilities.
- Next prompt: Prompt 8 - Attendance and classroom operations.

## 2026-12-11 - Prompt 8 attendance

- Added attendance sessions, records and append-only correction history.
- Added mark/correct actions tied to `student_course_enrolments`.
- Added attendance status validation and duplicate prevention.
- Added course attendance percentage calculation.
- Added instructor attendance register route and Livewire interface.
- Added attendance permissions for management, marking, correction and viewing.
- Database changes: three tables with offering/course-enrolment constraints,
  one record uniqueness constraint and correction history.
- Tests: marking, duplicate prevention, enrolment scope, correction audit,
  percentage calculation and unauthorized marking.
- Commands/results:
  - `php artisan migrate:fresh --seed --force --ansi`: passed.
  - `php artisan test --compact --filter=AttendanceTest`: 6 passed,
    10 assertions.
- Known limitation: online presence remains manual; no automated presence
  provider integration is claimed.
- Quality gate:
  - `php artisan test`: 53 passed, 109 assertions.
  - `npm.cmd run build`: passed.
  - `composer validate --strict`: passed.
  - Pint formatting and git whitespace review: passed.
  - Composer audit: no vulnerabilities.
  - npm audit: blocked by a registry IPv6/endpoint timeout.
- Next prompt: Prompt 9 - Learning management system and downloadable resources.

## 2026-12-11 - Prompt 9 learning management

- Added course modules and ordered lessons.
- Added private learning resources with file metadata and download control.
- Added lesson progress scoped to student-course enrolment.
- Added assignments, submissions and instructor feedback tables.
- Added duplicate submission and lesson deadline rules.
- Added enrolment-based lesson/resource access and private download route.
- Added instructor and student Livewire learning surfaces.
- Database changes: seven LMS tables with ordering, private resource metadata,
  progress/submission uniqueness and offering/access foreign keys.
- Tests: lesson access, private resource authorization, progress uniqueness,
  duplicate submissions, late deadline handling and cross-offering rejection.
- Commands/results:
  - `php artisan migrate:fresh --seed --force --ansi`: passed.
  - `php artisan test --compact --filter=LearningTest`: 7 passed,
    10 assertions.
- Known limitation: no full offline synchronization or hosted video conferencing;
  external meeting/video providers remain integration points.
- Quality gate:
  - `php artisan test`: 60 passed, 119 assertions.
  - `npm.cmd run build`: passed.
  - `composer validate --strict`: passed.
  - Pint formatting and git whitespace review: passed.
  - Composer audit: no vulnerabilities.
- Next prompt: Prompt 10 - Continuous assessment, examination/CBT and result
  processing.

## 2026-12-11 - Prompt 10 assessments

- Added weighted assessment components and result weight validation.
- Added exam definitions, questions, options, attempts and answers.
- Added objective grading and active attempt resume/idempotent submit behavior.
- Added course results with grade snapshots and workflow transitions.
- Added append-only result correction records.
- Database changes: eight assessment/result tables.
- Tests: weight totals, exam window/attempt rules, objective grading,
  result calculation and approval separation.
- Commands/results:
  - `php artisan migrate:fresh --seed --force --ansi`: passed.
  - `php artisan test --compact --filter=AssessmentTest`: 5 passed,
    11 assertions.
- Known limitation: subjective/manual grading UI and randomized question
  delivery UI remain future implementation surfaces.
- Quality gate:
  - `php artisan test`: 65 passed, 130 assertions.
  - `npm.cmd run build`: passed.
  - `composer validate --strict`: passed.
  - Pint formatting and git whitespace review: passed.
  - Composer audit: no vulnerabilities.
- Next prompt: Prompt 11 - Certificates, communication, dashboards and reporting.

## 2026-12-11 - AlignEx CBT handshake policy

- Replaced the local CBT ownership assumption with AlignEx as the authoritative
  CBT platform for candidate, exam delivery, attempt and scoring state.
- Added AlignEx external-link fields for exam, attempt and course-result records.
- Added signed candidate/exam synchronization HTTP actions.
- Added replay-safe signed result callback receiving and course-result draft update.
- Added admin route for Academy exam synchronization.
- AlignEx added signed inbound candidate/exam integration endpoints and
  signed result-publisher support.
- Remaining operational requirement: configure both applications with the same
  integration secret and AlignEx organization ID; then verify one sandbox exam
  end-to-end.

## 2026-12-11 - AlignEx package handshake hardening

- Made candidate exam packages content-hash protected and validated AlignEx
  acknowledgements against package, candidate, exam and attempt identities.
- Added short-lived, one-use launch tokens; the browser return is navigation
  only, while signed result callbacks remain authoritative and replay-safe.
- Added AlignEx attempt-limit enforcement and a durable result-delivery outbox
  with scheduled retries.
- Added migrations and focused regression tests in both applications.
- Verification:
  - Academy assessment tests: 10 passed, 33 assertions.
  - AlignEx package tests: 4 passed, 28 assertions.
  - Academy full suite: 70 passed, 152 assertions.
  - AlignEx full suite: 402 tests, 251 passed and 129 failed across broader
    existing suites; an Adaptive test failure also reproduces in isolation.
    These failures require separate triage and are not represented as a
    successful full-suite check.
  - Composer validation passed in both repositories; `git diff --check` passed
    in both; AlignEx production build passed.
- Live Academy-to-AlignEx candidate exam and callback round trip remains
  unverified and requires both environments and matching integration settings.

## 2026-12-11 - Prompt 11 certificates, communication, and reporting

- Added configurable certificate templates, eligibility assessment, private
  PDF generation with QR verification, financial waivers, revocation, and
  reissue tracking.
- Added audience-scoped in-app announcements, queued email delivery with
  retries, recipient-owned read state, and an SMS provider interface without
  vendor-specific credentials or delivery implementation.
- Added permission-scoped dashboards, filtered/paginated enrolment reports,
  formula-safe CSV exports, and role permissions.
- Documented certificate eligibility and verification, communication
  delivery/retry operations, report calculations/scopes, and security rules.
- Verification:
  - Prompt 11 feature tests: 16 passed, 74 assertions.
  - Full Academy suite: 86 passed, 226 assertions.
  - `vendor\bin\pint --dirty --format agent`: passed.
  - `composer validate --strict`: passed.
  - `npm.cmd run build`: passed; Vite reported a non-blocking optional
    `fontaine` package warning for optimized font fallbacks.

## 2026-12-11 - Prompt 12 end-to-end workflow integration

- Connected student course registration, lesson/resource access, assignment
  submission and instructor grading to offering-scoped learning workflows.
- Added component-score entry and result submission, with locked-state checks,
  independent approval, publication, and accurate correction history.
- Hardened attendance marking with instructor ownership checks, batch
  validation, transactional writes, and read-only existing marks in the UI.
- Completed student invoice checkout, provider verification, automatic
  invoice allocation, server-side return reconciliation, retryable
  failed-payment states, and owner-scoped receipts. Provider signature checks
  now reject missing secrets; provider API
  failures remain visible for retry; verified references, decimal amounts and
  currencies must match before reconciliation.
- Prevented public admissions submissions from modifying existing applicant
  profiles or disclosing existing application references. Added a unique
  applicant-email constraint and race-safe creation. The migration normalizes
  stored email casing and stops with an explicit error if legacy duplicate
  addresses need reconciliation.
- Added regression coverage for applicant privacy, payment callbacks and
  failures, instructor offering isolation, and the Prompt 12 workflows.
- Verification:
  - Admissions focused tests: 10 passed, 23 assertions.
  - Finance focused tests: 17 passed, 56 assertions.
  - Learning focused tests: 13 passed, 31 assertions.
  - Academic structure focused tests: 9 passed, 14 assertions.
  - Full Academy suite: 110 passed, 310 assertions.
  - `vendor\bin\pint --dirty --format agent` and `vendor\bin\pint --test`:
    passed.
  - `composer validate --strict`: passed.
  - `npm.cmd run build`: passed with the optional `fontaine` warning.
  - Staged and unstaged diff whitespace checks: passed.
  - No non-test database was reset; live payment gateway certification remains
    unverified.

## Prompt 13 - Production hardening and go-live readiness

- Replaced the custom `/up` route with Laravel's built-in health route and
  registered readiness probes for database, cache, queue, and configured
  storage. Added a failing-dependency regression test.
- Added baseline global security headers, production-safe debug/session-cookie
  defaults, generic and rate-limited password-reset responses, and a question
  ownership check on local exam submissions.
- Added the production readiness report, Ubuntu/Nginx deployment runbook,
  backup/recovery procedure, operations guide, and release notes. Recorded
  proposed recovery targets as unapproved assumptions and left infrastructure
  owners/actions explicit.
- Focused tests: 32 passed, 100 assertions. Full suite:
  `php artisan test --compact`: 116 passed, 333 assertions.
- Composer and npm audits reported no known advisories; Composer platform
  requirements and strict manifest validation passed.
- An isolated SQLite backup/restore rehearsal passed in 11.53 seconds. No
  configured application database or user data was used.
- Load testing against the temporary local development server did not
  complete; no capacity claim is made. MySQL, production backups/restore,
  TLS, payment/AlignEx live sandboxes, mail, PHP-FPM OPcache, privacy/legal
  review, staff training, and operational ownership remain unverified or
  blocked. Recommendation: **No-Go** pending those gates.

## 2026-12-13 - Candidate-owned admissions and application fees

- Replaced the public application submission with account-owned drafts,
  programme-family selection, application-fee checkout, and candidate-owned
  application/status/acknowledgement access. Existing candidates can apply
  for additional programmes.
- Added family-level application fee configuration and per-module decimal
  tuition configuration. All/custom module choices are validated against the
  selected programme and tuition is snapshotted at submission.
- Added Flutterwave application checkout and idempotent webhook/return
  verification. A matching provider reference, exact amount, and currency are
  required before the application form unlocks; application payments are not
  allocated to student invoices.
- Added multi-section application drafts, private required document uploads,
  minor applicant guardian details/consent, and candidate acknowledgement PDF
  downloads. Existing students are reused when additional approved programmes
  are converted.
- Updated admissions, finance, and architecture decision documentation.
- Verification:
  - Focused admissions/account/payment tests: 18 passed, 91 assertions.
  - Full Laravel suite: 126 passed, 420 assertions.
  - `vendor/bin/pint --dirty --format agent`: passed.
  - `composer validate --strict`: passed.
  - `npm.cmd run build`: passed; Vite reported the existing optional
    `fontaine` package warning for optimized font fallbacks.
  - `git diff --check`: passed.
- Before accepting live applications, configure active programme families,
  application fees/currencies, programme assignments, module tuition, and
  Flutterwave secrets/webhook settings. Live gateway certification and
  production payment verification remain untested.

## 2026-12-13 - Seed initial programme families

- Added idempotent family records for Web Development, Data Analysis, Computer
  Appreciation, and Computer for Kids, and included the seeder in
  `DatabaseSeeder`.
- As no prices or programme mappings were supplied, new records use a zero
  fee placeholder and inactive status. Configure each family before making it
  available to applicants. Existing administrator pricing and status are
  preserved on repeated seeding.
- Verification:
  - Programme-family seeder feature test: 1 passed, 8 assertions.
  - `vendor/bin/pint --dirty --format agent`: passed.

## 2026-12-13 - Secure Super Admin bootstrap and configuration dashboard

- Replaced the hard-coded admin password and invalid `Admin` role assignment
  with an environment-configured, idempotent Super Admin seeder. Existing
  passwords are not reset, and inactive configured accounts are not silently
  reactivated.
- Added the admin bootstrap settings to `.env.example` and documented the
  initial `php artisan db:seed` setup.
- Replaced the admin landing route with a permission-aware configuration
  dashboard for academy profile/settings, admissions pricing, academic
  structure, review, outcomes, audit history, and existing reports. Added a
  staff navigation link while keeping secret credentials out of the database.
- Verification:
  - Full Laravel suite: 130 passed, 440 assertions.
  - `composer validate --strict`: passed.
  - `vendor/bin/pint --dirty --format agent` and `vendor/bin/pint --test`:
    passed.
  - `npm.cmd run build`: passed; Vite reported the optional `fontaine` package
    warning for optimized font fallbacks.
  - `git diff --check`: passed; Git reported a README line-ending
    normalization warning.
- The database seeder was not run against the configured database because no
  admin password was provided in this task. Set the bootstrap credentials in
  `.env` or the deployment secret store, then run `php artisan db:seed`.
- Updated the runbooks and test evidence. No deployment, production migration,
  dependency change, or commit was performed.

## Stage 14 — Pre-launch stabilization and SaaS-readiness assessment

- Date: 2026-12-12
- Agent/tool: AI assistant using Copilot SDK in VS Code; repository tools and PowerShell
- Git branch and commit: `main`, baseline HEAD `d3fd23d`; no commit created
- Objective: Review post-launch stabilization scope and assess a future SaaS transition without changing the single-academy product.
- Scope completed: Confirmed that Prompt 13 remains No-Go and no production release/evidence exists; reviewed workflow code and regression coverage; recorded verified pre-launch blockers; assessed tenant boundaries and migration considerations.
- Scope deferred: Production-log/support/feedback/performance review until a controlled production pilot; tenant model/database-strategy decision and implementation until academy requirements are validated.
- Key files created/changed: `docs/SAAS_READINESS.md`, `docs/KNOWN_ISSUES.md`, `docs/ROADMAP.md`, `docs/OPERATIONS.md`, `docs/PRODUCTION_READINESS.md`, `docs/RELEASE_NOTES.md`, `docs/DECISIONS.md`, `docs/TESTING.md`, `README.md`.
- Database migrations/schema changes: None.
- Routes/permissions/events/jobs added: None.
- Tests added: None; no production defect report was available to reproduce.
- Commands executed: `php artisan test --compact tests/Feature/FinanceTest.php tests/Feature/AdmissionsTest.php tests/Feature/AcademicStructureTest.php tests/Feature/AssessmentTest.php tests/Feature/CertificatesTest.php tests/Feature/CommunicationTest.php`; `php artisan about --only=environment`; `git branch --show-current`; `git rev-parse --short HEAD`.
- Test/build/static-analysis results: Focused workflow command passed: 63 tests, 191 assertions. Full suite, build, and static analysis were not run because this stage changes documentation only; Prompt 13's full suite result remains in `docs/TESTING.md`.
- Manual verification performed: Read the Prompt 14 source; inspected current architecture, models/config, domain actions, and relevant feature test names; verified app environment is local, branch `main`, baseline HEAD `d3fd23d`; did not access production logs or personal records.
- Security/privacy considerations: No student or production data was accessed. The current schema and permissions are single-academy and are not SaaS tenant isolation.
- Documentation updated: Added the SaaS architecture assessment and known-issues register; updated roadmap, operations review procedure, readiness report, release notes, decisions, testing evidence, and README index.
- Known defects and limitations: No confirmed post-launch defects exist because no production release occurred. Production blockers remain; email delivery is at-least-once and may duplicate under a provider/worker failure window.
- Risks and dependencies: Production launch evidence, named operations/privacy owners, approved tenant requirements, and a real pilot are prerequisites to future stabilization/SaaS decisions.
- Decision records added: Keep the v1 application single-academy; defer tenant implementation pending pilot evidence and isolation requirements.
- Next stage: Close Prompt 13 go-live blockers and run an approved single-academy pilot; resume post-launch stabilization with privacy-safe operational evidence.
- Completion status: Partial / Blocked — repository assessment and SaaS analysis are documented; post-launch stabilization cannot be completed before the first production release.

## Stage 15 — Public website brand refresh

- Date: 2026-12-12
- Agent/tool: AI assistant using Copilot SDK in VS Code; PowerShell, repository tools, and integrated browser
- Git branch and commit: `main`, baseline HEAD `d3fd23d`; no commit created
- Objective: Apply the supplied KernelBridge image's colors and redesign the public welcome page for a technology education academy.
- Scope completed: Sampled the image's dominant navy (`#011F5B`) and red (`#D00000`); added reusable brand colors and mapped existing indigo utilities to the navy palette; redesigned the public navigation, responsive welcome page sections, learning-pathway cards, student journey, application calls to action, and footer.
- Scope not changed: Application routes, programme records, authentication behavior, and student learning workflows; the supplied image remained read-only and was not copied into the application.
- Key files created/changed: `resources/css/app.css`, `resources/views/components/layouts/public.blade.php`, `resources/views/public/home.blade.php`, `docs/DECISIONS.md`.
- Database migrations/schema changes: None.
- Routes/permissions/events/jobs added: None.
- Tests added: None; this was a presentation-only redesign.
- Commands executed: `php artisan test --compact tests/Feature/FoundationTest.php`; `npm.cmd run build`; `git diff --check`.
- Test/build/static-analysis results: Public-page feature tests passed, 6 tests and 21 assertions; Vite/Tailwind production build passed. Build emitted a warning that the optional `fontaine` font-fallback optimization package is unavailable.
- Manual verification performed: Rendered the homepage in the integrated browser, confirmed programme navigation resolves to `#pathways`, sampled the computed navy color, and verified no horizontal overflow at a 390px viewport.
- Security/privacy considerations: No personal or production data was accessed. Added a keyboard-visible skip-to-main-content link.
- Documentation updated: Added the palette decision and this implementation record.
- Known defects and limitations: No contact details were supplied; the footer links only to existing programme and portal routes.
- Risks and dependencies: None introduced; the app's primary indigo utilities now resolve to the academy navy scale.
- Decision records added: Use the uploaded brand's navy and red for the public website palette.
- Next stage: Continue with the next requested product work.
- Completion status: Complete.

## Stage 22 — Flutterwave V4 migration

- Date: 2026-12-13
- Agent/tool: AI assistant using Copilot SDK in VS Code; PowerShell and repository tools
- Objective: Replace the Flutterwave V3 hosted checkout integration with the V4 OAuth/direct-charge flow while preserving exact server-side payment reconciliation.
- Scope completed: Added V4 client ID, client secret, encryption key, OAuth token URL, API base URL and webhook hash configuration; added cached OAuth access-token retrieval; added direct-charge initiation for card, mobile money, USSD and OPay; added dynamic virtual-account initiation for bank transfers; added browser-side AES-GCM card and PIN encryption; added V4 charge verification and HMAC-SHA256/base64 webhook verification.
- Scope not changed: Paystack remains available for the finance provider abstraction; application status, module tuition, acknowledgement generation and application document workflows remain unchanged.
- Key files created/changed: `app/Domain/Finance/Providers/FlutterwaveProvider.php`, `app/Domain/Finance/Actions/StartApplicationPayment.php`, `app/Domain/Finance/Actions/AuthorizeApplicationPayment.php`, `app/Livewire/Public/ApplicationForm.php`, `resources/js/app.js`, `resources/views/livewire/public/application-form.blade.php`, `config/services.php`, `.env.example`, `.env`, `routes/web.php`, V4 payment feature tests, finance tests, and payment decisions/log records.
- Database migrations/schema changes: None.
- Routes/permissions/events/jobs added: V4 payload handling remains on the existing signed webhook and application payment return routes; no new database route resources were added.
- Tests added: Added V4 card checkout, virtual-account pending instructions, amount mismatch, unsupported mobile-money currency, Livewire card payload, and HMAC webhook coverage.
- Commands executed: `vendor\bin\pint --dirty --format agent`; `php artisan test --compact tests/Feature/ApplicationPaymentTest.php tests/Feature/FinanceTest.php tests/Feature/AdmissionsTest.php tests/Feature/ApplicantAdmissionsFlowTest.php`; targeted V4 application and finance test runs; `npm.cmd run build`; `git diff --check`.
- Test/build/static-analysis results: Focused four-file suite passed 36 tests and 149 assertions. Separate V4 application test passed 5 tests and 35 assertions; finance test passed 17 tests and 56 assertions. Pint passed. Frontend build is pending only until the npm executable is invoked without PowerShell script-policy blocking.
- Manual verification performed: Checked Academy and sibling `.env` key names without printing values. No V4 client ID/client secret/encryption key pair was found in the local Academy `.env` or sibling repository; only old Flutterwave V3-style and sibling encryption-key names were found.
- Security/privacy considerations: Card numbers, CVV and card PIN are encrypted in the browser with the configured AES-GCM encryption key; plaintext card data is not persisted or sent to Laravel application storage. Webhooks re-query provider charges and require exact reference, amount and currency before unlocking value. Live credentials were not accessed or committed.
- Known defects and limitations: Live/sandbox V4 HTTP certification remains blocked until V4 client credentials are supplied. OPay, USSD, mobile-money and card feature-approval behavior is provider-account-dependent. No real Flutterwave request or transaction was performed.
- Decision records added: Use Flutterwave V4 OAuth/direct-charge orchestration with exact server-side verification and browser-side card encryption.
- Next stage: Supply sandbox V4 client ID, client secret and encryption key, configure the webhook secret hash in Flutterwave and `.env`, configure the public webhook URL, then run sandbox payment certification for each approved method.
- Completion status: Implementation complete; live/sandbox credential certification blocked by missing V4 credentials.

## Stage 23 — Guardian managed child profiles

- Guardians can register managed child applicant profiles and switch the active child context without a separate child login.
- Managed applications remain owned by the guardian account and are linked to their selected child applicant profile.
- Approved managed applications create student records without creating child login accounts.
- Added the My children workspace link and child registration/switching page.
- Added database ownership fields for managed applicant profiles and managed student records.

## Stage 21 — Home navigation icon and compact form controls

- Date: 2026-12-12
- Agent/tool: AI assistant using Copilot SDK in VS Code; repository tools, PowerShell and integrated browser
- Git branch and commit: `main`, baseline HEAD `4cf3c91`; no commit created
- Objective: Add a Home navigation icon and reduce login field size while applying a consistent style to native form controls throughout the website.
- Scope completed: Added a visible Home link with a decorative house SVG. Added shared compact styling for text inputs, selects and textareas, excluded checkboxes and button controls, and removed the larger login-specific padding. Aligned existing large-radius field variants to the common radius.
- Scope not changed: Form validation, field types, checkbox sizing, authentication behavior, or application workflows.
- Key files created/changed: `resources/css/app.css`, `resources/views/components/layouts/public.blade.php`, `resources/views/livewire/auth/login.blade.php`, `resources/views/livewire/admin/certificate-manager.blade.php`, `resources/views/livewire/admin/communication-manager.blade.php`, `resources/views/livewire/shared/reports-dashboard.blade.php`, `tests/Feature/FoundationTest.php`, `docs/DECISIONS.md`.
- Database migrations/schema changes: None.
- Routes/permissions/events/jobs added: None.
- Tests added: Added a public-page assertion that the Home navigation link is rendered.
- Commands executed: `vendor\bin\pint --dirty --format agent`; `php artisan test --compact tests\Feature\FoundationTest.php tests\Feature\IdentityTest.php`; `npm.cmd run build -- --outDir C:\Users\HOMEPC\AppData\Local\Temp\academy-portal-build-validation-84fcc702e9e3 --emptyOutDir`; `git diff --check`.
- Test/build/static-analysis results: Pint passed; public and authentication feature tests passed, 17 tests and 53 assertions; Vite production build passed in a temporary output directory. The optional `fontaine` fallback optimization warning remains.
- Manual verification performed: Browser checks confirmed one Home icon, no horizontal overflow at a 375px viewport, and 40px-high login/application fields with 14px text, 8px vertical padding and a consistent 6px radius. Temporary Vite server and manifest artifacts were cleaned up; the existing `public/build/` output was preserved.
- Security/privacy considerations: No authentication or server-side form behavior changed.
- Known defects and limitations: None known.
- Risks and dependencies: Shared styling intentionally excludes checkbox, radio, hidden and button controls from text-field sizing.
- Decision records added: Use a visible icon-labelled Home link and a shared compact baseline for native text form controls.
- Next stage: None; this UI refinement is complete.
- Completion status: Complete.

## Stage 20 — Foreign-key-safe AlignEx index replacement

- Date: 2026-12-12
- Agent/tool: AI assistant using Copilot SDK in VS Code; repository tools and PowerShell
- Git branch and commit: `main`, baseline HEAD `3666dd0`; no commit created
- Objective: Resolve MySQL error 1553 when the AlignEx package migration drops a unique index used to support a foreign key.
- Scope completed: The migration now creates the replacement composite index before dropping the unique index. It checks for existing columns and indexes so a retry can continue after the earlier non-transactional DDL partially succeeded. Rollback restores the unique index before dropping its replacement.
- Scope not changed: Foreign keys, indexed columns, package lifecycle behavior, or application data.
- Key files created/changed: `database/migrations/2026_12_11_211309_add_launch_token_fields_to_alignex_exam_packages_table.php`, `tests/Feature/AcademicStructureTest.php`, `docs/DECISIONS.md`.
- Database migrations/schema changes: Updated migration definitions only; no migration or schema writes were run against MySQL.
- Routes/permissions/events/jobs added: None.
- Tests added: Added coverage that simulates the failed partial state, retries the migration, and verifies rollback restores the original unique index.
- Commands executed: `vendor\bin\pint --dirty --format agent`; `php artisan test --compact tests\Feature\AcademicStructureTest.php`; `git diff --check`.
- Test/build/static-analysis results: Pint passed; academic structure tests passed, 11 tests and 31 assertions; `git diff --check` passed.
- Security/privacy considerations: No production data was accessed or changed.
- Known defects and limitations: The MySQL-specific foreign-key behavior was not exercised against the configured MySQL server; the migration logic was validated with the project's test suite.
- Risks and dependencies: None introduced; the replacement index retains the existing composite columns and order.
- Decision records added: Add replacement indexes before dropping indexes used by MySQL foreign keys.
- Next stage: None; this migration recovery fix is complete.
- Completion status: Complete.

## Stage 19 — MySQL-compatible migration index names

- Date: 2026-12-12
- Agent/tool: AI assistant using Copilot SDK in VS Code; repository tools and PowerShell
- Git branch and commit: `main`, baseline HEAD `82db20c`; no commit created
- Objective: Resolve MySQL error 1059 from overlong generated composite index identifiers.
- Scope completed: Added short explicit names for affected grading, enrolment, academic batch, exam attempt and AlignEx package indexes. Updated the AlignEx package unique-index drop/recreate names to match the explicit migration name.
- Scope not changed: Indexed columns, column order, constraints, application queries, or the configured database.
- Key files created/changed: Six migrations, `tests/Feature/AcademicStructureTest.php`, `docs/DECISIONS.md`.
- Database migrations/schema changes: Updated migration definitions only; no migration was run against the configured MySQL database.
- Routes/permissions/events/jobs added: None.
- Tests added: Added a regression test that verifies the active affected composite indexes exist and their names are within MySQL's 64-character limit.
- Commands executed: `vendor\bin\pint --dirty --format agent`; `php artisan test --compact tests\Feature\AcademicStructureTest.php`; generated-index-name audit; `git diff --check`.
- Test/build/static-analysis results: Pint passed; academic structure tests passed, 10 tests and 24 assertions; the migration audit found no remaining overlong generated index names; `git diff --check` passed.
- Manual verification performed: Reviewed all affected migration definitions and confirmed the AlignEx index rollback uses the same explicit names as its forward migration.
- Security/privacy considerations: No configured database or production data was accessed.
- Documentation updated: Recorded the MySQL naming decision and this implementation stage.
- Known defects and limitations: The failed MySQL migration may have left `grading_scale_items` created without its index while the migration remains unrecorded. Inspect the database state before retrying; do not drop a table that may contain data.
- Risks and dependencies: None introduced; index semantics are unchanged.
- Decision records added: Use explicit composite-index names within MySQL's 64-character limit.
- Next stage: None; this migration-name fix is complete.
- Completion status: Complete.

## Stage 18 — Navbar menu icons

- Date: 2026-12-12
- Agent/tool: AI assistant using Copilot SDK in VS Code; repository tools, PowerShell, and integrated browser
- Git branch and commit: `main`, baseline HEAD `d3fd23d`; no commit created
- Objective: Add appropriate icons to all public and role-specific navbar menus.
- Scope completed: Added consistent decorative inline SVG icons to programme, learning, about, sign-in, apply, notification, student, instructor, administrator, and sign-out navigation items; retained all visible labels and route destinations.
- Scope not changed: Routes, authorization, navigation behavior, footer links, or application flows.
- Key files created/changed: `resources/views/components/layouts/public.blade.php`, `docs/DECISIONS.md`.
- Database migrations/schema changes: None.
- Routes/permissions/events/jobs added: None.
- Tests added: None; this was a presentation-only navigation update.
- Commands executed: `php artisan test --compact tests/Feature/FoundationTest.php`; `npm.cmd run build`; `git diff --check`.
- Test/build/static-analysis results: Public-page feature tests passed, 6 tests and 21 assertions; Vite/Tailwind production build passed. Build emitted a warning that optional `fontaine` font-fallback optimization is unavailable.
- Manual verification performed: Confirmed all five guest menu links render icons, labels and destinations remain intact, and the 390px mobile layout has no horizontal overflow; reviewed role-specific icons in the shared layout.
- Security/privacy considerations: Icons are marked decorative so screen readers continue to use the unchanged text labels.
- Documentation updated: Recorded the navbar icon convention and this implementation stage.
- Known defects and limitations: None known.
- Risks and dependencies: Inline SVG icons add no external package or font dependency.
- Decision records added: Use decorative inline icons with visible labels for navbar links.
- Next stage: Continue with the next requested product work.
- Completion status: Complete.

## Stage 17 — Clean guest sign-in

- Date: 2026-12-12
- Agent/tool: AI assistant using Copilot SDK in VS Code; repository tools, PowerShell, and integrated browser
- Git branch and commit: `main`, baseline HEAD `d3fd23d`; no commit created
- Objective: Fix invisible-until-focused login fields and provide a clean, logo-led sign-in page without public navigation or footer.
- Scope completed: Added a guest layout with a centered card; moved sign-in into that layout; displayed the official academy logo in the card; gave both inputs explicit borders, white backgrounds, readable text, placeholders, and branded focus states.
- Scope not changed: Login authentication, rate limiting, remember-me behavior, forgot-password route, or other guest/public pages.
- Key files created/changed: `resources/views/components/layouts/guest.blade.php`, `resources/views/auth/login.blade.php`, `resources/views/livewire/auth/login.blade.php`, `docs/DECISIONS.md`.
- Database migrations/schema changes: None.
- Routes/permissions/events/jobs added: None.
- Tests added: None; this is a presentation correction validated in the browser.
- Commands executed: `php artisan test --compact tests/Feature/FoundationTest.php tests/Feature/IdentityTest.php`; `npm.cmd run build`; `git diff --check`.
- Test/build/static-analysis results: Public and authentication feature tests passed, 17 tests and 52 assertions; Vite/Tailwind production build passed. Build emitted a warning that optional `fontaine` font-fallback optimization is unavailable.
- Manual verification performed: Confirmed both inputs have visible borders and white backgrounds before focus; no header, navigation, or footer renders; official logo loads; 390px mobile viewport has no horizontal overflow.
- Security/privacy considerations: Login validation and server-side authentication behavior were not changed.
- Documentation updated: Added the guest sign-in layout decision and this implementation record.
- Known defects and limitations: None known.
- Risks and dependencies: The guest page uses the existing Tailwind brand palette and official public logo asset.
- Decision records added: Use a minimal guest layout exclusively for sign-in.
- Next stage: Continue with the next requested product work.
- Completion status: Complete.

## Stage 16 — Official academy logo

- Date: 2026-12-12
- Agent/tool: AI assistant using Copilot SDK in VS Code; PowerShell, repository tools, and integrated browser
- Git branch and commit: `main`, baseline HEAD `d3fd23d`; no commit created
- Objective: Use the supplied KernelBridge image as the official logo across the public site.
- Scope completed: Copied the supplied JPEG unchanged to the public assets directory; used it in the shared public header, footer, welcome-page feature card, and generated certificates; aligned certificate border and heading colors with the brand navy.
- Scope not changed: Logo artwork, image content, application workflows, or routes; original attachment remained read-only.
- Key files created/changed: `public/images/kernelbridge-academy-logo.jpg`, `resources/views/components/layouts/public.blade.php`, `resources/views/public/home.blade.php`, `resources/views/certificates/pdf.blade.php`, `app/Domain/Certificates/CertificatePdfGenerator.php`, `tests/Feature/CertificatesTest.php`, `docs/DECISIONS.md`.
- Database migrations/schema changes: None.
- Routes/permissions/events/jobs added: None.
- Tests added: Strengthened the certificate issuance feature test to verify a raster image is embedded in the generated PDF.
- Commands executed: `php artisan test --compact tests/Feature/CertificatesTest.php tests/Feature/FoundationTest.php`; `vendor\bin\pint --dirty --format agent app\Domain\Certificates\CertificatePdfGenerator.php tests\Feature\CertificatesTest.php`; `npm.cmd run build`; `git diff --check`; `Copy-Item` with SHA-256 comparison of source and public asset.
- Test/build/static-analysis results: Certificate and public-page feature tests passed, 13 tests and 51 assertions; targeted Pint and Vite/Tailwind production build passed. Build emitted a warning that optional `fontaine` font-fallback optimization is unavailable.
- Manual verification performed: Confirmed source and copied asset SHA-256 hashes matched; verified the asset returns HTTP 200 as `image/jpeg` and all three public-page logo placements load at 250x198 in the browser.
- Security/privacy considerations: No personal or production data was accessed. The supplied attachment was not modified.
- Documentation updated: Updated the official academy identity decision and recorded this implementation stage.
- Known defects and limitations: The supplied logo is a 250x198 JPEG with a white background; it is served unchanged and scaled to fit each presentation.
- Risks and dependencies: The public site serves the logo as a static asset from `public/images`.
- Decision records added: Use the supplied logo as the official academy brand mark across public layouts and certificates.
- Next stage: Continue with the next requested product work.
- Completion status: Complete.

## 2026-12-14 — Candidate invoices and academic catalogue pages

- Scope completed: Added candidate invoice history, invoice details and PDF downloads for application and tuition invoices; strengthened application invoice amount preservation after verified payment; added admin-configurable payment charge rates; completed separate CRUD pages for programme families, programmes, courses, modules, batches, course schedules and assessments.
- Scope not changed: No live Flutterwave transaction was initiated; payment behavior was verified with the existing test fakes.
- Key files created/changed: `app/Domain/Finance/Actions/InvoiceCalculator.php`, `app/Models/Invoice.php`, `app/Livewire/Admin/AcademicCatalog.php`, `app/Livewire/Admin/AdmissionsConfiguration.php`, `routes/web.php`, `resources/views/public/invoices.blade.php`, `resources/views/public/invoice.blade.php`, `resources/views/livewire/admin/academic-catalog.blade.php`, `tests/Feature/AcademicCatalogTest.php`, `tests/Feature/FinanceTest.php`, `docs/FINANCE.md`, `docs/PERMISSIONS.md`, `docs/DECISIONS.md`.
- Database migrations/schema changes: Added invoice charge snapshots and application invoice links, plus persisted payment setting rates.
- Routes/permissions/events/jobs added: Added candidate invoice history/detail/download routes and separate academic catalogue routes; academic catalogue access uses `academics.structure.manage`, while programme-family administration uses `admissions.configure`.
- Tests added: Academic catalogue route/CRUD coverage and candidate access to legacy tuition invoice history, details and PDF.
- Commands executed: `vendor\bin\pint --dirty --format agent`; focused `php artisan test --compact` for catalogue, academic structure, configuration, dashboard, admissions, payment and finance features; `npm.cmd run build`; `git diff --check`.
- Test/build/static-analysis results: Focused PHP suite passed, 69 tests and 355 assertions; Pint completed; Vite production build completed with the existing optional `fontaine` warning.
- Manual verification performed: None.
- Security/privacy considerations: Candidate invoice actions are scoped to the authenticated account and selected managed-child context; catalog mutations require the relevant permission and prevent deletion of referenced records.
- Documentation updated: Finance calculation and invoice workflows, permissions, academic-catalogue decision and implementation log.
- Known defects and limitations: No live provider checkout was exercised. The frontend build reports that optional `fontaine` font-fallback optimization is unavailable.
- Risks and dependencies: Invoice checkout depends on configured payment-provider credentials and verified provider callbacks.
- Decision records added: Keep academic setup split into dedicated pages, with forms hidden until requested and referenced records protected from deletion.
- Next stage: Continue with the next requested product work.
- Completion status: Complete.

## 2026-12-14 — Fix shared Flux interactions and academic navigation

- Scope completed: Added Flux appearance and JavaScript assets to the shared public layout, imported Flux component styles, and separated academic catalogue links into a permission-gated Academic Structure dropdown.
- Scope not changed: Catalogue CRUD behavior and authorization rules were not broadened.
- Key files created/changed: `resources/views/components/layouts/public.blade.php`, `resources/css/app.css`, `tests/Feature/AcademicCatalogTest.php`, `docs/DECISIONS.md`.
- Database migrations/schema changes: None.
- Routes/permissions/events/jobs added: None; the dropdown reuses `academics.structure.manage`.
- Tests added: Asserted academic navigation and Flux script asset rendering on an authenticated catalogue page.
- Commands executed: `vendor\bin\pint --dirty --format agent`; `php artisan test --compact tests\Feature\AcademicCatalogTest.php tests\Feature\AcademyConfigurationTest.php`; `npm.cmd run build`.
- Test/build/static-analysis results: Focused PHP suite passed, 14 tests and 73 assertions; Vite production build passed with the existing optional `fontaine` warning.
- Manual verification performed: Browser logs contained repeated `fluxModal is not defined` errors; the focused feature test verified the layout now emits the Flux JavaScript asset. The integrated browser had no authenticated admin session for post-fix interaction testing.
- Security/privacy considerations: Academic catalogue links remain visible only to staff with the existing academic-structure permission; route authorization is unchanged.
- Documentation updated: Added the shared Flux asset and navigation decision and recorded this fix.
- Known defects and limitations: No authenticated browser session was available for a post-fix click-through; feature tests and asset build passed.
- Risks and dependencies: Flux components require the shared Flux JS and CSS assets included in this change.
- Decision records added: Load Flux assets centrally and keep academic navigation in a separate permission-gated dropdown.
- Next stage: Continue with the next requested product work.
- Completion status: Complete.

## 2026-12-14 — Improve academic table readability

- Scope completed: Added responsive inner padding to programme-family and academic catalogue table cards; increased cell text size/contrast and used subpixel text smoothing for clearer text.
- Scope not changed: Table data, paging, actions, and permissions were not changed.
- Key files created/changed: `resources/views/livewire/admin/academic-catalog.blade.php`, `resources/views/livewire/admin/admissions-configuration.blade.php`, `docs/DECISIONS.md`.
- Database migrations/schema changes: None.
- Routes/permissions/events/jobs added: None.
- Tests added: None; this was a presentation-only change.
- Commands executed: `npm.cmd run build`; `php artisan test --compact tests\Feature\AcademicCatalogTest.php`.
- Test/build/static-analysis results: Academic catalogue tests passed, 4 tests and 52 assertions; Vite production build passed with the existing optional `fontaine` warning.
- Manual verification performed: No signed-in browser view was available; verified the responsive Tailwind classes compile in the production build.
- Security/privacy considerations: None.
- Documentation updated: Added the table readability decision and this implementation record.
- Known defects and limitations: No authenticated browser click-through was available.
- Risks and dependencies: None introduced.
- Decision records added: Use padded table cards and higher-contrast typography for catalogue screens.
- Next stage: Continue with the next requested product work.
- Completion status: Complete.

## 2026-12-14 — Replace academic setup and workspace

- Scope completed: Added dedicated programme-course mapping and course-offering management pages with create, edit, list, and delete workflows; protected mappings used by applications and offerings referenced by academic records; removed the former setup/workspace routes, navigation entries, and workspace component.
- Scope not changed: Existing catalogue sections, programme-family configuration, academic permissions, and database schema were retained.
- Key files created/changed: `app/Livewire/Admin/AcademicCatalog.php`, `app/Domain/Academics/Actions/CreateCourseOffering.php`, `app/Models/ProgrammeCourse.php`, `app/Models/CourseOffering.php`, `resources/views/livewire/admin/academic-catalog.blade.php`, `routes/web.php`, `resources/views/components/layouts/public.blade.php`, `tests/Feature/AcademicCatalogTest.php`.
- Database migrations/schema changes: None.
- Routes/permissions/events/jobs added: Added the `programme-courses` and `offerings` sections under the existing `academics.structure.manage` permission; removed legacy academic setup and workspace routes.
- Tests added: Mapping and offering create/edit/delete behavior, authorization, and protection for application- and academic-record dependencies.
- Commands executed: `vendor\bin\pint --dirty --format agent`; focused `php artisan test --compact tests\Feature\AcademicCatalogTest.php tests\Feature\AcademicStructureTest.php tests\Feature\AdminDashboardTest.php`; full `php artisan test --compact`; `composer validate --strict`; `npm.cmd run build`; `git diff --check`.
- Test/build/static-analysis results: Focused academic tests passed, 24 tests and 159 assertions. Composer validation, Pint, diff checks, and Vite production build passed. The full suite reported 159 passing tests and one unrelated existing failure in `LearningTest::test_student_navigation_exposes_student_pages_without_admin_links`, which expects a “Certificates” link.
- Manual verification performed: No signed-in browser click-through was available; Livewire rendering, CRUD, authorization and dependency guards were verified by feature tests.
- Security/privacy considerations: All pages and mutations continue to require `academics.structure.manage`; dependency checks prevent breaking submitted application choices and academic records.
- Documentation updated: Updated academic management decision and implementation log.
- Known defects and limitations: The full suite retains the unrelated student-navigation assertion failure described above. Vite reports the existing optional `fontaine` package warning for font fallback optimization.
- Risks and dependencies: Offering identity cannot be changed after related academic records exist; administrators can still edit delivery mode, instructor, and dates.
- Decision records added: Use separate mapping and offering administration pages and retire the legacy setup/workspace screens.
- Next stage: None.
- Completion status: Complete.

## 2026-12-14 — Reorganize academic navigation

- Scope completed: Moved the Programme families link from Configuration into the Academic Structure dropdown and renamed the Programme-course mappings entry to Programme courses.
- Scope not changed: Routes, page titles, and permission requirements were not changed.
- Key files created/changed: `resources/views/components/layouts/public.blade.php`, `tests/Feature/AcademicCatalogTest.php`, `docs/DECISIONS.md`.
- Database migrations/schema changes: None.
- Routes/permissions/events/jobs added: None; the dropdown appears for either relevant permission, and each link remains independently permission-gated.
- Tests added: Verified the updated labels and that an admissions configurator sees only the programme-family link within Academic Structure.
- Commands executed: `vendor\bin\pint --dirty --format agent`; focused `php artisan test --compact tests\Feature\AcademicCatalogTest.php tests\Feature\AdminDashboardTest.php`; `git diff --check`.
- Test/build/static-analysis results: Focused navigation tests passed, 14 tests and 135 assertions; Pint and diff checks passed.
- Manual verification performed: No signed-in browser click-through was available.
- Security/privacy considerations: The move does not grant academic catalogue access to admissions configurators.
- Documentation updated: Updated the navigation permission decision and implementation log.
- Known defects and limitations: None introduced.
- Risks and dependencies: None introduced.
- Decision records added: Keep the admissions and academic-structure links grouped in Academic Structure while enforcing distinct permissions.
- Next stage: None.
- Completion status: Complete.

## 2026-12-14 — Add distinct academic menu icons

- Scope completed: Replaced the repeated generic icon in Academic Structure with subject-specific decorative icons for programme families, programmes, courses, modules, batches, programme courses, offerings, schedules, and assessments.
- Scope not changed: Routes, labels, permissions, and menu behavior were not changed.
- Key files created/changed: `resources/views/components/layouts/public.blade.php`.
- Database migrations/schema changes: None.
- Routes/permissions/events/jobs added: None.
- Tests added: None; the existing navigation feature tests render the updated menu.
- Commands executed: Focused `php artisan test --compact tests\Feature\AcademicCatalogTest.php tests\Feature\AdminDashboardTest.php`; `git diff --check`.
- Test/build/static-analysis results: Focused navigation tests passed, 14 tests and 135 assertions; diff check passed.
- Manual verification performed: No signed-in browser click-through was available.
- Security/privacy considerations: Icons are decorative and retain `aria-hidden="true"`; visible text labels remain unchanged.
- Documentation updated: Added this implementation record.
- Known defects and limitations: None introduced.
- Risks and dependencies: None introduced.
- Decision records added: None.
- Next stage: None.
- Completion status: Complete.

## 2026-12-14 — Simplify candidate invoice charge display

- Scope completed: Removed separate gateway charge and gateway VAT rows from invoice details and PDF, retained their combined transaction-charge amount, and renamed the academy VAT display to `VAT (7.5%)`.
- Scope not changed: Invoice calculations, configured charge rates, stored snapshots, and payable totals remain unchanged.
- Key files created/changed: `resources/views/public/invoice.blade.php`, `resources/views/public/invoices.blade.php`, `resources/views/finance/invoice.blade.php`, `tests/Feature/FinanceTest.php`, `docs/FINANCE.md`.
- Database migrations/schema changes: None.
- Routes/permissions/events/jobs added: None.
- Tests added: Invoice history/detail and PDF template checks for the updated labels and omitted gateway breakdown.
- Commands executed: `vendor\bin\pint --dirty --format agent`; focused `php artisan test --compact tests\Feature\FinanceTest.php`; `php artisan test --compact tests\Feature\ApplicationPaymentTest.php`; `git diff --check`.
- Test/build/static-analysis results: Finance tests passed, 19 tests and 85 assertions; application-payment tests passed, 7 tests and 44 assertions; Pint and diff checks passed.
- Manual verification performed: No signed-in browser or PDF-reader click-through was available.
- Security/privacy considerations: No access or payment-verification behavior changed.
- Documentation updated: Clarified the invoice presentation in finance documentation and recorded this change.
- Known defects and limitations: None introduced.
- Risks and dependencies: Gateway fee components remain included in the aggregate transaction charges and total.
- Decision records added: None.
- Next stage: None.
- Completion status: Complete.

## 2026-12-14 — Restyle candidate invoice and PDF

- Scope completed: Adapted the candidate invoice screen and downloadable PDF to the sibling KernelBridge invoice style, with branded header, invoice metadata/status, recipient and programme details, clearer line-item columns, and a prominent balance summary.
- Scope not changed: Invoice calculations, access rules, payment actions, and the concise VAT/transaction-charge presentation were retained.
- Key files created/changed: `resources/views/public/invoice.blade.php`, `resources/views/finance/invoice.blade.php`, `app/Domain/Finance/Actions/RenderInvoicePdf.php`, `tests/Feature/FinanceTest.php`.
- Database migrations/schema changes: None.
- Routes/permissions/events/jobs added: None.
- Tests added: Existing finance feature coverage verifies the invoice page and PDF render with the revised presentation.
- Commands executed: `vendor\bin\pint --dirty --format agent`; focused `php artisan test --compact tests\Feature\FinanceTest.php tests\Feature\ApplicationPaymentTest.php`; `npm.cmd run build`; `git diff --check`.
- Test/build/static-analysis results: Finance and application-payment tests passed, 26 tests and 129 assertions; Pint, Vite build, and diff checks passed. Vite emitted the existing optional `fontaine` warning.
- Manual verification performed: Source styling was compared with the sibling `kernelbridge` invoice; no authenticated browser click-through was available.
- Security/privacy considerations: Invoice ownership checks and payment verification behavior were not changed.
- Documentation updated: Added this implementation record.
- Known defects and limitations: None introduced.
- Risks and dependencies: PDF logo rendering uses the existing local academy logo asset and DomPDF.
- Decision records added: None.
- Next stage: None.
- Completion status: Complete.

## 2026-12-15 — Split configuration screens

- Scope completed: Reorganized Configuration into Academy Profile, Academic Session, Payment charges, and Grade Scale destinations with distinct icons and dedicated screens.
- Scope not changed: Department and classroom management remain available on Academy Profile; payment charge settings remain restricted to Super Admin.
- Key files created/changed: `app/Livewire/Admin/AcademicSessionConfiguration.php`, `app/Livewire/Admin/PaymentChargesConfiguration.php`, `app/Livewire/Admin/GradeScaleConfiguration.php`, `resources/views/components/layouts/public.blade.php`, `routes/web.php`, `tests/Feature/AcademyConfigurationTest.php`, `tests/Feature/AdminDashboardTest.php`, `docs/DECISIONS.md`.
- Database migrations/schema changes: None.
- Routes/permissions/events/jobs added: Added separate, permission-gated configuration routes; payment charges also require the Super Admin role.
- Tests added: Verified individual screen access, session management, grade-scale creation, payment-setting access and saving, and dashboard navigation.
- Commands executed: `vendor\bin\pint --dirty --format agent`; focused `php artisan test --compact tests\Feature\AcademyConfigurationTest.php tests\Feature\AdminDashboardTest.php`; `composer validate --strict`; full `php artisan test`; `npm.cmd run build`; `git diff --check`.
- Test/build/static-analysis results: Focused settings and navigation tests passed, 18 tests and 76 assertions. Composer validation, Pint, Vite build, and diff checks passed. The full suite reported 163 of 164 tests passing; the unrelated `LearningTest::test_student_navigation_exposes_student_pages_without_admin_links` also fails when run alone because its expected Certificates link is absent. Vite emitted the existing optional `fontaine` warning.
- Manual verification performed: No signed-in browser click-through was available.
- Security/privacy considerations: Configuration permissions remain enforced by route middleware and Livewire actions; payment settings remain Super Admin-only.
- Documentation updated: Recorded the configuration-navigation decision and this implementation.
- Known defects and limitations: The isolated student-navigation test failure is outside this configuration change and remains unresolved.
- Risks and dependencies: None identified.
- Decision records added: Separate the four requested configuration pages while retaining department/classroom workflows on Academy Profile.
- Next stage: None.
- Completion status: Complete.

## 2026-12-15 — Organize Administration management

- Scope completed: Added Department, Classroom, and Facilitator entries to Administration with distinct icons and individual management screens; moved department/classroom maintenance off Academy Profile.
- Scope not changed: Department/classroom archive behavior and permissions are preserved. Facilitators are existing Instructor-role users.
- Key files created/changed: `app/Livewire/Admin/DepartmentConfiguration.php`, `app/Livewire/Admin/ClassroomConfiguration.php`, `app/Livewire/Admin/FacilitatorConfiguration.php`, `resources/views/components/layouts/public.blade.php`, `routes/web.php`, `tests/Feature/AcademyConfigurationTest.php`, `tests/Feature/FacilitatorConfigurationTest.php`, `tests/Feature/AdminDashboardTest.php`.
- Database migrations/schema changes: None.
- Routes/permissions/events/jobs added: Added routes gated by `academics.configuration.manage` for departments/classrooms and `users.manage` for facilitators. New facilitators are created transactionally, assigned Instructor, audited, then sent the existing verification notification.
- Tests added: Department/classroom route access, validation and archiving; facilitator account creation, role assignment, audit entry, verification email, instructor-only listing, duplicate email rejection, and permission denial.
- Commands executed: `vendor\bin\pint --dirty --format agent`; focused `php artisan test --compact tests\Feature\AcademyConfigurationTest.php tests\Feature\FacilitatorConfigurationTest.php tests\Feature\AdminDashboardTest.php`; full `php artisan test`; `composer validate --strict`; `npm.cmd run build`; `git diff --check`.
- Test/build/static-analysis results: Focused administration tests passed, 23 tests and 101 assertions. Composer validation, Pint, Vite build, and diff checks passed. The full suite passed 168 of 169 tests; the remaining existing failure is `LearningTest::test_student_navigation_exposes_student_pages_without_admin_links`, which expects a Certificates link that is absent. Vite reported the existing optional `fontaine` warning.
- Manual verification performed: No signed-in browser click-through was available.
- Security/privacy considerations: Facilitator passwords are generated server-side and are never displayed; user management is permission-gated and inputs are validated.
- Documentation updated: Updated the permission description, decision log, and implementation log.
- Known defects and limitations: The unrelated student-navigation test failure described above remains.
- Risks and dependencies: Facilitator account creation depends on configured email delivery for the verification notification.
- Decision records added: Use Instructor-role accounts for facilitators.
- Next stage: None.
- Completion status: Complete.

## 2026-12-15 — Refine Students navigation

- Scope completed: Removed the Administration dashboard shortcut from its dropdown while retaining the dashboard route and global Dashboard redirect. Reordered and labeled the Students links as Results, Applications, and Admissions with distinct icons and existing permission gates.
- Scope not changed: The Applications link opens the submitted application review list; Admissions opens programme-family and application-fee setup. Certificate management remains available in Students.
- Key files created/changed: `resources/views/components/layouts/public.blade.php`, `tests/Feature/AdminDashboardTest.php`, `docs/DECISIONS.md`.
- Database migrations/schema changes: None.
- Routes/permissions/events/jobs added: None; existing route permissions are reused, and the Students dropdown also accounts for `admissions.configure`.
- Tests added: Admin dashboard navigation assertions cover the retained Dashboard route, removed Administration shortcut, and requested Students destinations/labels.
- Commands executed: `php artisan test --compact tests\Feature\AdminDashboardTest.php`; `vendor\bin\pint --dirty --format agent`; `git diff --check`.
- Test/build/static-analysis results: Focused navigation tests passed, 6 tests and 62 assertions. Pint and diff checks passed; no frontend build was required for the Blade-only change.
- Manual verification performed: No signed-in browser click-through.
- Security/privacy considerations: No route or permission was removed; each new menu item remains guarded by its existing permission.
- Documentation updated: Recorded the navigation mapping and retained dashboard access.
- Known defects and limitations: The Admissions menu item opens the existing programme-family and application-fee setup screen rather than a separate admissions overview.
- Risks and dependencies: None identified.
- Decision records added: Retain the dashboard route and use existing review/setup screens for the requested Students labels.
- Next stage: None.
- Completion status: Complete.

## 2026-12-15 — Separate certificate administration screens

- Scope completed: Added dedicated Templates, Issue, Waiver, Revoke, and Register screens in a Certificates dropdown. Kept the existing `/admin/certificates` route as the register page and removed the certificate-management shortcut from Students.
- Scope not changed: Existing certificate eligibility, issuance, waiver, revocation, PDF, and student-owned certificate behavior is retained. Template creation and listing remain available; template editing and deactivation were not added.
- Key files created/changed: `app/Livewire/Admin/CertificateManager.php`, `routes/web.php`, `resources/views/admin/certificates.blade.php`, `resources/views/livewire/admin/certificate-manager.blade.php`, `resources/views/components/layouts/public.blade.php`, `resources/views/admin/dashboard.blade.php`, `tests/Feature/AdminDashboardTest.php`, `tests/Feature/CertificatesTest.php`, `docs/CERTIFICATES.md`, `docs/DECISIONS.md`.
- Database migrations/schema changes: None.
- Routes/permissions/events/jobs added: Added separate routes guarded by `certificates.manage` (Templates, Waiver, Revoke), `certificates.issue` (Issue), and `certificates.view` (Register); the component checks and locks the selected page as well.
- Tests added: Verified separate screen content, menu destinations, removal of the legacy Students link, access for an issue-only user without register or management permissions, and continued student access to their own certificate register.
- Commands executed: `php artisan test --compact tests\Feature\AdminDashboardTest.php tests\Feature\CertificatesTest.php`; `vendor\bin\pint --dirty --format agent`; `php artisan route:list --name=admin.certificates --except-vendor`; `git diff --check`.
- Test/build/static-analysis results: Focused certificate and navigation tests passed, 16 tests and 130 assertions. All five named routes were listed. Pint and diff checks passed; no frontend asset build was needed.
- Manual verification performed: No signed-in browser click-through.
- Security/privacy considerations: Existing domain actions remain permission-protected; each page route is permission-gated, and the Livewire page selector is locked against client-side changes.
- Documentation updated: Added the certificate screen and permission mapping to the certificate guide and decision log.
- Known defects and limitations: Template screens support creating and viewing templates but do not add edit/deactivation controls.
- Risks and dependencies: None identified.
- Decision records added: Keep student-owned certificate access separate from staff certificate administration.
- Next stage: None.
- Completion status: Complete.

## 2026-12-15 - Administration and finance registers

- Scope completed: Moved Attendance and Learning management into Administration, removed the Staff dropdown, and added Finance Payments and Invoices registers.
- Scope not changed: Instructor routes remain available to instructors; invoice payment states remain derived from payments rather than directly editable.
- Key files created/changed: `resources/views/components/layouts/public.blade.php`, `routes/web.php`, `app/Livewire/Admin/PaymentManagement.php`, `app/Livewire/Admin/InvoiceManagement.php`, `app/Domain/Finance/Actions/RecordManualPayment.php`, `app/Domain/Finance/Actions/CreateServiceInvoice.php`, `app/Domain/Finance/Actions/VoidInvoice.php`, `tests/Feature/AdminFinanceManagementTest.php`, `tests/Feature/AdminDashboardTest.php`.
- Database migrations/schema changes: Added void actor, timestamp, and reason fields to invoices.
- Routes/permissions/events/jobs added: Added permission-gated Payment and Invoice screens and the `finance.invoices.manage` permission for Super Admin, Academy Admin, and Finance Officer.
- Tests added: Verified all-payment visibility including pending records, separate manual payment creation and allocation, duplicate references and overpayment refusal, configured service invoice calculations, unpaid invoice voiding and audit metadata, rejection of application invoices and active checkouts during voiding, checkout refusal after voiding, route permission denial, and Administration navigation for instructors.
- Commands/results: Focused admin finance, dashboard, finance, and application payment tests passed, 42 tests and 287 assertions. Full `php artisan test --compact` passed 180 of 181 tests; the remaining existing failure is `LearningTest::test_student_navigation_exposes_student_pages_without_admin_links`, which expects the intentionally removed Students certificate-management link. `composer validate --strict`, Pint, `npm.cmd run build`, the finance route listing, and `git diff --check` passed. Vite emitted the existing optional `fontaine` warning.
- Security/privacy considerations: Both routes and Livewire components enforce permissions; finance actions reauthorize and validate at the domain boundary. Payment and invoice lists are paginated; selection lists are searchable and capped at 100 results.
- Documentation updated: Finance workflows, permission mapping, and decision log.
- Known defects and limitations: No browser click-through performed. The existing student-navigation test expectation described above remains failing.
- Risks and dependencies: Apply the new invoice migration before deploying this version.
- Decision records added: Use audited offline payment records, active-enrolment service invoices with current fee snapshots, payment-derived invoice states, and restricted voiding.
- Next stage: None.
- Completion status: Complete; the one unrelated existing test failure is documented above.

## 2026-12-15 - Persist invoice permission grants

- Root cause: The invoice menu and route use the new `finance.invoices.manage` permission, but the existing database had not received that permission or its role grants because the updated permission seeder had not been rerun.
- Scope completed: Added an upgrade migration that creates the permission, grants it to Super Admin, Academy Admin, and Finance Officer, and clears Spatie's permission cache. Applied the pending invoice and permission migrations to the configured local database.
- Tests and verification: Admin finance and navigation tests passed, 17 tests and 161 assertions. Full test suite: 180/181 passed with the same unrelated stale Students certificate-link expectation. The database now confirms all three role grants.
- Risks and dependencies: Deployments must apply migrations before invoice navigation is available.

## 2026-12-16 - Programme skills and tuition pricing

- Scope completed: Added General Skills and Specific Skills programme modes, programme-specific skill management, custom/all skill selection for Specific Skills applications, and decimal fee snapshots on applications. General Skills applications use the programme tuition amount. Acknowledgements and admissions review now show selected skills and preserve legacy module details.
- Scope not changed: The first invoice remains the programme-family application fee paid before the application form opens. No tuition checkout was added. Existing course-module tuition data and submitted module snapshots remain stored for historical records; obsolete module selections on in-progress drafts are cleared when the new form is saved. Module tuition was removed from module administration.
- Key files created/changed: `app/Models/ProgrammeSkill.php`, `database/migrations/2026_12_16_122509_add_programme_skills_to_admissions.php`, admissions and academic-catalogue Livewire components/views, acknowledgement/review views, `routes/web.php`, `tests/Feature/ApplicantAdmissionsFlowTest.php`, and `tests/Feature/AcademicCatalogTest.php`.
- Database migrations/schema changes: Added a General Skills default mode to programmes; programme skill records and application skill/fee snapshots; application skill-selection mode and tuition currency.
- Routes/permissions/events/jobs added: Added the Programme skills catalogue section under the existing `academics.structure.manage` permission.
- Tests added: Programme skills CRUD and default mode; module fee field removal; custom and all-skill totals; general tuition snapshot and skipped skill step; foreign-programme skill rejection; empty selection rejection; fee snapshot immutability after catalogue price changes; and skills on acknowledgement output.
- Commands/results: Focused admissions and academic catalogue tests passed, 24 tests and 225 assertions. Full `php artisan test --compact` passed 187 of 188 tests; the existing unrelated `LearningTest::test_student_navigation_exposes_student_pages_without_admin_links` still expects the removed Students Certificates link. `vendor\bin\pint --dirty --format agent`, `composer validate --strict`, `npm.cmd run build`, and `git diff --check` passed. Vite emitted the optional `fontaine` warning.
- Security/privacy considerations: Skill selection is scoped to active skills belonging to the application's programme and revalidated in the server-side save action. Skills used by applications cannot be deleted or moved to another programme.
- Documentation updated: Admissions workflow and programme-pricing decisions.
- Known defects and limitations: No signed-in browser click-through performed. Tuition is calculated and snapshotted for the application; the existing family application-fee invoice remains the only pre-form payment.
- Risks and dependencies: Apply the new migration before deploying this version.
- Decision records added: Existing programmes remain General Skills by migration default; legacy module data is retained.
- Next stage: Apply the migration, then create skills and fees for any Specific Skills programmes.
- Completion status: Complete; one unrelated existing navigation assertion remains failing.

## 2026-12-16 - Require applicant email verification

- Root cause: The registration action already dispatched Laravel's `Registered` event and sent a verification notification, but redirected applicants directly to admissions and the admissions/guardian routes did not enforce verified email status.
- Scope completed: New applicants now land on the authenticated verification notice after registration. Unverified users are redirected there after login and cannot access admissions, invoices, payment history, acknowledgement downloads, or guardian child management. Successful signed verification returns applicants to the application start screen. The notice identifies the destination email and confirms when a resend succeeds.
- Key files changed: `app/Livewire/Auth/Register.php`, `app/Livewire/Auth/Login.php`, `routes/web.php`, `resources/views/auth/verify-email.blade.php`, `tests/Feature/ApplicantRegistrationTest.php`, and account workflow/security/decision documentation.
- Tests added/updated: Registration notification and unverified status; resend verification; protected admissions access; signed-link verification and post-verification access; unverified login redirect.
- Commands/results: `php artisan test --compact tests\Feature\ApplicantRegistrationTest.php` passed (4 tests, 32 assertions). Full suite: 190 of 191 tests passed; the remaining existing unrelated `LearningTest::test_student_navigation_exposes_student_pages_without_admin_links` expects the removed Students Certificates link. `vendor\bin\pint --dirty --format agent`, `composer validate --strict`, and `git diff --check` passed.
- Secrets: `.env` was not read or modified; existing mail credentials remain environment-only.
- Completion status: Complete; one unrelated existing student-navigation assertion remains failing.

## 2026-12-16 - Specific Skills training duration

- Scope completed: Added per-skill duration configuration in weeks, summed the selected skills' durations for Specific Skills applications, and persisted both the per-skill duration snapshots and application total. The candidate form shows each duration and the selected total; acknowledgement slips and admissions review show the saved values. General Skills duration behavior is unchanged.
- Validation and compatibility: Skill durations must be positive integers. New submissions are blocked if any selected skill is missing a valid duration. Existing skill rows and historical application snapshots remain nullable so an administrator can configure legacy skills without inventing duration data.
- Key files created/changed: `database/migrations/2026_12_16_130820_add_training_duration_to_skills_and_applications.php`, programme-skill and application models/actions, academic catalogue and application form components/views, acknowledgement/review views, admissions and catalogue feature tests, and admissions decision/workflow documentation.
- Tests added: Skill duration creation/editing and positive-value validation; custom selected duration totals and immutable snapshots; all-skills duration totals; missing-duration submission rejection; General Skills behavior unchanged; and candidate duration preview and acknowledgement output.
- Commands/results: Focused admissions and academic-catalogue tests passed (25 tests, 237 assertions). The migration was applied to the configured local database. `composer validate --strict`, `vendor\bin\pint --dirty --format agent`, `npm.cmd run build`, and `git diff --check` passed. Full suite: 188 of 189 tests passed; the remaining existing unrelated `LearningTest::test_student_navigation_exposes_student_pages_without_admin_links` expects the removed Students Certificates link. Vite emitted the optional `fontaine` warning.
- Risks and dependencies: Apply the new nullable duration migration before deployment. Configure durations for existing skills before applicants submit Specific Skills applications.
- Decision records added: Use the sum of selected skill durations, preserve a snapshot per skill and in total, and leave General Skills behavior unchanged.
- Completion status: Complete; one unrelated existing student-navigation assertion remains failing.

## 2026-12-16 - Reusable BulkSMS Nigeria integration

- Scope completed: Bound the SMS provider contract to the BulkSMS Nigeria adapter; added single-message delivery with normalized Nigerian/international phone numbers, validated gateway selection, dry-run mode, and provider acceptance results. Bulk sends deduplicate normalized recipients and queue one encrypted job per recipient on the `sms` queue after commit.
- Safety behavior: SMS jobs make one attempt because provider acceptance can be ambiguous after network timeouts. Provider rejection errors include only the HTTP status and a sanitized provider code, not the response body or credentials.
- Scope not changed: No SMS announcement UI, delivery-report polling, or live SMS send was added or repeated during this implementation.
- Key files created/changed: Communication SMS contract/actions/provider/value objects, `app/Jobs/Communication/DeliverSms.php`, provider configuration, `.env.example`, communication documentation, and `tests/Feature/BulkSmsIntegrationTest.php`.
- Tests added: Provider request and number normalization; dry-run without HTTP; safe handling of rejected/malformed provider responses; invalid phone rejection; and queued, encrypted, deduplicated bulk jobs.
- Commands/results: SMS feature tests passed (5 tests, 15 assertions); `composer validate --strict` passed; targeted Pint formatting passed; production asset build passed with the existing optional `fontaine` warning. Full `php artisan test --compact` passed 195 of 196 tests; the remaining pre-existing `LearningTest::test_student_navigation_exposes_student_pages_without_admin_links` expects the removed Students Certificates link.
- Secrets: `.env` was not read or modified; no credentials were copied into source or tests.
- Documentation updated: Communication operations and SMS delivery decision.
- Known defects and limitations: Provider acceptance is not a delivery receipt; failed ambiguous sends require reconciliation before a manual resend.
- Completion status: Complete; the one unrelated existing student-navigation assertion remains failing.

## 2026-12-16 - Hide sidebar on email verification

- Scope completed: Removed the workspace sidebar and its mobile toggle from the email-verification screen while retaining the authenticated header and sign-out action.
- Tests: Applicant registration and email-verification feature tests passed (4 tests, 34 assertions), including checks that the sidebar is absent and sign-out remains available.
- Routes, permissions, and verification behavior: Unchanged.
- Completion status: Complete.

## 2026-12-16 - Show network errors during message sending

- Scope completed: Verification-email resends now show custom feedback for mail transport errors and browser offline/interrupted/20-second timeout cases. The SMS provider maps HTTP connection failures to a safe actionable exception without exposing provider response details.
- Safety: SMS jobs remain single-attempt; uncertain deliveries must be reconciled before a manual resend.
- Verification: Applicant registration and SMS integration tests passed (12 tests, 65 assertions); Pint and production asset build passed; `git diff --check` passed. The build reported the existing optional `fontaine` warning.
- Documentation updated: Communication failure and retry guidance.
- Completion status: Complete.

## 2026-12-16 - Provider-selectable admin announcements

- Scope completed: Admins can publish announcements to the existing bulk audiences or one searched active user, choose Email or SMS as the single external channel, and retain in-app delivery for every selected recipient.
- SMS handling: Resolve phone numbers from `user_profiles` then applicant profiles, normalize and deduplicate numbers, encrypt jobs on the `sms` queue, and make one provider attempt. Track accepted, simulated, failed, and skipped deliveries, provider message IDs, timestamps, and unreachable-recipient totals. If no target has a valid number, the announcement still publishes in-app and reports that SMS was unavailable. SMS failures require provider reconciliation before any manual resend.
- User safeguards: Show an SMS charge confirmation, reject SMS publication when the required sender ID or API token is missing, and do not automatically retry potentially billable SMS. Existing email delivery and retry behavior remain unchanged.
- Tests: Communication and SMS feature tests passed (19 tests, 81 assertions), including individual and bulk targeting, active-user search, phone normalization/deduplication and fallback, missing-phone reporting, email regressions, SMS accepted/simulated/failed states, provider configuration, and authorization.
- Validation: `composer validate --strict`, `vendor\bin\pint --dirty --format agent`, targeted feature tests, and `npm.cmd run build` passed. The asset build emitted the existing optional `fontaine` warning. Full suite: 206 of 207 tests passed; the remaining existing unrelated `LearningTest::test_student_navigation_exposes_student_pages_without_admin_links` still expects the removed Students Certificates link. `git diff --check` passed.
- Documentation updated: Communication operations and delivery-channel decision.
- Deployment note: Apply the new communication schema migration and run a worker listening to `sms,default`; configure BulkSMS Nigeria credentials before selecting SMS.
- Completion status: Complete; one known unrelated student-navigation assertion remains failing.

## 2026-12-17 - Approved-application admission documents

- Scope completed: Added branded biodata, consent, registration-payment evidence, and admission-letter PDFs for approved applications. Applicants can download them from application status before or after student conversion; converted students can also download them. Each PDF includes academy identity/contact details, the academy logo and watermark, registrar signature/stamp/date space, and a unique QR verification code.
- Template administration: Users with admissions configuration permission can edit each document's title and plain-text wording. Generated consent wording provides general academic expectations and is identified in the editor as requiring review against academy policy. Applicant data, calculations, branding, QR content, and layout remain system-controlled.
- Finance and privacy: Payment evidence summarizes only non-void tuition/registration invoices for the matching programme/session enrolment, grouped by currency. It reports an unassessed balance when no invoice exists. Downloads require authentication, verification, approval and ownership; public QR verification stores only a token hash and reveals no candidate data.
- Regression fix: Explicitly bound `Application::convertedStudent()` to `student_id` so converted-student document access resolves correctly.
- Tests: Admission document tests passed (11 tests, 71 assertions); existing admissions tests passed (29 tests, 165 assertions). They cover PDF downloads, ownership, approval gating, converted-student access, template permissions/auditing, escaped template text, QR privacy, payment aggregation, unassessed balances, and admission-letter courses/duration.
- Validation: `composer validate --strict`, `vendor\bin\pint --test`, production asset build, and `git diff --check` passed. Full suite: 239 of 240 tests passed; the remaining known unrelated `LearningTest::test_student_navigation_exposes_student_pages_without_admin_links` still expects the removed Certificates link. The asset build emitted the existing optional `fontaine` warning.
- Deployment: Apply the new admission document tables migration before deployment.
- Completion status: Complete; the one unrelated navigation assertion remains failing.

## 2026-12-18 - Specific Skills programme fee persistence

- Root cause: The hidden programme-level fee field remained an empty string in the Livewire state, and the empty string was persisted to a nullable decimal column for Specific Skills programmes.
- Scope completed: Normalize the programme-level fee to `NULL` when saving a Specific Skills programme, including when changing an existing General Skills programme.
- Scope not changed: Specific Skills tuition remains configured on each programme skill, consistent with the existing pricing decision.
- Tests and verification: The regression test failed before the fix with `fee_amount` saved as an empty string. `AcademicCatalogTest` passed (9 tests, 109 assertions) after the fix; Pint and `git diff --check` passed.
## 2026-12-25 - Add the Exam dashboard workspace menu

- Added an Exam dashboard sidebar entry for management staff that links to the
  registered AlignEx administration dashboard.
- Kept the entry hidden for student and instructor roles and when the AlignEx
  admin package route is disabled.
- Added sidebar assertions for the staff-visible link and role boundaries.
