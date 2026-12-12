# Deployment

## Supported topology

Target: Ubuntu LTS, Nginx, PHP 8.3-FPM, MySQL 8+, a supervised queue worker,
and private persistent storage or a private S3-compatible bucket. Local
verification used PHP 8.3.16, Laravel 13.46.0, Composer 2.8.4, and Node.js
22.12.0. Production infrastructure has not been provisioned or verified.

Install PHP-FPM/CLI and the extensions required by Composer and the selected
drivers, including `pdo_mysql`, OpenSSL, fileinfo, DOM/XML, mbstring, and GD
for PDF/image handling. Run `composer check-platform-reqs` on the release
artifact and confirm the same extensions are enabled for PHP-FPM (not only
CLI). Install Node.js 22/npm in CI or the build environment; production
servers do not need Node if the compiled Vite assets are in the release.

## Host and network controls

- Keep MySQL and PHP-FPM on private interfaces; expose only SSH from approved
  administrator networks and HTTP/HTTPS publicly.
- Terminate TLS at Nginx or an explicitly configured trusted proxy. Redirect
  HTTP to HTTPS and configure a certificate renewal monitor.
- Enable HSTS only after HTTPS is working for the production hostname. The
  baseline application headers do not replace TLS.
- Set `client_max_body_size 6m` to allow for the application's 5 MB document
  limit and multipart overhead; keep PHP upload/post limits consistent.
- Keep application source read-only to PHP-FPM. Grant write access only to
  `storage/` and `bootstrap/cache/`. Persist private storage across releases.
- Rotate and restrict Nginx, PHP-FPM, application, database, and worker logs.
  Centralize monitoring without logging credentials, reset tokens, or
  unnecessary student/payment information.

Example Nginx routing shape (configure managed certificate paths and TLS
settings for the actual host):

```nginx
server {
    listen 80;
    server_name academy.example.invalid;
    return 301 https://$host$request_uri;
}

server {
    listen 443 ssl http2;
    server_name academy.example.invalid;
    root /var/www/academy/current/public;
    index index.php;
    client_max_body_size 6m;

    add_header Strict-Transport-Security "max-age=31536000" always;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

Replace the example hostname and add the certificate directives via the
organization's TLS tooling. Do not copy this example without reviewing the
actual Nginx version, certificate configuration, and HTTP/2 syntax. Do not
enable HSTS preload or `includeSubDomains` unless every affected hostname is
HTTPS-capable.

## Production environment

Supply secrets through the organization's secret manager or protected
deployment environment. Never commit or print a populated `.env`.

Required deployment values include:

- `APP_ENV=production`, `APP_DEBUG=false`, and `APP_URL=https://<actual-host>`.
- A generated, stable `APP_KEY`; never regenerate it during routine releases.
- `SESSION_SECURE_COOKIE=true`, HTTPS-only serving, and a production session
  lifetime approved by the academy.
- MySQL host/database and a least-privilege application account. Use a
  separate backup identity for backups.
- `CACHE_STORE` and `QUEUE_CONNECTION` configured for the selected durable
  production services. The defaults use MySQL-backed database stores.
- A persistent private disk or configured private S3-compatible storage;
  verify the private bucket policy and recovery controls.
- A real production mail transport. The example `log` mailer is for local
  development only.
- Payment and AlignEx credentials from secret management. Do not use live
  payment credentials until provider sandbox and go-live checks are approved.

Review `config/session.php`, `config/queue.php`, `config/cache.php`, and
`config/filesystems.php` after setting environment values. The queue's current
`retry_after` is 90 seconds; workers must use a shorter timeout. No scheduled
tasks are currently registered.

## Reproducible release steps

Use immutable, versioned release directories and a `current` symlink. Build
frontend assets in CI and include them in the artifact. Keep `.env` and
`storage/` shared and outside the release directory.

1. Verify the approved artifact, database target, environment values, TLS,
   storage, queue, and previous release.
2. Take and verify database and private-file backups according to
   [BACKUP_AND_RECOVERY.md](./BACKUP_AND_RECOVERY.md).
3. If the migration is not online-compatible, enter maintenance mode and stop
   writes/workers as appropriate. Confirm this maintenance window with the
   academy.
4. Install dependencies and build assets:

   ```sh
   composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
   npm ci
   npm run build
   ```

   If assets were built and tested in CI, deploy the compiled artifact instead
   of installing Node/npm on the production host.
5. Link the protected environment file and persistent storage; verify owner
   and group permissions for `storage/` and `bootstrap/cache/`.
6. Run migrations against the verified production database:

   ```sh
   php artisan migrate --force
   ```

   Review migration compatibility first. Never run `migrate:fresh` against a
   production database.
7. Build Laravel caches and restart long-lived workers:

   ```sh
   php artisan optimize:clear
   php artisan optimize
   php artisan queue:restart
   ```

8. Point `current` at the new release, reload PHP-FPM/Nginx only if required,
   and leave maintenance mode:

   ```sh
   php artisan up
   ```

9. Run post-deployment checks and monitor application, queue, database,
   storage, mail, payment, and AlignEx signals.

Configure a supervised worker similar to:

```sh
php artisan queue:work database --sleep=3 --tries=5 --timeout=60 --max-time=3600
```

The worker timeout is below the configured 90-second queue `retry_after`.
Restart workers after every release. Add a cron/systemd scheduler trigger only
when scheduled tasks are registered; currently `php artisan schedule:list`
reports none.

## Post-deployment smoke checks

- `curl -fsS -H 'Accept: application/json' https://<actual-host>/up` returns
  HTTP 200 and `{"status":"up"}`. This checks database, cache, queue connection,
  and configured default filesystem; it does not check mail, providers, TLS
  validity, or backup recency.
- Verify public home and programme pages render.
- Verify an administrator and a student can sign in and reach only their
  authorized routes; verify suspension prevents subsequent access.
- Verify one authorized private document and learning-resource download and
  one denied cross-user download.
- Verify production mail delivery, queue retry/failure visibility, payment
  provider sandbox callback/replay behavior, and Academy/AlignEx sandbox
  package/result round trip.
- Confirm HTTPS redirect, secure session cookie, security headers, log
  rotation, alerts, and a recent off-site backup.

## Rollback and migration policy

If a release fails, stop new writes if needed, switch `current` back to the
last known-good artifact, rebuild caches, restart workers, and validate `/up`
and smoke checks. Keep the current database unless the incident commander and
database administrator approve a point-in-time recovery.

Do not automatically run migration `down` methods or restore an older
database during code rollback. A rollback is safe only when the previous code
is compatible with the current schema. Use expand/contract migrations and
test both deploy and rollback paths on an isolated MySQL staging database.
MySQL upgrade/rollback rehearsal is not yet verified.

## Go-live status

This runbook is a reproducible procedure, not proof of a production release.
Production host, TLS, MySQL, secrets, queue, mail, payment/AlignEx sandboxes,
backups, monitoring, training, and restore are still unverified or blocked.
See [PRODUCTION_READINESS.md](./PRODUCTION_READINESS.md) before approving
launch.
