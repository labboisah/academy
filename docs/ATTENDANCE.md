# Attendance Workflows

Attendance sessions are created for a course offering and may represent
physical or online delivery. Online presence is manually marked in v1; no
automated presence detection is claimed.

Authorized instructors or attendance officers mark each active
`student_course_enrolments` record as Present, Absent, Late or Excused.
The offering must match the attendance session offering.

Duplicate marking is rejected by a database unique constraint and domain check.
Corrections require `attendance.correct`, a reason and a recorded
from/to status pair.

The course percentage counts Present and Late as present in the v1 policy.
Absence and Excused attendance do not count as present. Session registers,
student histories and exports are authorized from the role-appropriate report
surface.
