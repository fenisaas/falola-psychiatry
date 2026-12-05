<?php

use App\Http\Controllers\ApplicationHealthController;
use App\Http\Middleware\AdminResponseHeaders;
use App\Http\Middleware\EnsureProductionDatabase;
use App\Support\ReleaseFailure;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use League\Flysystem\FilesystemException;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        then: function (): void {
            Route::get('/live', [ApplicationHealthController::class, 'live'])->name('health.live');
            Route::get('/up', [ApplicationHealthController::class, 'ready'])->name('health.ready');
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(EnsureProductionDatabase::class);
        $middleware->preventRequestsDuringMaintenance(except: ['live']);
        $middleware->redirectGuestsTo(fn (Request $request): string => route('admin.login'));
        $middleware->redirectUsersTo(fn (Request $request): string => route('admin.dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['code', 'token', 'setup_token', 'authorized_email']);

        $exceptions->respond(function (HttpResponse $response, Throwable $exception, Request $request): HttpResponse {
            return $request->routeIs('admin.register', 'admin.register.*')
                ? app(AdminResponseHeaders::class)->handle($request, fn (): HttpResponse => $response)
                : $response;
        });

        $exceptions->report(function (PDOException $exception): ?bool {
            if (request()->routeIs('admin.appointment-integration.*')) {
                Log::error('Appointment Integration database operation failed.', ['route' => request()->route()->getName()]);

                return false;
            }

            if (request()->routeIs('admin.website-settings.*')) {
                Log::error('Website Settings database operation failed.', ['route' => request()->route()->getName()]);

                return false;
            }

            if (request()->routeIs('admin.media.*')) {
                Log::error('Media Library database operation failed.', ['route' => request()->route()->getName()]);

                return false;
            }
            if (request()->routeIs('admin.testimonials.*', 'admin.insurance.*')) {
                Log::error(request()->routeIs('admin.insurance.*') ? 'Insurance database operation failed.' : 'Testimonials database operation failed.', ['route' => request()->route()->getName()]);

                return false;
            }

            if (app()->isProduction()) {
                Log::error('Database operation failed.', ['route' => request()->route()?->getName()]);

                return false;
            }

            return null;
        });

        $exceptions->render(function (PDOException|FilesystemException $exception, Request $request) {
            if (! $request->routeIs('admin.media.*')) {
                return null;
            }

            $headers = ['Cache-Control' => 'no-store', 'Retry-After' => '60', 'X-Robots-Tag' => 'noindex'];

            return $request->expectsJson()
                ? response()->json(['message' => 'Media Library is temporarily unavailable. Try again shortly.'], 503, $headers)
                : response()->view('errors.media-unavailable', status: 503, headers: $headers);
        });

        $exceptions->render(function (PDOException|ReleaseFailure $exception, Request $request): ?Response {
            if ($request->routeIs('admin.appointment-integration.*') && $request->expectsJson()) {
                return new Response(['message' => 'Appointment Integration could not complete the request. Reload and try again.'], 503, ['Cache-Control' => 'no-store']);
            }

            if ($request->routeIs('admin.contact-information.*') && $request->expectsJson()) {
                return new Response(['message' => 'Contact information could not be confirmed. Reload before retrying.'], 503, ['Cache-Control' => 'no-store', 'Retry-After' => '60']);
            }

            if ($request->routeIs('admin.website-settings.*') && $request->expectsJson()) {
                return new Response(['message' => 'Website Settings are temporarily unavailable.'], 503, ['Cache-Control' => 'no-store', 'Retry-After' => '60']);
            }

            if (! $request->routeIs('home', 'about', 'services.index', 'services.show', 'telepsychiatry', 'patient-information', 'office-fees-policies', 'cms-media.show', 'admin.website-settings.*', 'admin.appointment-integration.*', 'admin.contact-information.*')) {
                return null;
            }

            return new Response(view('errors.public-unavailable'), 503, [
                'Cache-Control' => 'no-store',
                'Retry-After' => '60',
                'X-Content-Type-Options' => 'nosniff',
                'X-Robots-Tag' => 'noindex',
            ]);
        });

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
