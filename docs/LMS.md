# Learning Management

## Course hierarchy

Courses contain ordered modules. Modules contain ordered lessons. Lessons
support text, video, PDF/document, presentation and external-link content.

## Access

Lesson and resource access is resolved through `student_course_enrolments`.
A student must belong to an active course enrolment for the course offering
containing the lesson. Private resources are stored outside public URLs.

## Downloads

V1 supports private downloadable materials for permitted resources.
Uploads validate PDF/document/image type and size at the application boundary.
Large video should use suitable external object/video storage.

## Progress

Progress is unique by `(student_course_enrolment_id, lesson_content_id)`.
It is never stored as a global user/lesson pair.

## Assignments

Assignments belong to course offerings and may optionally belong to lessons.
Submissions are unique by `(assignment_id, student_course_enrolment_id)`.
Late submissions are rejected unless the assignment explicitly allows them.
Instructor feedback and grading require instructor-only authorization.
