# Workflows

## Admissions

1. A candidate creates an account or signs in. New accounts receive an email
   verification link and provide a valid phone number for SMS contact. They
   must verify before accessing admissions, invoices, or guardian application
   management. Verified candidates then select an active programme family,
   programme, and academic session.
2. The system creates an account-owned application draft and snapshots the
   programme family's configured application fee and currency.
3. The candidate pays through Flutterwave. The application form remains locked
   until server-side transaction verification confirms the exact reference,
   amount, and currency.
4. The candidate completes the personal, contact, education,
   experience/interests/outcomes, skills selection when required, document, guardian, and
   consent sections. Drafts can be saved and resumed.
5. General Skills programmes use the tuition amount configured on the
   programme. Specific Skills programmes allow all active programme skills or
   a custom selection; selected skill fees are summed using decimal amounts
   and snapshotted when the application is submitted. Each selected skill's
   training duration is configured in weeks; the selected durations are summed
   and snapshotted on the application. Submission is blocked until every
   selected skill has a configured duration. General Skills duration behavior
   is unchanged.
6. Required documents are kept on the `private` disk. Minor applicants must
   provide guardian details and guardian consent.
7. Submission records the candidate's consent and a unique application
   reference and automatically places it `Under Review`. The candidate can
   download an acknowledgement slip from their authenticated application
   page.
8. An authorized admissions user records `Approved` or `Rejected` with a
   reason.
9. Approval conversion links or creates one student record and creates one
   programme/session enrolment inside a transaction. Re-running conversion
   returns the existing student and creates no duplicate.

Status transitions require reasons for approval/rejection. Applicant
documents require `admissions.documents.download` and are never publicly
linked. Application status, forms, and acknowledgement downloads are
authenticated and scoped to the owning account. Family application fees must
be configured before checkout. General Skills tuition or the selected
Specific Skills fees must be configured before submission can complete. Specific Skills durations must
also be configured for each selected skill before submission.
Historical module selections remain available for previously submitted
applications.

When an application first transitions to `Approved`, the candidate receives
queued email and SMS notifications using the applicant profile's email and
phone, with the account phone as an SMS fallback. The notice identifies the
programme and duration and directs the candidate to the application status
page, where they can proceed to payment and download required admission
documents. Repeated or terminal approval transitions do not send another
approval notice.

## Account profile and notifications

Authenticated users can open Profile from the shared sidebar or account menu
to update their name, email, phone number, password, and profile photo.
Changing an email address requires the current password, clears the previous
verification state, and sends a new verification link. Profile photos are
stored privately and served only to the signed-in account; accounts without a
photo use initials from the first and last names in the navigation avatar.
The navigation bell counts that user's unread, delivered in-app notifications
and updates when an inbox item is marked as read.

## Academy administration

1. Configure the initial Super Admin name, email, and unique password through
   deployment environment variables, then run `php artisan db:seed`.
2. The administrator opens the permission-protected administration dashboard
   to access academy profile, academic structure, programme family pricing,
   admissions, results, audit, and reports.
3. Configure payment, mail, and other integration credentials in environment
   configuration or a secret manager; they are not stored in academy settings.

## Academic structure

1. Administrators create reusable courses and map each course to programmes
   with sequence and mandatory status.
2. Batches belong to one programme and academic session.
3. A course offering belongs to one batch, one course and optionally one
   instructor, with physical, online or hybrid delivery.
4. Students are linked through their existing programme/session enrolment
   to one or more course offerings.
5. Schedule conflicts compare instructor and classroom occupancy.
6. Physical schedules reject rooms whose capacity is below active offering
   enrolments.

Course bridge uniqueness prevents duplicate student/offering enrolments.

## Student learning and instructor delivery

1. A student can enrol in an active offering only when their active
   programme/session enrolment matches its batch.
2. The student learning hub shows their active course offerings, schedules,
   published lessons, resources and assignments.
3. Lesson/resource access and assignment submission are scoped to the
   student's own course enrolment. Assignment submissions are unique and
   instructor feedback is shown to that student.
4. Instructors manage learning content for assigned offerings, grade
   submissions with feedback, and record scores for active assessment
   components.
5. Course result submission uses the configured grading scale and requires
   an independent approver before publication.

## Attendance and results

Instructors can mark attendance only for offerings assigned to them unless
they have `attendance.manage`. A batch marking operation validates all
submitted records before writing them. Existing records are read-only in the
marking interface; authorized corrections require a reason and append to
attendance history.

Assessment scores are stored against the student's course enrolment and
component. Component weights must total 100% to calculate a course result.
Instructors submit results; a different authorized user approves, and an
authorized publisher publishes them. Corrections retain the prior status and
reason in result history.

## Invoice payment

1. A student views only invoices linked to their own programme enrolments.
2. Checkout recalculates the balance and starts or reuses a pending Paystack
   or Flutterwave payment.
3. The provider callback signature and server-side transaction are verified.
   The payment reference, amount and currency must match the initiated record.
4. A confirmed successful payment is allocated up to the remaining balance,
   and the student can view its receipt. The authenticated return page also
   verifies the transaction server-side; failed payments can be retried.

## Application-fee payment

1. The application fee is configured per programme family and copied to the
   application draft when it is created.
2. The candidate pays the fee through Flutterwave. Application payments are
   recorded separately from invoice allocations.
3. The webhook or authenticated return flow verifies the transaction with
   Flutterwave and checks the initiated reference, exact decimal amount, and
   currency before unlocking the form.
4. Duplicate notifications are idempotent. A failed or mismatched verification
   leaves the application locked for payment/reconciliation.

## Certificates and reporting

Certificate issuance checks published results, required exam and assignment
grades, optional attendance thresholds, and outstanding invoice balances
according to the selected template. Authorized waivers can clear financial
eligibility; public verification uses a token hash and reveals only limited
learner details.

Dashboard sections and exports are permission-scoped. Student metrics are
restricted to that student, instructor course metrics to assigned offerings,
and finance reporting to aggregate totals. CSV exports exclude finance data.

## Approved-application documents

After an application is approved, its owner can download the candidate
biodata, student/guardian consent, registration-payment evidence, and
admission letter from the application status page. Approval is sufficient;
student conversion is not required. The converted student account can also
download the documents, while unrelated accounts receive not-found responses.

The payment evidence aggregates non-void tuition (registration) invoices for
the matching student, programme, and academic session. If no such invoice has
been issued, the statement says that the registration balance has not yet been
assessed. The evidence is a one-page totals statement, and its editable wording
is limited to 500 characters. Public QR verification uses a one-time random
token stored only as a hash and does not expose candidate details.

Users with the admissions configuration permission can edit each document's
title and plain-text wording. Applicant data, finance totals, identity
branding, QR verification, and the PDF layout remain application-controlled.
