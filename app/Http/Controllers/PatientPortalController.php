<?php

namespace App\Http\Controllers;

use App\Support\TebraIntegration;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PatientPortalController extends Controller
{
    public function index(TebraIntegration $tebra, Request $request): Response
    {
        $portal = $tebra->portalUrl();
        $contact = $request->attributes->get('publishedContactDetails');
        $status = $portal !== null || $contact['phone'] !== null ? 200 : 503;

        return response()->view('patient-portal', ['patientPortalUrl' => $portal], status: $status);
    }
}
