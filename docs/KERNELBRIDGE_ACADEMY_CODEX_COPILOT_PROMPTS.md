# KernelBridge Academy Portal

## Codex / Copilot Agent Implementation Prompt Pack

**Document purpose:** A staged, test-driven implementation plan for
building the KernelBridge Academy Portal from an empty repository
through production deployment.

**Product baseline:** Single-academy management and learning platform
for KernelBridge Computer Academy. Hybrid physical and online learning;
one Laravel application and database; one academy configuration; no
multi-tenancy in v1. Keep academy-specific rules isolated so a future
SaaS edition can be introduced without redesigning the core.

**Approved stack:** Laravel, Livewire 4, Tailwind CSS, Flux UI, MySQL,
Laravel authentication, policy-based authorization and RBAC, Laravel
queues and scheduler, local or S3-compatible file storage, Paystack and
Flutterwave payment integrations, Ubuntu VPS and Nginx.

**Academic hierarchy:** Programme → Courses → Lessons. A student has one
programme enrolment and can be linked to multiple course offerings,
including physical, online and hybrid offerings, without duplicate
student accounts or programme registrations.

**Delivery principle:** Do not implement the entire product in one pass.
Execute prompts in order. Each stage must inspect the existing
repository, preserve working code, implement only its scope, run the
relevant checks, fix failures, and update the project documentation
before proceeding.

------------------------------------------------------------------------

# Mandatory instructions for the coding agent

Paste this instruction at the beginning of every agent session, or keep
it in the repository's `AGENTS.md`.

1.  Read `AGENTS.md`, `README.md`, and all relevant files in `docs/`
    before making changes. Inspect the repository and current Git
    status. Do not assume the project is empty.
2.  Follow the approved product decisions and architecture in this
    document. If the repository conflicts with this baseline, explain
    the conflict and propose the smallest safe correction before making
    a breaking change.
3.  Use a modular monolith. Keep business rules in domain
    Actions/Services, authorization in policies and permissions, and UI
    interactions in Livewire components. Do not put business logic in
    Blade templates or oversized Livewire components.
4.  Use Laravel conventions and the installed versions. Verify actual
    framework and package versions before using APIs. Do not invent
    methods or install unnecessary packages.
5.  Use MySQL-compatible migrations, foreign keys, indexes, unique
    constraints and transactions. Use `DECIMAL(15,2)` for money. Never
    use floating-point values for financial calculations.
6.  Validate all external input. Enforce authorization server-side on
    every protected action. Do not rely on hiding buttons or navigation
    items.
7.  Use events/listeners for cross-domain workflows where appropriate.
    Dispatch after database commit and make listeners safe to retry.
    Make payment and other external callbacks idempotent.
8.  Build responsive, accessible interfaces with clear loading, empty,
    validation, success and failure states. Use Tailwind and Flux UI
    consistently.
9.  Write automated tests with every feature. Include positive,
    negative, authorization, validation, boundary, regression and
    relevant integration tests. Do not weaken or delete tests just to
    obtain a green test run.
10. Never claim a test, security check, migration, build or deployment
    succeeded unless it was actually run and its result recorded. If an
    external service or environment is unavailable, document the
    limitation and provide a reproducible verification step.
11. Do not expose secrets, credentials, tokens, personal data or
    production database contents in source code, logs, screenshots or
    documentation. Use `.env.example` with placeholders.
12. Do not silently change approved scope, workflows, schema
    relationships or business rules. Record decisions and rationale in
    `docs/DECISIONS.md`.
13. After each stage, update `docs/IMPLEMENTATION_LOG.md`,
    `docs/TESTING.md`, the relevant module documentation and `README.md`
    when needed. Record date, scope, files changed, migrations, commands
    run, test totals/results, unresolved issues, risks and next stage.
14. Keep changes small and reviewable. Run formatting, static analysis,
    tests and frontend build checks appropriate to the repository.
    Inspect `git diff` before finishing.
15. At the end of each stage, report: what was implemented; key design
    decisions; database changes; tests added and exact commands/results;
    documentation updated; known limitations; and the next recommended
    prompt.
16. Do not mark the application production-ready merely because the
    feature checklist is complete. Production readiness requires the
    final security, reliability, backup/restore, performance, deployment
    and operational checks in Prompt 13.

------------------------------------------------------------------------

# Prompt 1 --- Repository assessment, product requirements and delivery foundation

**Objective:** Establish a reliable project baseline and convert the
approved product scope into implementation documentation before coding
core features.

**Give this prompt to Codex/Copilot:**

> You are the lead Laravel architect for KernelBridge Academy Portal.
> Inspect the current repository, Git status, installed
> PHP/Composer/Node versions, Laravel version, Livewire version,
> Tailwind and Flux UI setup, database configuration, existing tests and
> documentation. Do not overwrite or recreate working project files.
>
> Establish or update the following documents: - `AGENTS.md` ---
> persistent coding-agent rules, architecture and quality gates. -
> `README.md` --- product summary, prerequisites, local setup,
> environment variables, commands, test commands and links to docs. -
> `docs/PRD.md` --- product goals, users, scope, exclusions, functional
> requirements and acceptance criteria. - `docs/SRS.md` --- detailed
> functional and non-functional requirements. - `docs/ARCHITECTURE.md`
> --- modular monolith, domain boundaries, request flow, events, jobs,
> storage, integrations and deployment topology. - `docs/ROADMAP.md` ---
> release plan and dependencies. - `docs/DECISIONS.md` --- approved
> architecture/product decisions and rationale. -
> `docs/IMPLEMENTATION_LOG.md` --- stage-by-stage implementation
> history, initially recording this assessment. - `docs/TESTING.md` ---
> test strategy, test layers, commands and quality gates. -
> `docs/SECURITY.md` --- security principles, threat areas and
> controls. - `docs/DEPLOYMENT.md` --- intended production topology and
> deployment approach.
>
> Record the product baseline: single academy, one application/database,
> hybrid delivery, online-first downloadable materials, Programme →
> Courses → Lessons, continuous assessment plus examination, one
> programme enrolment bridging to multiple course offerings, and
> configurable programmes/fees/durations. Initial programmes include
> Certificate in Computer Studies, Diploma in Computer Studies,
> Front-end Development, Back-end Development, Full Stack Development,
> IT + Web Development and Information Technology. Treat durations and
> fees as editable configuration, not constants.
>
> Use Laravel + Livewire 4 + Tailwind + Flux UI + MySQL, subject to
> verified installed versions. Use a modular monolith and the domain
> folders specified in `docs/ARCHITECTURE.md`.
>
> Do not implement all business modules in this stage. Only make
> necessary safe foundation changes. Add or repair a minimal health
> check if appropriate. Establish the project's formatting,
> static-analysis and test commands.
>
> **Acceptance criteria:** requirements and architecture are documented;
> existing project state is preserved; setup instructions are
> reproducible; a baseline test/build has been run; all findings and
> blockers are recorded. Finish with a concise stage report and the
> exact next prompt.

**Required checks:** baseline test suite, Composer validation where
applicable, frontend build, formatting check, Git diff review.

------------------------------------------------------------------------

# Prompt 2 --- Application foundation, configuration, layouts and observability

**Objective:** Build a stable application shell and development
foundation.

> Read `AGENTS.md` and the relevant docs. Implement only the application
> foundation for KernelBridge Academy Portal.
>
> Create or refine the domain-oriented folder structure:
> `app/Domain/{Identity,Admissions,Students,Academics,Learning,Assessments,Attendance,Finance,Certificates,Communication,Reporting}/`
> and UI namespaces under
> `app/Livewire/{Admin,Instructor,Student,Public}/`. Follow Laravel
> conventions and avoid creating empty abstractions without a current
> use.
>
> Configure the main application layout, public layout, authenticated
> dashboard layout, responsive navigation, page titles, reusable form
> controls, flash messages, confirmation patterns, empty states, loading
> states and error presentation using Tailwind and Flux UI. Ensure
> keyboard accessibility and mobile usability.
>
> Add academy settings support only if it is within the foundation
> scope; do not hardcode academy identity throughout components.
> Establish timezone, locale, currency display and date-format
> configuration with safe defaults appropriate to Nigeria. Store
> monetary values in the database as decimal amounts and format them at
> presentation boundaries.
>
> Configure structured logging, safe exception handling,
> health/readiness checks, queue and scheduler conventions, file storage
> configuration, mail configuration and environment validation. Add
> `.env.example` placeholders only; never commit secrets.
>
> Create a clear route structure for public pages and `/admin`,
> `/instructor`, `/student` areas. These are route groups in one Laravel
> installation, not separate applications or subdomains.
>
> Add tests for route availability, layouts where practical, health
> checks, environment/configuration assumptions and unauthorized access
> to protected route groups.
>
> Update architecture, setup, testing and implementation-log documents.
> Run all relevant tests and frontend build. Do not proceed if the
> baseline is broken without recording and resolving the cause.

**Acceptance criteria:** application boots cleanly; layouts are
responsive; public and protected route groups are separated; health
check works; logs do not leak secrets; tests and build pass.

------------------------------------------------------------------------

# Prompt 3 --- Identity, authentication, RBAC and audit trail

**Objective:** Implement secure accounts, roles, permissions and
activity history.

> Implement the Identity and Access domain. First inspect the existing
> authentication scaffolding and reuse it where sound. Provide login,
> logout, password reset, email verification if enabled, account
> activation/suspension and secure session handling.
>
> Implement role-based access control with granular permissions. Prefer
> the established Spatie Laravel Permission package if compatible and
> already installed or if its addition is justified; otherwise implement
> an idiomatic Laravel alternative. Do not create a second permission
> system.
>
> Seed a documented role/permission baseline: Super Admin, Academy
> Admin, Admissions Officer, Registrar, Finance Officer, Instructor,
> Student and any justified support role. Permissions must be granular,
> such as `students.view`, `admissions.approve`,
> `finance.payments.record`, `academics.results.approve` and
> `certificates.issue`.
>
> Add policies for sensitive resources and enforce authorization in
> Livewire actions, routes and domain actions. Create user profiles and
> an append-only activity/audit log for sensitive changes. Audit entries
> should identify actor, action, subject, timestamp and safe metadata;
> do not store passwords, tokens or unnecessary personal data.
>
> Add rate limiting, safe password rules, session invalidation on
> suspension, protection against privilege escalation and tests proving
> users cannot access other roles' functions or modify permissions they
> do not control.
>
> Document role-permission matrix, account lifecycle, audit events and
> security decisions in `docs/PERMISSIONS.md`, `docs/SECURITY.md` and
> `docs/IMPLEMENTATION_LOG.md`.
>
> **Tests required:** authentication success/failure; password reset
> flow; suspended account access; role and permission enforcement;
> direct URL access; Livewire action authorization; audit record
> creation; audit log access restrictions; privilege escalation
> attempts.

**Acceptance criteria:** every protected operation is authorized
server-side; role seeding is repeatable; audit logs are useful and
privacy-conscious; all tests pass.

------------------------------------------------------------------------

# Prompt 4 --- Academy configuration and academic calendar

**Objective:** Implement configurable academy identity and academic
reference data.

> Implement the Academy Configuration domain. Provide management of
> academy profile/branding, contact information, academic sessions,
> departments, classrooms, grading scales and grading-scale items.
>
> Use migrations with foreign keys, indexes, unique constraints and
> appropriate deletion rules. Prevent deletion of academic sessions,
> classrooms or grading scales that are referenced by active or
> historical records unless a safe archival workflow exists. Use
> status/archival fields where appropriate.
>
> Support configurable grading bands with validation that ranges do not
> overlap and cover the intended scoring range. Define how grading-scale
> changes affect historical results: historical results must preserve
> the grade/scale applied at the time or retain enough data to reproduce
> the original decision.
>
> Provide admin CRUD screens with search, filters, pagination,
> validation, confirmation and useful empty states. Add policies and
> audit logs for configuration changes.
>
> Add seeders for development/demo data only. Do not insert fabricated
> production students or payments.
>
> Document schema, configuration options, grading rules and
> data-retention behavior.
>
> **Tests required:** CRUD, validation, unique codes/names where
> required, overlapping grading bands, referenced-record deletion
> prevention, authorization and historical grading behavior.

**Acceptance criteria:** administrators can configure academy reference
data safely; grading rules are deterministic; migrations and seeders are
repeatable.

------------------------------------------------------------------------

# Prompt 5 --- Admissions, applications and student registration

**Objective:** Implement the applicant-to-student lifecycle.

> Implement Admissions and Students domains. Build a public programme
> catalogue and application flow with applicant details, application
> reference, programme/session selection, required documents, submission
> confirmation and application status tracking.
>
> Implement an admissions review workflow: Draft → Submitted → Under
> Review → Approved or Rejected, with clear reasons and audit history.
> Only authorized admissions users can approve or reject applications.
>
> Approval must not accidentally create duplicate student accounts.
> Define a transaction-safe conversion action that checks registration
> requirements, creates or links the user account, student profile,
> unique student number and programme enrolment, and dispatches relevant
> events only after commit. Applicants remain applicants until approval
> and registration requirements are satisfied.
>
> Implement student profiles, guardians, student status, admission
> history and secure access to the student's own information. Protect
> uploaded documents with file type/size validation, private storage and
> authorized download routes. Avoid public file URLs for identity
> documents.
>
> Add admission letters and student onboarding notifications using
> queued jobs where appropriate. Make notification failures retryable
> without rolling back a valid admission.
>
> **Tests required:** application validation; document upload security;
> duplicate submissions; unauthorized approval/rejection; approval
> conversion; duplicate conversion prevention; unique student numbers;
> applicant cannot access student dashboard before registration; student
> cannot access another student's record; event dispatch after commit.
>
> Update `docs/WORKFLOWS.md`, admissions/student module docs,
> permissions, testing and implementation log.

**Acceptance criteria:** the full application-to-student lifecycle works
transactionally, securely and without duplicate accounts/enrolments.

------------------------------------------------------------------------

# Prompt 6 --- Programmes, courses, batches, offerings and enrolment bridge

**Objective:** Implement the core academic structure and the
hybrid-enrolment model correctly.

> Implement the Academics domain using the approved hierarchy: Programme
> → Courses → Lessons. In this stage implement programmes, courses,
> programme-course mapping, academic sessions, batches, instructors,
> course offerings, schedules and enrolment relationships. Lessons are
> implemented in the LMS stage.
>
> A programme defines its configurable duration and fee structure. A
> course is reusable across programmes. `programme_courses` defines
> course sequence and whether a course is mandatory. A batch belongs to
> a programme and academic session. A course offering represents a
> course delivered to a specific batch with instructor, delivery mode,
> dates and schedule.
>
> Support `physical`, `online` and `hybrid` delivery modes. Implement
> the critical `student_course_enrolments` bridge linking a
> `student_enrolment` to one or more `course_offerings`. Enforce
> uniqueness for the relevant enrolment/offering pair. A student has one
> programme enrolment for the applicable programme/session and can
> access multiple course offerings without creating duplicate accounts
> or programme enrolments.
>
> Model course schedules and classroom allocation. Validate instructor
> assignment, schedule conflicts, classroom capacity and invalid date
> ranges. Do not overcomplicate scheduling; document any conflict rules
> and limitations.
>
> Make academic records historical-safe. Do not cascade-delete students,
> enrolments, offerings or results. Use status transitions and archival
> instead.
>
> **Tests required:** programme/course mapping; mandatory course rules;
> batch/session consistency; instructor assignment;
> physical/online/hybrid offerings; duplicate bridge prevention; student
> cannot access an offering without course enrolment; schedule
> conflicts; classroom capacity; authorization.
>
> Update `docs/DATABASE.md`, `docs/DATABASE-DICTIONARY.md`,
> `docs/WORKFLOWS.md` and implementation log. Include an ERD or Mermaid
> relationship diagram.

**Acceptance criteria:** academic structure and bridge are implemented
with database constraints and tests; hybrid delivery does not create
duplicate student enrolments.

------------------------------------------------------------------------

# Prompt 7 --- Finance, invoices, payments and gateway integrations

**Objective:** Implement reliable academy billing and payment
reconciliation.

> Implement the Finance domain with fee structures, invoice generation,
> invoice items, payment records, payment allocations, discounts,
> refunds and expense records. Use `DECIMAL(15,2)` and never float for
> financial values. Store currency explicitly or define and document the
> academy's configured currency.
>
> Support configurable fees by programme/session and permitted fee
> types. Generate invoices from approved enrolments. Calculate invoice
> totals, paid amounts and balances using a single authoritative
> calculation service. Prevent negative balances and invalid
> allocations.
>
> Design payments so one payment can be allocated to one or multiple
> invoices if the product requires it. Prefer `payment_allocations` as
> the authoritative allocation relationship; do not keep a redundant
> `invoice_id` on payments if it creates conflicting sources of truth.
> Enforce unique gateway references and idempotency keys.
>
> Integrate Paystack and Flutterwave behind provider-specific adapters
> and a common payment interface. Use sandbox/test credentials in
> development. Verify webhook signatures and transaction status
> server-side with the provider before marking a payment successful.
> Never trust the browser redirect alone. Make callbacks idempotent and
> safe under retries or concurrent delivery. Log safe transaction
> metadata without exposing secrets or full sensitive payloads.
>
> Implement payment states: pending, successful, failed, reversed and
> refunded. Support receipts, reconciliation, failed-payment handling
> and refund approval controls. Do not fabricate successful
> transactions.
>
> Add tests for amount calculation, rounding, discounts, partial
> payments, overpayment, multiple allocations, duplicate references,
> forged callbacks, invalid signatures, replayed callbacks, concurrent
> webhook handling and refund state transitions. Use provider
> fakes/mocks and document sandbox verification separately.
>
> Update finance workflows, environment variables, security notes,
> testing and implementation log. Never claim live gateway certification
> without actual provider-side verification.

**Acceptance criteria:** financial calculations are deterministic;
callbacks are verified and idempotent; transaction records are
auditable; no secrets are committed.

------------------------------------------------------------------------

# Prompt 8 --- Attendance and classroom operations

**Objective:** Implement attendance for physical and online course
sessions.

> Implement Attendance domain. Allow authorized instructors or
> attendance officers to create attendance sessions for a course
> offering and mark each enrolled student as Present, Absent, Late or
> Excused. Attendance must be tied to the student's
> `student_course_enrolment`, not merely a global student ID, so a
> student is only marked for an offering in which they are enrolled.
>
> Prevent duplicate attendance records for the same
> student-course-enrolment and attendance session. Support corrections
> with audit history and appropriate permission checks. Provide session
> registers, student attendance history, course-level percentages and
> exportable reports.
>
> Support physical sessions and online sessions. Do not claim automated
> online presence detection unless an actual integration exists; allow
> authorized manual marking or a documented integration point.
>
> Add tests for enrolment scope, duplicate marking, status validation,
> instructor assignment, attendance correction, percentage calculations,
> date/session constraints and unauthorized access.
>
> Update attendance documentation, reports specification, permissions,
> tests and implementation log.

**Acceptance criteria:** attendance is accurate per course offering,
auditable and restricted to authorized staff.

------------------------------------------------------------------------

# Prompt 9 --- Learning management system and downloadable resources

**Objective:** Implement course content, lessons, learning progress and
assignments.

> Implement the Learning domain. Preserve the hierarchy Programme →
> Courses → Lessons. Courses contain ordered learning modules; modules
> contain ordered lessons. Lessons support text, video, PDF/document,
> presentation and external-link content. Learning resources support
> secure downloadable files with file type/size validation and
> configurable download permissions.
>
> Online-first is the v1 model. Students may download permitted
> materials for offline study, but do not build full offline
> synchronization or an offline mobile application in this release. Use
> private storage or controlled object-storage links. For large video,
> prefer a suitable external video/object-storage provider rather than
> serving large files from the application VPS.
>
> Enforce lesson access through `student_course_enrolments`. A student
> must not view lessons for a course offering they are not enrolled in.
> Track lesson progress by the student-course enrolment and lesson, with
> a unique constraint. Avoid global user-only progress that mixes
> different enrolments.
>
> Implement assignments attached to course offerings, instructions, due
> dates, submissions, late-submission rules, instructor feedback and
> grades. Protect submissions and feedback from unauthorized access. Add
> live-class schedule and meeting URL support, but do not claim to host
> video conferencing unless integrated with a real provider.
>
> Build instructor content management and student learning views with
> progress indicators, lesson navigation, downloads and assignment
> status.
>
> **Tests required:** lesson ordering; publish/unpublish; enrolment
> access; private resource access; upload validation; progress
> uniqueness; assignment deadline rules; duplicate submission behavior;
> instructor-only grading; student data isolation; file authorization.
>
> Update LMS docs, storage/deployment guidance, testing and
> implementation log.

**Acceptance criteria:** authorized students can learn and submit work;
course content and files are protected; progress is scoped to the
correct enrolment.

------------------------------------------------------------------------

# Prompt 10 --- Continuous assessment, examination/CBT and result processing

**Objective:** Implement assessment configuration, exams, grading and
controlled result publication.

> Implement Assessments domain. Support multiple continuous-assessment
> components and final examinations. Assessment weights must be
> configurable and total 100% for the course result calculation. Do not
> hardcode a single CA/exam split. Store raw scores, maximum scores and
> weights so calculations can be reproduced.
>
> Implement question bank/exam structures with suitable question types,
> options, marks, duration, permitted exam window, attempts and
> randomized selection/order where appropriate. Ensure correct answers
> are never exposed to student-facing responses before the attempt is
> closed. Validate exam access against course enrolment, schedule and
> attempt rules.
>
> Implement examination attempts and student answers with
> transaction-safe submission. Handle timeout, refresh, duplicate submit
> and interrupted-session behavior deliberately. Document the v1 policy
> for resuming or closing an interrupted attempt.
>
> Support automatic grading for objective questions and manual grading
> for subjective answers. Implement result calculation using configured
> weights and grading scales. Prefer linking `course_results` to
> `student_course_enrolments` so result ownership and course access
> remain consistent.
>
> Result workflow: Draft → Submitted for Approval → Approved →
> Published. Instructors may submit results for approval but cannot
> publish their own unapproved results unless an explicit permission and
> separation-of-duties policy allows it. Corrections after
> approval/publication must create an audit trail and require authorized
> reason/approval.
>
> **Tests required:** score boundaries; weight total validation;
> multiple CA components; objective grading; manual grading; attempt
> limits; exam window; timeout; duplicate submission; answer privacy;
> result calculation; grading-scale boundaries; approval separation;
> publication access; correction audit history.
>
> Update assessment, exam, result and workflow documentation. Record
> known CBT limitations and future extension points.

**Acceptance criteria:** assessment calculations are reproducible, exams
enforce access rules, and results cannot bypass approval.

------------------------------------------------------------------------

# Prompt 11 --- Certificates, communication, dashboards and reporting

**Objective:** Complete learner lifecycle outputs and operational
visibility.

> Implement Certificates, Communication and Reporting domains.
>
> Certificates: create configurable templates, issue certificates only
> after an eligibility service confirms all mandatory courses completed,
> examinations passed, required assignments/practical components
> satisfied, configured attendance minimum met (if configured),
> financial obligations cleared or formally waived, and authorized
> approval granted. Generate a unique certificate number and PDF. Add
> QR/public verification using a non-guessable verification token.
> Support revoked and reissued certificates; revoked certificates must
> fail verification. Do not expose unnecessary student personal
> information on the public verification page.
>
> Communication: announcements by audience, in-app notifications, queued
> email notifications and an extensible SMS provider interface.
> Notification delivery failures must be retryable and must not
> invalidate the underlying admission, payment or result transaction.
> Record communication status without storing unnecessary sensitive
> message content.
>
> Reporting: build role-appropriate dashboards and reports for
> admissions, enrolment, programme/course participation, attendance,
> finance, payments, outstanding balances, assessments, results,
> certificates and learning progress. Ensure reports use authorized
> scopes and do not leak another student's data. Use pagination, filters
> and efficient aggregate queries; avoid N+1 queries.
>
> Add exports only with authorization, validation and safe handling of
> CSV formula injection and sensitive data. Document report definitions
> and calculation rules so totals reconcile with source records.
>
> **Tests required:** certificate eligibility pass/fail cases; duplicate
> certificate prevention; QR verification; revoked/reissued certificate
> behavior; notification retry; audience scoping; report totals; access
> control; export safety; query performance checks for representative
> datasets.
>
> Update certificates, communication, reporting, security, testing and
> implementation-log docs.

**Acceptance criteria:** certificates are verifiable and revocable;
notifications are retryable; dashboards reconcile with source data and
enforce permissions.

------------------------------------------------------------------------

# Prompt 12 --- End-to-end integration, UX refinement and full regression

**Objective:** Validate the complete academy lifecycle and improve
production usability.

> Perform an end-to-end integration review across all implemented
> domains. Do not add unrelated features. Trace and test these complete
> workflows:
>
> 1.  Public visitor views programme → submits application → admissions
>     reviews → approves → student account and enrolment are created.
> 2.  Student enrols in course offerings → accesses
>     physical/online/hybrid course information → views lessons →
>     downloads allowed materials → submits assignment.
> 3.  Instructor records attendance → grades assignments and CA →
>     submits results → authorized officer approves → results are
>     published.
> 4.  Student receives invoice → initiates gateway payment → verified
>     callback records payment → allocation updates invoice balance →
>     receipt is available.
> 5.  Eligible student completes programme → certificate approval →
>     certificate issue → public verification → revocation invalidates
>     verification.
> 6.  Admin reviews dashboards and exports reports with correct role
>     permissions.
>
> Check all cross-domain events, transaction boundaries, after-commit
> dispatch, idempotency, retry behavior, foreign keys and deletion
> rules. Review all routes, policies and Livewire actions for missing
> authorization.
>
> Improve usability: responsive pages, accessible labels, keyboard
> navigation, validation messages, confirmation dialogs,
> empty/loading/error states, pagination, search, filters and consistent
> navigation. Test common desktop and mobile widths.
>
> Run the complete automated suite, frontend production build,
> formatter, static analysis and dependency checks available in the
> repository. Fix root causes rather than suppressing errors. Add
> regression tests for every bug fixed.
>
> Review query performance and add appropriate eager loading/indexes
> based on evidence. Do not add speculative caching that risks stale
> financial or academic data.
>
> Update `docs/WORKFLOWS.md`, `docs/TESTING.md`, module docs,
> `docs/IMPLEMENTATION_LOG.md` and `README.md` with verified results.
>
> **Acceptance criteria:** the six workflows pass end-to-end; no known
> authorization bypass remains; all automated checks are recorded;
> remaining limitations are explicitly listed.

------------------------------------------------------------------------

# Prompt 13 --- Production hardening, deployment, backup/restore and go-live readiness

**Objective:** Prepare the application for a controlled production
launch and provide evidence of readiness.

> Act as the senior application security, QA, DevOps and release
> engineer for KernelBridge Academy Portal. Conduct a
> production-readiness review of the actual repository and deployment
> configuration. Do not merely write a checklist: implement safe fixes
> where authorized, run the checks that can be run, and clearly separate
> verified results from items requiring production credentials or
> infrastructure.
>
> **Security review** - Review authentication, authorization, policies,
> Livewire actions, IDOR risks, mass assignment, validation, CSRF, XSS,
> SQL injection, file upload/download handling, session/cookie settings,
> rate limits and password reset flows. - Verify secrets are absent from
> Git history/current tracked files and `.env` is excluded. Use
> least-privilege production credentials. - Require HTTPS, secure
> cookies, appropriate security headers and production debug disabled. -
> Review dependency vulnerabilities using available Composer/npm audit
> tools. Explain and resolve high-risk findings where possible. - Review
> privacy and data handling against the Nigeria Data Protection Act and
> the academy's actual obligations. Do not claim legal compliance
> certification.
>
> **Reliability and data integrity** - Verify migrations on a clean test
> database and an upgrade path from the current schema. - Review foreign
> keys, unique constraints, transactions, concurrency and idempotency
> for payments, enrolment conversion, exam submission and certificate
> issuance. - Ensure queue workers retry safely and failed jobs can be
> monitored/replayed. - Ensure scheduler tasks are registered and safe
> to run more than once. - Add or verify health/readiness checks for
> application, database, cache/queue dependencies and storage as
> appropriate.
>
> **Performance** - Profile representative dashboard/report queries and
> identify N+1 issues. - Review indexes, pagination, large file
> handling, queue usage, caching and PHP OPcache configuration. - Run
> load tests if a suitable environment/tool exists. State test data,
> concurrency, duration and observed results. Never invent capacity
> claims.
>
> **Backup and recovery** - Document automated database and file
> backups, encryption, off-site retention, access controls and
> monitoring. - Create and test a restore procedure in a non-production
> environment. Record evidence, restore duration and any data-loss
> window assumptions. - Define backup retention and recovery objectives
> with explicit assumptions; do not invent that backups are working
> until verified.
>
> **Deployment** - Document Ubuntu LTS, Nginx, supported PHP extensions,
> PHP-FPM, MySQL, queue worker, scheduler, storage permissions, TLS,
> firewall, log rotation and monitoring. - Provide safe deployment
> steps: maintenance mode where appropriate, backup, release artifact,
> dependency install, migration, cache rebuild, queue restart and health
> verification. - Include rollback guidance, migration compatibility
> warnings and post-deployment smoke tests. - Use environment variables
> and secret management; do not place real credentials in docs.
>
> **Go-live gates** - All critical automated tests pass. - No unresolved
> critical/high security issue without an explicitly approved
> mitigation. - Payment gateway sandbox verification is documented; live
> credentials and provider-side checks remain deployment tasks if
> unavailable. - Backup and restore are tested. - Production environment
> variables and TLS are verified. - Queue, scheduler, email, storage and
> monitoring are verified. - Admin and staff training, support contacts,
> incident handling and data-retention processes are documented.
>
> Create/update `docs/PRODUCTION_READINESS.md`, `docs/DEPLOYMENT.md`,
> `docs/BACKUP_AND_RECOVERY.md`, `docs/SECURITY.md`, `docs/TESTING.md`,
> `docs/OPERATIONS.md`, `docs/RELEASE_NOTES.md` and
> `docs/IMPLEMENTATION_LOG.md`.
>
> Produce a final go-live report with statuses **Verified**, **Not
> verified**, **Blocked** or **Not applicable** for each gate,
> evidence/command output references, owner/action for unresolved items
> and a clear recommendation: Go, Conditional Go or No-Go. Do not label
> the system production-ready if critical gates remain unverified.

**Acceptance criteria:** production deployment is reproducible; security
and recovery checks have evidence; unresolved risks are visible; go-live
recommendation is honest.

------------------------------------------------------------------------

# Prompt 14 --- Optional post-launch stabilization and SaaS-readiness assessment

**Objective:** Stabilize the first academy deployment and identify what
is required before serving multiple academies.

> After the first production release, review real operational feedback,
> error logs, support issues, performance measurements and user
> feedback. Do not access or expose personal student data unnecessarily.
>
> Prioritize defects by severity and impact. Add regression tests for
> every production defect. Review payment reconciliation, admission
> conversion, enrolment integrity, result approval, certificate
> verification, backups, queue failures and support workflows.
>
> Do not introduce multi-tenancy automatically. Produce a separate
> architecture assessment for a future SaaS edition covering tenant
> isolation, tenant-aware authorization, database strategy, per-academy
> branding/domains, billing/subscriptions, data export/deletion, tenant
> provisioning, migration strategy and operational support. Identify
> which current boundaries make that transition easier and which changes
> would be required.
>
> Update release notes, operations runbooks, known issues, roadmap and
> implementation log. Recommend the next release based on observed
> evidence, not speculation.

**Acceptance criteria:** post-launch issues are tracked and
regression-tested; SaaS conversion is assessed separately without
destabilizing the single-academy product.

------------------------------------------------------------------------

# Required documentation structure

Maintain this documentation set throughout implementation. Create files
at the relevant stage; do not wait until the end to write all
documentation.

``` text
docs/
├── PRD.md
├── SRS.md
├── ARCHITECTURE.md
├── DATABASE.md
├── DATABASE-DICTIONARY.md
├── ERD.md
├── MODULES.md
├── PERMISSIONS.md
├── WORKFLOWS.md
├── DECISIONS.md
├── TESTING.md
├── SECURITY.md
├── DEPLOYMENT.md
├── BACKUP_AND_RECOVERY.md
├── OPERATIONS.md
├── PRODUCTION_READINESS.md
├── RELEASE_NOTES.md
├── ROADMAP.md
└── IMPLEMENTATION_LOG.md
```

## Mandatory implementation-log template

Every prompt/stage must append an entry to `docs/IMPLEMENTATION_LOG.md`
using this structure:

``` markdown
## Stage NN — [Stage name]

- Date:
- Agent/tool:
- Git branch and commit:
- Objective:
- Scope completed:
- Scope deferred:
- Key files created/changed:
- Database migrations/schema changes:
- Routes/permissions/events/jobs added:
- Tests added:
- Commands executed:
- Test/build/static-analysis results:
- Manual verification performed:
- Security/privacy considerations:
- Documentation updated:
- Known defects and limitations:
- Risks and dependencies:
- Decision records added:
- Next stage:
- Completion status: Complete / Partial / Blocked
```

Never write "passed" without recording the exact command and observed
result. If a test cannot be run, write **Not run** and explain why.

## Definition of done for every feature

A feature is not complete until all applicable items are satisfied:

-   [ ] Acceptance criteria are met.
-   [ ] Database constraints and indexes are present where required.
-   [ ] Input validation and clear error handling are implemented.
-   [ ] Authorization is enforced server-side.
-   [ ] Unit and feature tests cover success, failure, boundaries and
    permissions.
-   [ ] Integration tests cover relevant events, jobs and external
    services.
-   [ ] UI is responsive and accessible.
-   [ ] Audit history exists for sensitive changes.
-   [ ] Logs do not expose secrets or unnecessary personal data.
-   [ ] Documentation and implementation log are updated.
-   [ ] Formatting, static analysis, tests and build checks have been
    run.
-   [ ] Git diff has been reviewed and no unrelated changes are
    included.

## Suggested execution order

  ------------------------------------------------------------------------
  Release                                    Prompts Deliverable
  --------------------- ---------------------------- ---------------------
  Foundation                                    1--2 Requirements,
                                                     architecture,
                                                     application shell

  Access and setup                              3--4 Authentication,
                                                     permissions, academy
                                                     configuration

  Core administration                           5--6 Admissions, students,
                                                     programmes and
                                                     enrolment

  Operations                                    7--8 Finance and
                                                     attendance

  Learning                                         9 LMS and assignments

  Assessment                                      10 CA, examinations and
                                                     results

  Completion                                      11 Certificates,
                                                     communication and
                                                     reports

  Quality                                         12 End-to-end
                                                     integration and
                                                     regression

  Go-live                                         13 Production hardening
                                                     and deployment

  Post-launch                                     14 Stabilization and
                                                     future SaaS
                                                     assessment
  ------------------------------------------------------------------------

## Final instruction to the agent

Work on one prompt at a time. Do not skip ahead because a later module
appears easy. If a dependency is missing, identify it and resolve it in
the appropriate earlier stage. At the end of every stage, stop and
provide the stage report. Wait for the user to review/approve the next
stage unless the user has explicitly instructed you to execute the
entire sequence autonomously.

The goal is not merely to produce working screens. The goal is a secure,
maintainable, testable, documented and operationally supportable academy
platform whose production-readiness claims are backed by evidence.
