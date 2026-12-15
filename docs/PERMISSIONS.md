# Roles and Permissions

## Roles

- Super Admin
- Academy Admin
- Admissions Officer
- Registrar
- Finance Officer
- Instructor
- Student
- Support Officer

## Baseline permissions

| Permission | Purpose |
|---|---|
| `students.view` / `students.manage` | Student records |
| `admissions.view` / `admissions.approve` / `admissions.reject` | Admissions workflow |
| `finance.payments.record` | View all payment records and record manual payments |
| `finance.invoices.manage` | View all invoices, create service invoices for active enrolments, and void eligible unpaid invoices |
| `finance.refunds.approve` | Approve refunds |
| `academics.results.approve` | Approve academic results |
| `certificates.issue` | Issue certificates |
| `users.manage` | Account lifecycle and facilitator account creation |
| `permissions.manage` | Permission administration |
| `audit.view` | Read append-only audit history |
| `academics.configuration.manage` | Manage academy profile, sessions, departments, classrooms and grading scales |
| `admissions.documents.download` | Download private applicant documents |
| `admissions.configure` | Configure programme families and application fees |
| `academics.structure.manage` | Manage programmes, courses, modules, batches, offerings, schedules and assessments |
| `attendance.manage` | Manage attendance operations |
| `attendance.mark` | Mark instructor attendance |
| `attendance.correct` | Correct attendance with audit history |
| `attendance.view` | View attendance registers and histories |
| `learning.manage` | Manage course modules, lessons and learning content |
| `learning.view` | View authorized learning content |
| `learning.assignments.grade` | Grade assignment submissions |
| `academics.results.submit` | Submit course results for approval |
| `academics.results.approve` | Approve course results |
| `academics.results.publish` | Publish approved course results |
| `academics.results.view` | View authorized published-result summaries |
| `certificates.view` | View certificate registers and download certificates within authorized scope |
| `certificates.issue` | Issue eligible certificates |
| `certificates.manage` | Manage templates, financial waivers, and revocations |
| `communication.announcements.manage` | Publish announcements and retry failed email deliveries |
| `finance.reports.view` | View aggregate finance and payment reports |
| `learning.reports.view` | View authorized learning and assignment aggregates |

## Account lifecycle

Accounts are `active` or `suspended`. Suspension invalidates protected access
through the active-account middleware and an account cannot suspend itself.
Only a Super Admin or an actor with `users.manage` may change account status,
and only a Super Admin may manage a Super Admin account.

## Audit

Sensitive account and configuration operations should use `RecordActivity`.
Entries retain actor, action, subject, timestamp and safe JSON metadata.
