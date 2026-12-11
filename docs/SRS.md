# Software Requirements

## Functional

The system shall support authenticated role/permission access, public
applications, admissions approval, student conversion, academic structures,
course enrolments, finance, attendance, LMS resources, assessments,
certificates, communications and reporting.

## Non-functional

- Laravel conventions and a modular monolith.
- Responsive, keyboard-accessible Tailwind/Flux UI.
- MySQL-compatible schema with foreign keys and unique constraints.
- Transactions around enrolment, payment, exam and certificate operations.
- Queued retryable notifications and callbacks.
- Private storage for admissions documents and learning submissions.
- Structured, secret-safe logs.
- Automated feature and authorization tests.

## Initial quality gates

Composer validation, Laravel tests, Pint formatting, npm production build,
dependency audit and Git diff review.
