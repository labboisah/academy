# Deployment

## Intended production topology

Ubuntu LTS, Nginx, PHP-FPM, MySQL, queue worker, scheduler and private or
S3-compatible storage.

## Baseline release steps

1. Backup database and files.
2. Enable maintenance mode if required.
3. Deploy release artifact.
4. Install production dependencies.
5. Run migrations.
6. Rebuild caches.
7. Restart queue workers.
8. Run health and smoke checks.
9. Roll back using the documented previous release and restore path if a
   release-blocking failure occurs.
