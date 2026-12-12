# Database

## Academy Configuration

- `academy_profiles`: one configurable academy identity/branding record.
- `academic_sessions`: academic periods with unique codes and one current flag.
- `departments`: configurable departments with unique codes and active/archive state.
- `classrooms`: rooms with capacity, location and active/archive state.
- `grading_scales`: named scoring scales with a minimum/maximum range.
- `grading_scale_items`: bands owned by a grading scale, with grade, range,
  remark and sort order.

## Admissions and students

- `admission_programmes`: stage-5 catalogue/configuration baseline for
  programme applications; later expanded in Prompt 6.
- `applicant_profiles`: applicant identity and contact details.
- `applications`: applicant-to-programme/session record with workflow status
  and unique applicant/programme/session constraint.
- `application_documents`: private application file metadata.
- `application_status_histories`: append-only status transitions.
- `students`: approved applicant conversion, linked to one user and application.
- `student_guardians`: student guardian records.
- `student_enrolments`: one programme/session enrolment per student.

## Academic structure

- `courses`: reusable course catalogue.
- `programme_courses`: course mapping, sequence and mandatory status.
- `academic_batches`: programme/session cohorts with capacity.
- `course_offerings`: course delivered to a batch in physical, online or hybrid mode.
- `course_schedules`: recurring classroom/meeting schedule with weekday/time.
- `student_course_enrolments`: bridge between programme enrolment and offering.

The course bridge is unique on
`(student_enrolment_id, course_offering_id)`. Courses, offerings and enrolments
use restrict deletion rules for historical safety.

## Attendance

- `attendance_sessions`: class session owned by a course offering.
- `attendance_records`: one Present/Absent/Late/Excused record per
  student-course enrolment and attendance session.
- `attendance_corrections`: append-only correction history with actor and reason.

Attendance records are unique by
`(attendance_session_id, student_course_enrolment_id)` and do not use a global
student ID.

Deletion is archival-oriented. Grading scale items are restricted from scale
deletion. Historical results will preserve the applied scale or its data.

## Finance

- `fee_structures` and `fee_items`: configurable fees by programme/session.
- `invoices` and `invoice_items`: generated balances using `DECIMAL(15,2)`.
- `payments`: provider, gateway reference, idempotency key and state.
- `payment_allocations`: authoritative payment-to-invoice relationship.
- `discounts`: approved invoice reductions.
- `refunds`: approved refund records and state.
- `expense_records`: operating expense records.

Invoice totals, paid amounts and balances are recalculated by
`InvoiceCalculator` using `Brick\Math\BigDecimal`. Payments never retain a
redundant invoice foreign key.

## Learning management

- `course_modules`: ordered modules owned by courses.
- `lesson_contents`: text, video, PDF/document, presentation or external-link lessons.
- `learning_resources`: private file metadata for downloadable lesson resources.
- `lesson_progress`: progress scoped to student-course enrolment and lesson.
- `assignments`: offering-owned work with deadlines and late-policy.
- `assignment_submissions`: student work scoped to enrolment and assignment.
- `assignment_feedback`: instructor-only feedback and grades.

Progress and submissions have database unique constraints for each
enrolment/lesson or enrolment/assignment pair.

## Assessments

- `assessment_components`: configurable weighted course components.
- `exam_definitions`, `exam_questions`, `exam_options`: CBT structure.
- `exam_attempts`, `exam_answers`: student attempt and response records.
- `course_results`: reproducible result, applied grade and workflow state.
- `result_corrections`: append-only score/status correction audit.
