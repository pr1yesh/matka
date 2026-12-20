# Deployment

## Requirements

- PHP 8.3 or newer with required Laravel extensions
- Composer 2
- Node.js 20 or newer and npm
- MySQL 8+
- Redis for cache, sessions, and queues
- Nginx or Apache with HTTPS
- A queue worker supervisor
- A cron entry for Laravel's scheduler

## Server setup

1. Copy `.env.production.example` to `.env`.
2. Set `APP_KEY`, database credentials, Redis credentials, mail credentials, domain, and HTTPS values.
3. Change the default `admin@matka.test` credentials before deployment.
4. Upload the application outside the public web root, with `public` as the document root.
5. Run `./scripts/deploy.sh`.

## Process setup

Run the queue worker with a supervisor:

```bash
php artisan queue:work --sleep=3 --tries=3 --timeout=90
```

Add the Laravel scheduler to cron:

```cron
* * * * * cd /path/to/matka-platform && php artisan schedule:run >> /dev/null 2>&1
```

## Backups

Export environment variables or run the backup script from a shell containing `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD`:

```bash
./scripts/backup-db.sh
```

Store backups outside the application server and test restores regularly.

## Verification

```bash
php artisan migrate:status
php artisan schedule:list
php artisan queue:failed
curl -I https://example.com/up
php artisan test
```

Do not expose debug mode or the default administrator account in production.
