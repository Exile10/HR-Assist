# Deploy notes

Reference target: a single VM (or container instance) behind a TLS-terminating
load balancer, with managed MySQL 8 and managed Redis. Adapt as needed for
Kubernetes or ECS.

## Topology

```
            ┌──────────┐         ┌────────────┐      ┌─────────┐
internet → │  ALB/NGX │ → 80/443 │ app pool   │ →    │ mysql   │
           │  (TLS)   │         │ (php-fpm)  │      │ (RDS)   │
           └──────────┘         └────────────┘      └─────────┘
                                      │ │
                            ┌─────────┘ └────────┐
                        ┌───▼───┐         ┌──────▼──────┐
                        │ queue │         │   redis     │
                        │workers│         │ (cache,     │
                        └───────┘         │  session,   │
                                          │  queue)     │
                                          └─────────────┘
```

CI builds `hr-assist/app:<sha>` from `docker/php.Dockerfile`. The same image
runs the web pool, the queue worker, and the scheduler.

## Rolling deploy

```bash
# 1. Migrations first — idempotent and fast
docker run --rm --env-file env.prod hr-assist/app:NEW \
    php artisan migrate --force

# 2. Roll the web pool
kubectl set image deploy/hra-web app=hr-assist/app:NEW -n hra
kubectl rollout status deploy/hra-web

# 3. Roll workers + scheduler
kubectl set image deploy/hra-queue     app=hr-assist/app:NEW -n hra
kubectl set image deploy/hra-scheduler app=hr-assist/app:NEW -n hra
```

## Runtime knobs

| Variable | Notes |
|---|---|
| `APP_ENV=production` | Forces HTTPS scheme + strict models |
| `APP_DEBUG=false` | Always |
| `QUEUE_CONNECTION=redis` | `database` is available as a fallback |
| `CACHE_DRIVER=redis` | |
| `SESSION_DRIVER=redis` | |
| `AUDIT_HASH_SECRET` | Required. From a secret manager. |
| `FEATURE_2FA_REQUIRED_ADMIN=true` | Recommended on |

## Operational tasks

```bash
php artisan audit:verify-chain         # daily 02:00 UTC via the scheduler
php artisan queue:retry all            # re-drive failed jobs
php artisan cache:clear && php artisan config:cache && php artisan route:cache
```

## Backup & DR

- `mysqldump --single-transaction` nightly + 15-minute binlog ship.
- Snapshot Redis only for queue / session continuity (it's never the source
  of truth).
- Attachments → S3 with versioning; the audit-grade evidence buckets carry a
  7-year retention lifecycle.
- Quarterly tabletop: restore last week's `mysqldump`, run
  `php artisan audit:verify-chain` to confirm the restored chain is intact.
