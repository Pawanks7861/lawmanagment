# Queue and Scheduler Operations

## Queue

- Preferred: `QUEUE_CONNECTION=database` (or redis)
- Supervisor template: `deploy/supervisor/advocate-queue.conf`
- Failed jobs: `php artisan queue:failed` / `queue:retry`
- Ops snapshot: `GET /api/v1/ops/health` (owners / settings.manage) — pending/failed counts only

Workers must auto-start after reboot and after deploy (Supervisor/systemd).

## Scheduler

Cron:

```cron
* * * * * cd /var/www/advocate-suite/backend && php artisan schedule:run >> /dev/null 2>&1
```

Registered jobs (`routes/console.php`):

| Name | When |
|------|------|
| hearing-reminders-tomorrow | 09:00 Asia/Kolkata |
| hearing-reminders-today | 07:30 |
| hearing-reminders-preparation | 10:00 |
| court-sync-dispatcher | hourly (enabled connections only) |
| backup-database | 01:15 (production/staging) |
| backup-files | 01:45 (production/staging) |

All use `withoutOverlapping()`. Multi-instance deploys need a single scheduler leader or shared cache mutex.

## Verification status

| Check | Status |
|-------|--------|
| Schedule definitions present | Pass |
| Local `queue:work` ad-hoc | Historical QA |
| Host Supervisor + cron proven | **Pending target host** |
