# Architecture

## Modular monolith

The application remains one Laravel deployment and database.

Domain folders:
`app/Domain/{Identity,Admissions,Students,Academics,Learning,Assessments,
Attendance,Finance,Certificates,Communication,Reporting}/`

Livewire namespaces:
`app/Livewire/{Admin,Instructor,Student,Public}/`

## Request flow

Routes -> middleware/policies -> Livewire/controller actions -> domain
Actions/Services -> Eloquent models/events -> database/storage/providers.

## Cross-domain conventions

- Business rules live in domain services/actions.
- Policies and permissions authorize protected operations.
- Database-sensitive workflows use transactions.
- Cross-domain events dispatch after commit.
- External callbacks use provider verification and idempotency keys.
- Money is stored and calculated as decimal values.

## Deployment topology

Nginx, PHP-FPM, MySQL, queue worker, scheduler and private/S3-compatible
storage. Local development may use SQLite, but production uses MySQL.
