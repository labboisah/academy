# Reporting

## Scope and filters

Dashboard sections are shown only when the viewer has the corresponding
permission: `admissions.view`, `students.view`, `attendance.view`,
`finance.reports.view`, `academics.results.view`, `certificates.view`, or
`learning.reports.view`. Student dashboards are always limited to that
student's own programme enrolments. Instructor course-level counts,
attendance, results, learning metrics, enrolment register, and export are
limited to offerings assigned to that instructor. Finance reports expose
aggregates only and require `finance.reports.view`.

Administrative reports accept programme, academic-session, and date-range
filters. Date ranges apply to application submission dates for admissions and
programme-enrolment creation dates for enrolment, finance, results,
certificates, and learning reports. Attendance date filters use the attendance
session date. Invalid dates and reversed ranges are rejected.

The enrolment register is paginated at 20 rows per page. Its CSV export is
authorized, chunks records in batches of 200, and includes learner name,
student number, programme, session, enrolment status, and enrolment date only.
It omits finance and other sensitive report data. Spreadsheet formula-leading
values are prefixed with an apostrophe before CSV quoting.

## Metric definitions

| Section | Definition |
|---|---|
| Admissions | Application counts grouped by current application status. |
| Enrolments | Active and total programme enrolments; programme count; course-enrolment participation count. Instructor values count only assigned course participation. |
| Attendance | Attendance-record counts grouped by status; student attendance percentage is `Present` plus `Late` records divided by all records. |
| Finance | Sum of invoice totals, paid amounts, and balances; count of successful payments. Monetary values remain decimal strings and are not exposed in enrolment CSV. |
| Assessments | Count of published course results and average `raw_score / maximum_score * 100`, rounded to two decimal places. |
| Certificates | Certificate counts grouped by status; student dashboard counts issued certificates belonging to that student. |
| Learning | Completed lesson-progress records and graded assignment-feedback records. Student values are limited to that student's course enrolments. |

The dashboard uses SQL aggregates for totals and eager loading for the
paginated register; it does not load complete finance or assessment records
for display.
