<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Named limiter for SMTP throttling (Laravel 10: RateLimited takes
        // only a limiter name — no allow()/everyMinute()/releaseAfter()).
        // Host cap 400/hr ≈ 6/min; configurable via SMTP_RATE_PER_MINUTE.
        RateLimiter::for('smtp-account', function ($job) {
            $accountId = 'default';
            try {
                if (is_object($job) && method_exists($job, 'getEmailAccountId')) {
                    $accountId = $job->getEmailAccountId() ?? 'default';
                }
            } catch (\Throwable $t) {
                // Fall back to shared bucket — throttling must never throw.
            }

            return Limit::perMinute((int) config('email_sender.rate_per_minute', 6))->by((string) $accountId);
        });

        // App uses Bootstrap 5 markup — render paginator with Bootstrap views
        // (default Tailwind views render unstyled/huge without Tailwind CSS).
        Paginator::useBootstrapFive();

        // Sidebar "Live Tracker" badge: active (queued/processing) campaigns +
        // failed_jobs needing attention. Cheap cached count so it never slows nav.
        View::composer('layouts.app', function ($view) {
            try {
                $active = \App\Models\OneTimeSender::whereIn('status', ['queued', 'processing'])->count();
                $failed = config('queue.default') === 'database'
                    ? DB::table('failed_jobs')->count()
                    : 0;
                $view->with('trackerBadgeActive', (int) $active)
                    ->with('trackerBadgeFailed', (int) $failed);
            } catch (\Throwable $t) {
                $view->with('trackerBadgeActive', 0)->with('trackerBadgeFailed', 0);
            }
        });

        // Force HTTPS URLs whenever the app is served over HTTPS, on whatever
        // host it is reached through. A TLS-terminating proxy that does not
        // forward X-Forwarded-Proto (e.g. the Base44 preview proxy) delivers
        // the request as plain HTTP while the browser is on https://, so
        // absolute URLs (redirects, links) must be forced to https anyway.
        // Requests addressed to localhost keep plain HTTP so local dev and
        // container health checks still work. Skipped during unit tests to
        // keep assertions on plain HTTP URLs stable.
        $requestHost = $this->app->runningInConsole() ? null : $this->app['request']->getHost();
        $isLocalHost = $requestHost === null
            || in_array($requestHost, ['localhost', '127.0.0.1', '::1'], true);

        if (! $this->app->runningUnitTests()
            && (! $isLocalHost
                || str_starts_with((string) config('app.url'), 'https://')
                || $this->app->environment('production'))) {
            URL::forceScheme('https');
        }
    }
}
