# Product Requirements

## Goal

KernelBridge Academy Portal manages admissions, learning, assessment,
attendance, finance, certificates and reporting for one academy.

## Users

Public applicants and visitors, students, instructors, admissions and
administrative staff.

## Product scope

- Public programme catalogue and applications.
- Admissions-to-student workflow.
- Programme, course, lesson, batch and offering management.
- Physical, online and hybrid delivery.
- Enrolment, attendance and downloadable learning resources.
- Assignments, assessments, examinations and result publication.
- Invoices, payments, receipts and reconciliation.
- Certificate eligibility, issuance, verification and revocation.
- Role-appropriate dashboards and exports.

## Approved baseline

- Single academy and single application/database.
- One programme enrolment per student, bridged to multiple course offerings.
- Configurable programmes, durations and fees.
- Initial programmes listed in `README.md`.
- Nigeria timezone and NGN currency defaults.

## Exclusions for v1

- Multi-tenancy.
- Full offline mobile synchronization.
- Unverified automated online-presence detection.
- Claims of hosting or integrating video conferencing without a provider.

## Acceptance

Protected actions require server-side authorization, financial calculations
use decimal values, payment callbacks are verified and idempotent, and data
isolation is enforced for students and staff.
