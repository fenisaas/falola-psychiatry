<?php

namespace App\Providers;

use App\Models\Administrator;
use App\Support\AdminRole;
use App\Support\TebraIntegration;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Events\DiagnosingHealth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\View\View as ViewInstance;
use RuntimeException;
use Throwable;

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
    public function boot(TebraIntegration $tebra): void
    {
        if ($this->app->isProduction() && str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        Event::listen(DiagnosingHealth::class, function (): void {
            if ($this->app->isProduction()) {
                try {
                    DB::connection()->getPdo()->query('SELECT 1')->closeCursor();
                } catch (Throwable) {
                    throw new RuntimeException('The application database is unavailable.');
                }
            }
        });

        $isOwner = fn (Administrator $administrator): bool => $administrator->active
            && ! $administrator->must_change_password && $administrator->role === AdminRole::Owner;

        Gate::define('manage-administrators', $isOwner);
        Gate::define('view-admin-activity', $isOwner);
        Gate::define('manage-sensitive-settings', $isOwner);
        Gate::define('publish-website-content', $isOwner);
        Gate::define('manage-website-content', fn (Administrator $administrator): bool => $administrator->active
            && ! $administrator->must_change_password && in_array($administrator->role, AdminRole::cases(), true));

        RateLimiter::for('admin-login', fn (Request $request): array => [
            Limit::perMinute(24)->by('ip:'.$request->ip()),
            Limit::perMinute(15)->by('account:'.$this->emailLimiterKey($request)),
            Limit::perMinute(5)->by($this->emailLimiterKey($request).':'.$request->ip()),
        ]);
        RateLimiter::for('admin-reset', fn (Request $request): array => [
            Limit::perMinute(20)->by('ip:'.$request->ip()),
            Limit::perMinute(5)->by('account:'.$this->emailLimiterKey($request)),
        ]);
        RateLimiter::for('admin-challenge', fn (Request $request): array => [
            Limit::perMinute(20)->by('ip:'.$request->ip()),
            Limit::perMinute(5)->by('challenge:'.$request->session()->get('admin.challenge.id', $request->session()->getId())),
        ]);
        RateLimiter::for('admin-security', fn (Request $request): Limit => Limit::perMinute(12)->by($request->user('admin')->getKey()));
        RateLimiter::for('homepage-preview', fn (Request $request): Limit => Limit::perMinute(30)->by($request->user('admin')->getKey()));
        RateLimiter::for('homepage-upload', fn (Request $request): Limit => Limit::perMinute(15)->by($request->user('admin')->getKey()));

        View::composer('components.site.navigation', function (ViewInstance $view) use ($tebra): void {
            $view->with('patientPortalUrl', $tebra->portalUrl());
        });
    }

    private function emailLimiterKey(Request $request): string
    {
        $email = $request->input('email');

        return hash('sha256', is_string($email) ? Str::lower(trim($email)) : '');
    }
}
