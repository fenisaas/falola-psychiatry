<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AdminPassword;
use App\Support\InitialOwnerRegistration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InitialOwnerRegistrationController extends Controller
{
    private const REGISTRATION_SESSION = 'admin.initial_owner_registration';

    public function create(Request $request, InitialOwnerRegistration $registration): View
    {
        abort_if($registration->available() === null, 404);

        $pending = $this->pending($request);
        $authorizedEmail = $pending === null ? null : $registration->available($pending['id'])?->email;
        if ($authorizedEmail === null) {
            $request->session()->forget(self::REGISTRATION_SESSION);
        }

        return view('admin.auth.register', ['authorizedEmail' => $authorizedEmail]);
    }

    public function verify(Request $request, InitialOwnerRegistration $registration): RedirectResponse
    {
        $authorization = $registration->available();
        abort_if($authorization === null, 404);

        $request->session()->forget(self::REGISTRATION_SESSION);
        $token = $request->input('setup_token');
        if (! is_string($token) || ! preg_match('/\A[a-f0-9]{64}\z/', $token)
            || ! hash_equals($authorization->token_hash, hash('sha256', $token))) {
            return redirect()->route('admin.register')->withErrors(['setup_token' => 'The setup token could not be verified.']);
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $request->session()->put(self::REGISTRATION_SESSION, [
            'id' => (int) $authorization->id,
            'expires_at' => now()->addMinutes(10)->timestamp,
        ]);

        return redirect()->route('admin.register');
    }

    public function store(Request $request, InitialOwnerRegistration $registration): RedirectResponse
    {
        $pending = $this->pending($request);
        abort_if($pending === null || $registration->available($pending['id']) === null, 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['missing'],
            'authorized_email' => ['missing'],
            'role' => ['missing'],
            'password' => [...AdminPassword::rules(), 'confirmed'],
        ]);

        $registration->complete($pending['id'], $pending['expires_at'], $data['name'], $data['password']);

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')->with('status', 'Administrator account created. Sign in with your new password.');
    }

    /** @return array{id: int, expires_at: int}|null */
    private function pending(Request $request): ?array
    {
        $pending = $request->session()->get(self::REGISTRATION_SESSION);

        return is_array($pending) && is_int($pending['id'] ?? null) && is_int($pending['expires_at'] ?? null)
            && $pending['expires_at'] > now()->timestamp ? $pending : null;
    }
}
