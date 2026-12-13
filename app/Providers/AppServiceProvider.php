<?php

namespace App\Providers;

use App\Contracts\DataTransfer\TabularReader;
use App\Contracts\DataTransfer\TabularWriter;
use App\Models\Setting;
use App\Services\DataTransfer\CsvReader;
use App\Services\DataTransfer\CsvWriter;
use Carbon\CarbonImmutable;
use DateTimeZone;
use Illuminate\Auth\Events\Login;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(TabularReader::class, CsvReader::class);
        $this->app->bind(TabularWriter::class, CsvWriter::class);
    }

    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureDisplayTimezone();
        $this->configureAuthEvents();
        $this->configurePublicRateLimits();
    }

    /**
     * Separate per-IP budgets for the public surfaces. An anonymous
     * `throttle:N,1` shares one counter per IP across every route that uses
     * it, so the website's feed polling and photo loads would use up the
     * budget for /apply. Named limiters each get their own counter.
     */
    protected function configurePublicRateLimits(): void
    {
        $byIp = fn (string $name, int $perMinute) => RateLimiter::for(
            $name,
            fn (Request $request) => Limit::perMinute($perMinute)->by($name.'|'.$request->ip()),
        );

        // Server-rendered storefront pages.
        $byIp('public-pages', 60);
        // Listing photos: a stay page can show a dozen at once, and the
        // marketing website loads them straight from the app.
        $byIp('public-media', 600);
        // Marketing-website feed: each open tab polls site + listings.
        $byIp('website-feed', 120);
        // Public application form and its status page.
        $byIp('public-apply', 30);
        // Signed invoice payment links.
        $byIp('signed-payments', 30);
    }

    protected function configureDisplayTimezone(): void
    {
        try {
            $timezone = Setting::get('timezone');
        } catch (QueryException) {
            $timezone = null;
        }

        if (! is_string($timezone) || $timezone === '') {
            $timezone = 'UTC';
        }

        try {
            new DateTimeZone($timezone);
        } catch (\Exception) {
            $timezone = 'UTC';
        }

        config(['app.display_timezone' => $timezone]);
    }

    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }

    protected function configureAuthEvents(): void
    {
        Event::listen(Login::class, function (Login $event): void {
            $event->user->forceFill(['last_login_at' => now()])->save();
        });
    }
}
