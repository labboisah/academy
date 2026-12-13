# KernelBridge Academy Portal

KernelBridge Academy Portal is a single-academy learning and administration
platform for hybrid physical and online education.

## Product baseline

- One Laravel application and one database.
- One configurable academy, with no multi-tenancy in v1.
- Hybrid delivery: physical, online and hybrid course offerings.
- Academic hierarchy: Programme -> Courses -> Lessons.
- One programme enrolment per student for the applicable programme/session,
  bridged to multiple course offerings.
- Continuous assessment and examinations.
- Initial programmes: Certificate in Computer Studies, Diploma in Computer
  Studies, Front-end Development, Back-end Development, Full Stack
  Development, IT + Web Development and Information Technology.

## Prerequisites

- PHP 8.3+
- Composer 2
- Node.js 22+ and npm
- MySQL 8+ for local/production use
- Nginx or PHP 8.3 development server

## Local setup

```powershell
Copy-Item .env.example .env
composer install
npm.cmd install
php artisan key:generate
php artisan migrate
php artisan db:seed
npm.cmd run dev
```

Before seeding, set `ACADEMY_ADMIN_EMAIL` and a unique
`ACADEMY_ADMIN_PASSWORD` of at least 8 characters in `.env`. The seeder
creates the initial Super Admin without resetting an existing account's
password.

For SQLite-only local development, keep `DB_CONNECTION=sqlite` and create
`database/database.sqlite` if needed. Production must use MySQL.

## Environment

Use `.env.example` as the placeholder reference. Configure academy locale,
timezone, currency, database, mail, queue, storage and payment credentials
only through environment variables. Never commit real secrets.

## Commands

```powershell
php artisan serve
php artisan test
vendor\bin\pint --test
npm.cmd run build
composer validate --strict
```

## Documentation

- [Product requirements](docs/PRD.md)
- [Architecture](docs/ARCHITECTURE.md)
- [Implementation roadmap](docs/ROADMAP.md)
- [Testing](docs/TESTING.md)
- [End-to-end workflows](docs/WORKFLOWS.md)
- [Finance workflows](docs/FINANCE.md)
- [Learning management](docs/LMS.md)
- [Attendance](docs/ATTENDANCE.md)
- [Assessments and results](docs/ASSESSMENTS.md)
- [Security](docs/SECURITY.md)
- [Production readiness](docs/PRODUCTION_READINESS.md)
- [Backup and recovery](docs/BACKUP_AND_RECOVERY.md)
- [Operations](docs/OPERATIONS.md)
- [Known issues](docs/KNOWN_ISSUES.md)
- [SaaS readiness assessment](docs/SAAS_READINESS.md)
- [Release notes](docs/RELEASE_NOTES.md)
- [Certificates](docs/CERTIFICATES.md)
- [Communication](docs/COMMUNICATION.md)
- [Reporting](docs/REPORTING.md)
- [Permissions](docs/PERMISSIONS.md)
- [Deployment](docs/DEPLOYMENT.md)