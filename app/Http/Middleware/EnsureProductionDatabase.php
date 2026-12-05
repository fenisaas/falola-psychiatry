<?php

namespace App\Http\Middleware;

use App\Support\ProductionDatabase;
use App\Support\ReleaseFailure;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureProductionDatabase
{
    public function __construct(private readonly ProductionDatabase $database) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (app()->isProduction() && ! $request->is('up', 'live')) {
            try {
                $this->database->connection();
            } catch (ReleaseFailure) {
                return new Response('Service unavailable.', 503, ['Cache-Control' => 'no-store']);
            }
        }

        return $next($request);
    }
}
