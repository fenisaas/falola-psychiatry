<?php

namespace App\Http\Controllers;

use App\Support\CmsInitializers;
use App\Support\ContactPublication;
use App\Support\ProductionDatabase;
use App\Support\ProductionReadiness;
use App\Support\TebraPublication;
use Illuminate\Http\JsonResponse;
use Throwable;

class ApplicationHealthController extends Controller
{
    public function live(): JsonResponse
    {
        return new JsonResponse(['status' => 'live'], headers: ['Cache-Control' => 'no-store']);
    }

    public function ready(ProductionDatabase $database, ProductionReadiness $readiness, CmsInitializers $cms, TebraPublication $tebra, ContactPublication $contact): JsonResponse
    {
        if (app()->isProduction()) {
            try {
                $connection = $database->connection();
                $readiness->validateRuntime();
                $readiness->verifySchema($connection);
                $readiness->verifyInitialized($cms);
                $readiness->verifyStorage();
                $telephoneReady = $contact->reconcile(wait: false);
                $tebraReady = $tebra->reconcile(wait: false);
                if (! $tebraReady || ! $telephoneReady) {
                    return new JsonResponse(['status' => 'unavailable'], 503, ['Cache-Control' => 'no-store']);
                }
            } catch (Throwable) {
                return new JsonResponse(['status' => 'unavailable'], 503, ['Cache-Control' => 'no-store']);
            }
        }

        return new JsonResponse(['status' => 'ready'], headers: ['Cache-Control' => 'no-store']);
    }
}
