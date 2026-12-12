# Workflows

## Admissions

1. A visitor selects an active programme and academic session.
2. The application is validated and stored with a unique reference.
3. Private supporting documents are stored on the `private` disk.
4. The application enters `Submitted` status.
5. An authorized admissions user moves it to `Under Review`.
6. An authorized admissions user records `Approved` or `Rejected`.
7. Approval conversion links or creates one user, creates one student record
   and creates one programme/session enrolment inside a transaction.
8. Re-running conversion returns the existing student and creates no duplicate.

Status transitions require reasons for approval/rejection. Applicant
documents require `admissions.documents.download` and are never publicly
linked. Public submissions reject duplicate applicant emails without changing
an existing profile or returning an existing application's reference. Public
application status lookup is rate-limited.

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

## Certificates and reporting

Certificate issuance checks published results, required exam and assignment
grades, optional attendance thresholds, and outstanding invoice balances
according to the selected template. Authorized waivers can clear financial
eligibility; public verification uses a token hash and reveals only limited
learner details.

Dashboard sections and exports are permission-scoped. Student metrics are
restricted to that student, instructor course metrics to assigned offerings,
and finance reporting to aggregate totals. CSV exports exclude finance data.
