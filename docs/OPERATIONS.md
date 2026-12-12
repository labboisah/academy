# Operations

## Ownership required before launch

| Responsibility | Named owner/contact |
|---|---|
| Primary incident commander | To be assigned by academy leadership |
| Application on-call | To be assigned by engineering |
| Database and backup recovery | To be assigned by infrastructure |
| Privacy/data incident contact | To be assigned by academy leadership |
| Payment provider reconciliation | To be assigned by finance |
| AlignEx assessment integration | To be assigned by assessment/integration owner |
| User support and administrator training | To be assigned by academy leadership |

Do not publish the portal as production until these owners, escalation routes,
and response hours are approved and recorded in the academy's internal
directory.

## Health and release checks

- Liveness/readiness: request `/up` with `Accept: application/json`. `200`
  with `{"status":"up"}` means the Laravel process booted and the configured
  database, cache, queue connection, and default filesystem probes succeeded.
  `500`/`down` requires investigation. The check does not verify outbound
  email, payment providers, AlignEx, TLS, or backup recency.
- After release, follow [DEPLOYMENT.md](./DEPLOYMENT.md) smoke checks for login,
  permissions, private downloads, and provider/AlignEx sandbox workflows.
- Review application and Nginx/PHP-FPM logs through the approved log platform.
  Redact credentials, reset tokens, payment data, and student identifiers.

## Post-launch stabilization review

This review is **Blocked until the first production release**. No production
logs, support cases, user feedback, or performance measurements were available
for Prompt 14, and no student records were accessed.

After launch, at an academy-approved review cadence:

1. Review redacted error/exception summaries and support themes; avoid copying
   raw log lines or personal data into issue trackers.
2. Compare measured latency, error rate, queue age/failures, database health,
   storage errors, backup freshness, and restore-test results with approved
   service expectations. Do not infer capacity from the local development
   server.
3. Reconcile payment exceptions and refunds; audit application-to-student
   conversions, programme/course enrolment duplicates, result approval and
   corrections, certificate verification/revocation, failed mail deliveries,
   backup recovery, and support escalations.
4. Record only verified issues with severity, affected workflow, impact,
   redacted evidence, owner, mitigation, and follow-up date in the
   academy-approved tracker. Add a regression test for every production
   defect before closing it.
5. Update [KNOWN_ISSUES.md](./KNOWN_ISSUES.md), release notes, and the roadmap
   when findings are verified. Keep feature requests separate from incidents.

The support/ticket system and review owner have not yet been assigned; see
[KNOWN_ISSUES.md](./KNOWN_ISSUES.md).

## Queue operations

The database queue is the default. Run one or more supervised workers with a
timeout shorter than `retry_after` (currently 60 seconds versus 90 seconds).
Announcement email jobs retry up to five times with backoff and record a
bounded exception class on terminal failure.

```sh
php artisan queue:failed
php artisan queue:retry <failed-job-id>
php artisan queue:restart
```

Check the communications delivery state in the authorized communication
manager before replaying a message. Queue delivery is at-least-once: a process
failure after an email provider accepts a message but before the delivery row
is updated can result in a duplicate email. Contact the communications owner
before retries. Retrying all failed jobs requires incident-owner approval after
reviewing every affected job.

`php artisan schedule:list` currently reports no scheduled tasks. Do not claim
scheduled retries or scheduled backups are active; provision and monitor the
scheduler when a scheduled feature is introduced.

## Incident handling

1. Notify the named incident commander and record start time, affected service,
   and user impact without copying unnecessary personal data.
2. Preserve relevant application, web-server, queue, database, and provider
   logs with access restricted to responders. Do not disable signature checks
   or expose private files to restore service.
3. For suspected credential exposure, revoke/rotate the affected secret in
   its provider, update the secret manager, restart workers, and verify the
   integration. Do not put replacement secrets in tickets or Git.
4. For payment or exam-result discrepancies, stop manual replay, preserve
   provider/external references, and reconcile through the approved domain
   workflows.
5. For suspected personal-data exposure, involve the academy's privacy/legal
   contact promptly to assess notification and regulatory obligations under the
   Nigeria Data Protection Act and applicable rules. This runbook is not legal
   advice or a compliance certification.
6. Record decisions, recovery actions, and follow-up controls in the approved
   incident system. Avoid attaching database dumps or raw student records.

## Data retention and privacy operations

No approved retention schedule or named privacy owner was supplied. Before
launch, inventory the personal data collected, purpose and access roles;
approve retention/deletion periods; define handling of access/correction/
deletion requests and legal holds; review processors and cross-border storage;
and document breach assessment and escalation. Do not delete academic or
financial records until the academy approves its legal and operational
retention requirements.

## Staff readiness

Train administrators and support staff on account suspension, role assignment,
admissions privacy, payment reconciliation, result approval, certificate
revocation, failed email retries, private file handling, and incident
escalation. Training completion and support contacts remain **Blocked** until
the academy assigns owners.
