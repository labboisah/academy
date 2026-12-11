# Architecture and Product Decisions

| Decision | Rationale |
|---|---|
| One academy, one application and database | Matches v1 scope and avoids premature multi-tenancy. |
| Modular monolith | Keeps domain boundaries clear with a single deployment. |
| Programme -> Courses -> Lessons | Required academic hierarchy. |
| One programme enrolment plus course-offering bridge | Prevents duplicate student accounts and supports hybrid delivery. |
| Decimal money storage | Prevents floating-point financial errors. |
| Livewire 4 and Flux UI | Approved UI stack, subject to verified package versions. |
| Africa/Lagos and NGN defaults | Appropriate safe defaults for Nigeria. |
