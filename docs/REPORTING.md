# Reporting

## Scope and filters

The admin landing page displays only academic overview metrics: programmes,
courses, students, certificates, classrooms, facilitators, applications, and
admissions. The separate Reports page retains the full permission-scoped
reporting dashboard, including finance, attendance, assessments, learning,
filters, and the enrolment register.

Dashboard sections are shown only when the viewer has the corresponding
permission: `academics.structure.manage` for programme and course catalogues,
`academics.configuration.manage` for classrooms, `users.manage` for
facilitators, `admissions.view` for applications and admissions,
`students.view` for students and enrolments, `attendance.view`,
`finance.reports.view`, `academics.results.view`, `certificates.view`, or
`learning.reports.view`. Student dashboards are always limited to that
student's own programme enrolments. Instructor course-level counts,
attendance, results, learning metrics, student totals, enrolment register, and
export are limited to offerings assigned to that instructor. Finance reports
and payment counts expose aggregates only and require `finance.reports.view`.

Administrative reports accept programme, academic-session, and date-range
filters. Date ranges apply to application submission dates for applications,
admissions, and application-linked payment counts; programme-enrolment creation
dates apply to enrolment, finance, results, certificates, learning, and
enrolment-linked payment counts. Attendance date filters use the attendance
session date. Unfiltered payment counts include all payment records. Invalid
dates and reversed ranges are rejected.

The enrolment register is paginated at 20 rows per page. Its CSV export is
authorized, chunks records in batches of 200, and includes learner name,
student number, programme, session, enrolment status, and enrolment date only.
It omits finance and other sensitive report data. Spreadsheet formula-leading
values are prefixed with an apostrophe before CSV quoting.

## Metric definitions

| Section | Definition |
|---|---|
| Programmes and courses | Active and total catalogue entries. Course counts honor a selected programme filter. |
| Students | Active and total student records. Programme/session/date filters scope through their enrolments; instructor totals include only students in assigned offerings. |
| Applications | Counts grouped by current application status. |
| Admissions | Approved applications and the count converted to student records. |
| Enrolments | Active and total programme enrolments; course-enrolment participation count. Instructor values count only assigned course participation. |
| Classrooms and facilitators | Active and total classrooms, and active and total users with the Instructor role. |
| Attendance | Attendance-record counts grouped by status; student attendance percentage is `Present` plus `Late` records divided by all records. |
| Finance | Sum of invoice totals, paid amounts, and balances; count of successful payments. Payment dashboard metrics count payments by status. Monetary values remain decimal strings and are not exposed in enrolment CSV. |
| Assessments | Count of published course results and average `raw_score / maximum_score * 100`, rounded to two decimal places. |
| Certificates | Certificate counts grouped by status; student dashboard counts issued certificates belonging to that student. |
| Learning | Completed lesson-progress records and graded assignment-feedback records. Student values are limited to that student's course enrolments. |

The dashboard uses SQL aggregates for totals and eager loading for the
paginated register; it does not load complete finance or assessment records
for display.
