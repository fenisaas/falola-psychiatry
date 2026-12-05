<?php

namespace App\Http\Controllers;

use App\Support\TebraIntegration;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AppointmentController extends Controller
{
    public function index(TebraIntegration $tebra, Request $request): Response
    {
        $schedulerUrl = $tebra->schedulerUrl();
        $iframeEnabled = $tebra->shouldEmbedScheduler();
        $headers = [
            'Referrer-Policy' => 'no-referrer',
        ];

        if ($iframeEnabled && ($schedulerOrigin = $tebra->schedulerOrigin()) !== null) {
            $headers['Content-Security-Policy'] = "frame-src {$schedulerOrigin};";
        }

        $contact = $request->attributes->get('publishedContactDetails');
        $status = $schedulerUrl !== null || $contact['phone'] !== null ? 200 : 503;

        return response()->view('appointments', [
            'iframeEnabled' => $iframeEnabled,
            'schedulerTimeoutMs' => $tebra->schedulerTimeoutMs(),
            'schedulerUrl' => $schedulerUrl,
            'fallbackUrl' => $tebra->fallbackUrl(),
        ], status: $status, headers: $headers);
    }
}
