# Academic ERD

```mermaid
erDiagram
    ADMISSION_PROGRAMME ||--o{ PROGRAMME_COURSE : maps
    COURSE ||--o{ PROGRAMME_COURSE : appears_in
    ADMISSION_PROGRAMME ||--o{ ACADEMIC_BATCH : has
    ACADEMIC_SESSION ||--o{ ACADEMIC_BATCH : contains
    ACADEMIC_BATCH ||--o{ COURSE_OFFERING : delivers
    COURSE ||--o{ COURSE_OFFERING : is_delivered_as
    USER ||--o{ COURSE_OFFERING : instructs
    COURSE_OFFERING ||--o{ COURSE_SCHEDULE : has
    CLASSROOM ||--o{ COURSE_SCHEDULE : hosts
    STUDENT_ENROLMENT ||--o{ STUDENT_COURSE_ENROLMENT : links
    COURSE_OFFERING ||--o{ STUDENT_COURSE_ENROLMENT : receives
```
