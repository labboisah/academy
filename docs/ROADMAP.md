# Roadmap

1. Repository and requirements foundation.
2. Application shell, routes, layouts and observability.
3. Identity, authentication, RBAC and audit trail.
4. Academy configuration and academic calendar.
5. Admissions and student registration.
6. Programmes, courses, batches, offerings and enrolment bridge.
7. Finance and payment integrations.
8. Attendance.
9. Learning management.
10. Assessments and results.
11. Certificates, communication and reporting.
12. Full end-to-end integration and regression.
13. Production hardening and release readiness.
14. Optional post-launch stabilization and SaaS assessment.

## Current delivery position

- Prompts 1-13 are implemented and staged; Prompt 13's readiness report
  recommends **No-Go** until named production gates are verified.
- Prompt 14's repository audit and future-SaaS assessment are documented.
  The post-launch stabilization portion is **Blocked** because no first
  production release, production feedback, support cases, or telemetry was
  available. No tenant code was introduced.

## Next recommended work

1. Close the production release blockers in `PRODUCTION_READINESS.md` and run
   an approved, monitored single-academy pilot.
2. Use real, privacy-safe operational evidence to prioritize fixes and add a
   regression test for every verified production defect.
3. Reassess SaaS scope only after academy demand, tenant isolation
   requirements, data residency, support capacity, and recovery needs are
   documented in `SAAS_READINESS.md`.
