<?php

namespace App\Providers;

use App\Models\CompanySetting;
use App\Services\DatabaseBackupService;
use App\Services\PermissionService;
use Illuminate\Database\Events\MigrationsStarted;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Automatic restore point: back up the database before any real migration run.
        // A failed backup aborts the migration. Opt out with DB_BACKUP_BEFORE_MIGRATE=false.
        Event::listen(MigrationsStarted::class, function (MigrationsStarted $event) {
            if (app()->runningUnitTests()
                || ! env('DB_BACKUP_BEFORE_MIGRATE', true)
                || ! empty($event->options['pretend'])) {
                return;
            }

            $service = app(DatabaseBackupService::class);
            $path = $service->backup('pre-migrate');
            $service->prune();
            fwrite(STDERR, "  Database backup saved: {$path}\n");
        });

        /**
         * Share company settings with all views so templates can access
         * $companySetting->company_name, ->tin_number, ->logo_url, etc.
         */
        View::composer('*', function ($view) {
            try {
                $view->with('companySetting', CompanySetting::current());
            } catch (\Throwable) {
                // During migrations or before table exists, silently skip
            }
        });

        /**
         * @permission('view_bookings') ... @endpermission
         * Returns true if the authenticated user has ANY of the listed permissions.
         */
        Blade::if('permission', function (string ...$permissions): bool {
            if (! auth()->check()) {
                return false;
            }
            foreach ($permissions as $permission) {
                if (PermissionService::can(auth()->user(), $permission)) {
                    return true;
                }
            }
            return false;
        });

        /**
         * @role('admin', 'super_admin') ... @endrole
         * Returns true if the authenticated user has ANY of the listed roles.
         */
        Blade::if('role', function (string ...$roles): bool {
            if (! auth()->check()) {
                return false;
            }
            return auth()->user()->hasRole(...$roles);
        });
    }
}
