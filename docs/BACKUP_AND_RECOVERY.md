# Backup and recovery

## Current status

There is no production backup automation configured or verified in this
repository. The following is a deployment procedure, not evidence that
production backups exist. The only completed restore rehearsal used a
temporary, isolated SQLite database; it does not validate MySQL, off-site
storage, production files, or a production recovery objective.

## Proposed targets (approval required)

These are initial planning assumptions for a single-academy service, not
promises or observed capabilities:

| Item | Proposed target | Status |
|---|---|---|
| Database recovery point objective | At most 24 hours of data loss, with more frequent binary-log/PITR protection if the provider supports it | Not approved or verified |
| File recovery point objective | At most 24 hours; object versioning is preferred for private uploads and generated certificates | Not approved or verified |
| Recovery time objective | Restore core portal service within 8 hours | Not approved or tested on MySQL |
| Retention | Daily copies for 35 days, weekly copies for 12 weeks, monthly copies for 12 months | Not approved or configured |

Academy leadership, the database administrator, infrastructure owner, and
privacy owner must approve targets, retention, legal holds, and deletion
requirements before launch.

## Production backup design

1. Use managed MySQL backups with point-in-time recovery where available.
   Otherwise run a monitored `mysqldump` with `--single-transaction` against
   InnoDB tables and a least-privilege backup account.
2. Back up `storage/app/private` or the configured private object-store bucket,
   including application documents and generated certificate PDFs. Public
   assets may be rebuilt from the release artifact; keep user-uploaded data
   under the same backup policy as private files.
3. Encrypt backups before they leave the host using the organization's
   approved KMS or public-key encryption. Keep decryption keys outside the
   application host and backups.
4. Copy encrypted backups to a separate account/region with restricted
   identities, MFA, audit logs, and immutable retention where available.
   Do not rely on a backup stored only on the application server.
5. Monitor completion, age, size, encryption, and off-site transfer. Alert on
   a missed backup and test restoration regularly.
6. Coordinate database and file snapshots. For a consistent point-in-time
   restore, quiesce writes or use storage/database snapshot mechanisms with a
   documented consistency boundary.

Never put database passwords, encryption keys, or populated environment files
in the repository, shell history, or these documents. Production credentials
must come from the organization's secret manager.

## Backup outline for an Ubuntu host

Prefer provider-managed snapshots. If using a host-managed MySQL dump, use a
root-owned options file supplied by the secret manager with restrictive
permissions, and pipe directly into approved encryption. Example shape:

```sh
set -o pipefail
umask 077
backup_id="$(date -u +%Y%m%dT%H%M%SZ)"
mysqldump --defaults-extra-file=/etc/academy/backup.cnf \
  --single-transaction --quick --hex-blob --routines --triggers \
  --default-character-set=utf8mb4 academy \
  | age --recipients-file /etc/academy/backup-recipients.txt \
      > "/var/backups/academy/db-${backup_id}.sql.age"
```

The database name, recipients file, destination, and permissions are
environment-specific. Validate dump exit status and encryption before
off-site transfer. Back up private files with the same encryption and
retention controls, or configure object-store versioning and a separate
replicated backup policy. Do not run these commands against a live system
until the database administrator has reviewed the exact target and credentials.

## Restore procedure

1. Declare an incident/change and obtain authorization. Record the selected
   database and file backup timestamps and the intended recovery point.
2. Create a new, isolated MySQL database and staging storage location. Never
   restore over production as a test.
3. Verify backup checksums and decrypt using the approved recovery identity.
   Restore the dump into the isolated database and files into staging storage.
4. Point a staging release at those isolated resources; run
   `php artisan migrate:status`. Apply only the migrations required by the
   selected staging release, then validate representative non-sensitive
   records, foreign-key integrity, private file access, and application smoke
   tests.
5. Record the time to restore, data-loss window, discrepancies, and operator.
   Retain evidence without copying student or financial data into tickets or
   logs.
6. For an approved production recovery, communicate the recovery point,
   pause writes as needed, take a pre-restore snapshot, restore database and
   files to the agreed point, run smoke checks, then reopen service. A
   production restore is destructive and must never be attempted without an
   explicit incident/change approval.

For code rollback, prefer switching to the previous release only when its code
is compatible with the current schema. Do not automatically roll back
migrations or restore an older database as a routine deployment rollback.
Use forward-compatible expand/contract migrations and a separately approved
data-recovery procedure.

## Restore rehearsal evidence

- Environment: unique temporary directory and SQLite database; no configured
  application database or user data was used.
- Procedure: clean migrate, seed role/permission records, copy the database,
  roll back the latest migration in the test copy, restore the backup, verify
  no migrations are pending, and verify seeded role rows.
- Result: passed; 8 role rows were present after restore.
- Elapsed time: 11.53 seconds for the whole rehearsal, including migrations,
  seed, simulated damage, restore, and checks. This is not a production RTO.
- MySQL restore, file/object restore, encryption, off-site transfer, retention,
  and automated monitoring: **Not verified**.
