<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

class AdminResponseHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('Referrer-Policy', 'no-referrer');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

        if ($request->isMethod('GET') && $request->routeIs('admin.preview', 'admin.homepage.preview', 'admin.about.preview', 'admin.services.preview', 'admin.service.preview', 'admin.services.published-preview', 'admin.telepsychiatry.preview', 'admin.patient-information.preview', 'admin.office-fees-policies.preview', 'admin.testimonials.preview', 'admin.insurance.preview', 'admin.website-settings.preview', 'admin.appointment-integration.preview', 'admin.contact-information.preview') && $response->isSuccessful()) {
            $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
            $response->headers->set('Content-Security-Policy', "sandbox allow-same-origin; default-src 'none'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self' data:; base-uri 'none'; form-action 'none'; frame-ancestors 'self'");

            return $response;
        }

        $response->headers->set('X-Frame-Options', 'DENY');

        if (! app()->isLocal() || ! Vite::isRunningHot()) {
            $response->headers->set('Content-Security-Policy', "default-src 'self'; script-src 'self' 'unsafe-eval'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self' data:; object-src 'none'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'");
        }

        return $response;
    }
}
