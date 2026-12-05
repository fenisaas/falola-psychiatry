<?php

namespace App\Http\Middleware;

use App\Support\ContactPublication;
use App\Support\ReleaseFailure;
use App\Support\WebsiteSettingsContent;
use Closure;
use Illuminate\Http\Request;
use PDOException;
use Symfony\Component\HttpFoundation\Response;

class UseWebsiteSettings
{
    public function __construct(
        private readonly WebsiteSettingsContent $settings,
        private readonly ContactPublication $contact,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $contact = $this->contact->current();

        try {
            $presentation = $this->settings->current();
        } catch (PDOException|ReleaseFailure $exception) {
            $presentation = $this->settings->emergency();

            if (! $request->routeIs('contact', 'appointments', 'patient-portal')) {
                $request->attributes->set('websiteSettings', $presentation);
                throw $exception;
            }
        }

        $request->attributes->set('websiteSettings', $presentation);
        $response = $next($request);

        if ($request->routeIs('contact') && $contact['phone'] === null) {
            $response->setStatusCode(503);
        }

        if ($response->getStatusCode() === 503) {
            $response->headers->set('Retry-After', '60');
        }

        if ($presentation['degraded'] || $contact['limited'] || $response->getStatusCode() === 503) {
            $response->headers->set('Cache-Control', 'no-store');
        }

        return $response;
    }
}
