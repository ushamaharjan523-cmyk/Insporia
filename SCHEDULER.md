# Story and Pin Scheduler

The application registers `stories:prune` and `pins:prune-expired` in [`routes/console.php`](routes/console.php). Laravel schedules both commands hourly:

- `stories:prune` removes expired Story records and unreferenced files under `storage/app/public/stories`.
- `pins:prune-expired` removes expired Pin records and their images under `storage/app/public/pins` when no remaining Pin references the image.

Expired Stories and Pins are excluded from application queries even when the scheduler has not run yet.

## Run locally

From the project root, keep Laravel's scheduler worker running in a terminal:

```powershell
php artisan schedule:work
```

To prune immediately instead of waiting for the next hourly run:

```powershell
php artisan stories:prune
php artisan pins:prune-expired
```

Check the registered schedule with:

```powershell
php artisan schedule:list
```

## Run in production

Configure the server to run Laravel's scheduler once per minute. For a Unix-like server, add a cron entry and replace the path with the deployed application path:

```cron
* * * * * cd /path/to/insporia && php artisan schedule:run >> /dev/null 2>&1
```

On Windows, configure Task Scheduler to run `php artisan schedule:run` every minute, with the application's root as the working directory.

The scheduled task uses `withoutOverlapping()`, which relies on an atomic-lock-capable cache store. For multiple application servers, configure them to use the same supported cache store so they share the lock.
