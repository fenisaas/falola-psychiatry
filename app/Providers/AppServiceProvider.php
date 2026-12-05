<?php

namespace App\Providers;

use App\Models\Administrator;
use App\Support\AdminRole;
use App\Support\TebraIntegration;
use App\Support\TebraPublication;
use Illuminate\Cache\RateLimiter;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\View\View as ViewInstance;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $config = $this->app['config'];
        if ($this->app->isProduction() && in_array($config->get('session.driver'), ['cookie', 'array'], true)) {
            $config->set('session.driver', 'database');
        }

        $this->app->bind(TebraIntegration::class, fn ($app): TebraIntegration => new TebraIntegration($app['config'], $app->make(TebraPublication::class)));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(TebraIntegration $tebra): void
    {
        if ($this->app->isProduction() && str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        $isOwner = fn (Administrator $administrator): bool => $administrator->active
            && ! $administrator->must_change_password && $administrator->role === AdminRole::Owner;

        Gate::define('manage-administrators', $isOwner);
        Gate::define('view-admin-activity', $isOwner);
        Gate::define('manage-sensitive-settings', $isOwner);
        Gate::define('publish-website-content', $isOwner);
        Gate::define('manage-website-content', fn (Administrator $administrator): bool => $administrator->active
            && ! $administrator->must_change_password && in_array($administrator->role, AdminRole::cases(), true));

        $this->callAfterResolving(RateLimiter::class, function (RateLimiter $limiter): void {
            $limiter->for('admin-login', fn (Request $request): array => [
                Limit::perMinute(24)->by('ip:'.$request->ip()),
                Limit::perMinute(15)->by('account:'.$this->emailLimiterKey($request)),
                Limit::perMinute(5)->by($this->emailLimiterKey($request).':'.$request->ip()),
            ]);
            $limiter->for('admin-reset', fn (Request $request): array => [
                Limit::perMinute(20)->by('ip:'.$request->ip()),
                Limit::perMinute(5)->by('account:'.$this->emailLimiterKey($request)),
            ]);
            $limiter->for('admin-registration', fn (Request $request): array => [
                Limit::perMinute(5)->by('ip:'.$request->ip()),
                Limit::perMinute(30)->by('all'),
            ]);
            $limiter->for('admin-challenge', fn (Request $request): array => [
                Limit::perMinute(20)->by('ip:'.$request->ip()),
                Limit::perMinute(5)->by('challenge:'.$request->session()->get('admin.challenge.id', $request->session()->getId())),
            ]);
            $limiter->for('admin-security', fn (Request $request): Limit => Limit::perMinute(12)->by($request->user('admin')->getKey()));
            $limiter->for('homepage-preview', fn (Request $request): Limit => Limit::perMinute(30)->by($request->user('admin')->getKey()));
            $limiter->for('homepage-upload', fn (Request $request): Limit => Limit::perMinute(15)->by($request->user('admin')->getKey()));
        });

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
