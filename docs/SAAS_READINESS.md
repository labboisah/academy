# Future SaaS architecture assessment

## Executive assessment

**Status: Not SaaS-ready; keep the current single-academy deployment.**

Prompt 13 still recommends **No-Go** for production launch. No production
academy has been launched in the available evidence, and there are no
production incidents, support cases, traffic measurements, or customer
interviews to use as SaaS requirements. This assessment is based on the
repository and must be revisited with actual academy requirements before any
multi-tenant implementation.

No tenant identifiers, tenant-resolution middleware, per-academy data
isolation, SaaS subscriptions, or tenant provisioning were added.

## Evidence from the current application

| Area | Current boundary | SaaS change required |
|---|---|---|
| Application shape | Modular monolith, one Laravel deployment and one database. Domain actions and Livewire UI are separated by area. | Keep domain modules, but define a tenant context that is resolved once per request/job and enforced at domain/data boundaries. |
| Academy identity | `academy_profiles` represents one academy; settings such as locale, currency, and branding are global. | Add a tenant registry and tenant-owned academy profile; resolve branding from a validated host/domain mapping. |
| Database ownership | Current domain records have no `tenant_id`/`academy_id` field or tenant-scoped foreign-key strategy. | Decide database isolation, backfill every tenant-owned record, scope reads/writes, and enforce tenant-consistent relationships and unique constraints. |
| Authorization | Spatie permission `teams` is disabled; roles and permissions are global. Existing role/permission checks are not a tenant boundary. | Make membership, roles, permissions, policies, and background operations tenant-aware. A package team ID alone would not protect unscoped Eloquent queries. |
| Identity | User email is globally unique; applications also prevent duplicate applicant email addresses. Users are not modeled as academy memberships. | Decide whether identity is global with explicit memberships or isolated per tenant; review account linking, invitation, recovery, and duplicate-email rules. |
| Finance | Finance is student invoicing/payments for one academy. Provider configuration is application-wide. | Keep SaaS subscription billing separate from academy tuition; define plans, entitlements, metering, tenant billing identity, provider account/reference scope, and suspension behavior. |
| Storage and exports | Private documents/PDFs use configured disks and application authorization; reports are role-scoped but not tenant-scoped. | Partition object keys or buckets, include tenant in access policies, backups and exports, and implement tenant export/deletion with retention/legal-hold controls. |
| Integrations | Payment and AlignEx settings/secrets are environment-wide. | Define tenant-specific credential storage/rotation, callback tenant resolution, organization mapping, and isolation tests. |
| Jobs, events, and cache | Jobs carry record IDs; global caches and permission cache have no tenant dimension. | Propagate immutable tenant context through queued work/events; scope cache and idempotency keys; reset context in long-lived workers. |
| Operations | One academy, one release, and one operational policy are assumed. | Add tenant-aware monitoring, quotas, audit/support tooling, provisioning, per-tenant backup/restore, and incident boundaries without logging unnecessary personal data. |

Repository search found no tenant or academy foreign-key columns in the
application models, migrations, or config. `AcademyProfile` is a plain
singleton-style record, and `config/permission.php` has `teams` disabled. These
are evidence of intentional single-academy scope, not defects in the current
product.

## Tenant isolation requirements before design approval

1. Define the tenant security principal and host/domain resolution; reject
   unknown or ambiguous hosts before loading tenant data.
2. Classify data as global reference data, tenant-owned data, or cross-tenant
   identity/membership. Establish ownership rules for every table and file.
3. Enforce tenant scope in queries, domain actions, Livewire actions, policies,
   exports, reports, callbacks, caches, events, and queue workers. Add
   cross-tenant negative tests for each protected workflow.
4. Add database constraints that prevent cross-tenant foreign-key references.
   Evaluate composite unique keys for tenant-owned natural keys instead of
   weakening current uniqueness without a migration plan.
5. Decide how users can belong to multiple academies and whether a shared
   identity may have different roles/status per academy.
6. Define provisioning, owner/admin bootstrap, domain verification, branding,
   plan entitlements, tenant suspension, data export/deletion, and support
   access with audit history.
7. Test backups, restoration, deletion, and data exports for a single tenant
   without affecting other tenants.

## Database strategy options

| Strategy | Advantages | Costs and risks |
|---|---|---|
| Shared database and schema with `tenant_id` | Lowest operational overhead; simplest pooled deployments and cross-tenant aggregate reporting. | Highest consequence of a missed tenant scope; every query, relationship, unique key, cache, job, and file path needs tenant isolation. |
| Database per tenant | Stronger database-level blast-radius and per-academy restore boundaries. | More connections and provisioning; migrations, monitoring, backups, tenant moves, global reporting, and support are more complex. |
| Hybrid (shared by default, dedicated database for selected tenants) | Allows isolation tiers for customers with specific requirements. | Requires both strategies, routing, migration tooling, and clear contract/operational rules. |

**Recommendation:** defer choosing a strategy. Decide only after validating
customer count/size, privacy and residency obligations, contractual isolation
requirements, recovery expectations, and the operations team's ability to
support each option. If those requirements are modest, compare a shared schema
with complete row ownership and constraints against database-per-tenant using
an explicit threat model. Do not treat query scopes or Spatie teams as a
complete isolation control.

## Migration and rollout outline

1. Approve a tenant model and threat model; map every current table, relation,
   unique constraint, file path, event, cache key, report, and integration to
   ownership.
2. Build an isolated prototype with cross-tenant authorization tests and a
   migration rehearsal. Do not add nullable tenant columns to production first
   and defer scoping.
3. Create and verify the founding academy tenant in a staging copy; backfill
   all existing records and files; validate row counts, foreign keys, unique
   constraints, exports, and access boundaries.
4. Use expand/contract migrations and a controlled maintenance/dual-read plan
   if required. Test rollback compatibility and tenant-level restore before
   release.
5. Pilot with a separate non-production academy, test isolation and operational
   procedures, and require security/privacy review before onboarding external
   academies.

## Decision and next evidence

The current release remains single-academy. First close the Prompt 13
production gates and run an approved academy pilot. Capture anonymized
operational metrics, support themes, and customer requirements. Reassess
whether SaaS is justified and select tenancy/database strategy only with that
evidence. See [KNOWN_ISSUES.md](./KNOWN_ISSUES.md) for current blockers.
