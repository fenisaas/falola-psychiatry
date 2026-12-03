<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivity;
use App\Models\Administrator;
use App\Support\AdministratorAccounts;
use App\Support\Totp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TwoFactorController extends Controller
{
    public function setup(Request $request, Totp $totp): RedirectResponse
    {
        $request->validateWithBag('security', [
            'current_password' => ['required', 'string', 'max:72', 'current_password:admin'],
        ]);

        $administrator = $request->user('admin');
        abort_if($administrator->two_factor_secret !== null, 409);

        $request->session()->put('admin.two_factor_setup', [
            'secret' => Crypt::encryptString($totp->newSecret()),
            'version' => $administrator->session_version,
            'expires_at' => now()->addMinutes(10)->getTimestamp(),
        ]);

        return redirect()->route('admin.two-factor.setup');
    }

    public function show(Request $request): View|RedirectResponse
    {
        $secret = $this->pendingSecret($request);

        return $secret === null ? redirect()->route('admin.profile') : view('admin.auth.setup', ['secret' => $secret]);
    }

    public function confirm(Request $request, Totp $totp, AdministratorAccounts $accounts): View|RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'regex:/\A[0-9]{6}\z/']]);
        $secret = $this->pendingSecret($request);

        if ($secret === null) {
            return redirect()->route('admin.profile');
        }

        $step = $totp->matchingStep($secret, $data['code']);
        if ($step === null) {
            throw ValidationException::withMessages(['code' => 'Enter the six-digit code from your authenticator app.']);
        }

        $administrator = $request->user('admin');
        $recoveryCodes = $totp->newRecoveryCodes();

        $accounts->synchronized(function () use ($administrator, $secret, $step, $recoveryCodes): void {
            $this->refreshAccount($administrator);
            abort_if($administrator->two_factor_secret !== null, 409);

            $administrator->two_factor_secret = $secret;
            $administrator->two_factor_recovery_codes = array_map(
                fn (string $code): string => hash('sha256', str_replace('-', '', $code)),
                $recoveryCodes,
            );
            $administrator->two_factor_last_step = $step;
            $administrator->session_version++;
            $administrator->save();
            AdminActivity::record('Enabled two-factor authentication', 'Account Security', $administrator);
        });

        $this->refreshSession($request, $administrator);

        return view('admin.auth.recovery', ['recoveryCodes' => $recoveryCodes]);
    }

    public function destroy(Request $request, Totp $totp, AdministratorAccounts $accounts): RedirectResponse
    {
        $data = $request->validateWithBag('security', [
            'current_password' => ['required', 'string', 'max:72', 'current_password:admin'],
            'code' => ['required', 'string', 'max:30'],
        ]);
        $administrator = $request->user('admin');

        $accounts->synchronized(function () use ($administrator, $totp, $data): void {
            $this->refreshAccount($administrator);

            if (! Hash::check($data['current_password'], $administrator->password) || ! $totp->consume($administrator, $data['code'])) {
                throw ValidationException::withMessages(['code' => 'Enter a valid authenticator or recovery code.'])->errorBag('security');
            }

            $administrator->two_factor_secret = null;
            $administrator->two_factor_recovery_codes = null;
            $administrator->two_factor_last_step = null;
            $administrator->session_version++;
            $administrator->save();
            AdminActivity::record('Disabled two-factor authentication', 'Account Security', $administrator);
        });

        $this->refreshSession($request, $administrator);

        return redirect()->route('admin.profile')->with('status', 'Two-factor authentication disabled.');
    }

    private function pendingSecret(Request $request): ?string
    {
        $pending = $request->session()->get('admin.two_factor_setup');

        if ($pending !== null && $pending['expires_at'] > now()->getTimestamp() && $pending['version'] === $request->user('admin')->session_version) {
            return Crypt::decryptString($pending['secret']);
        }

        $request->session()->forget('admin.two_factor_setup');

        return null;
    }

    private function refreshAccount(Administrator $administrator): void
    {
        $version = $administrator->session_version;
        $administrator->refresh();
        abort_unless($administrator->active && $administrator->session_version === $version, 403);
    }

    private function refreshSession(Request $request, Administrator $administrator): void
    {
        $request->session()->forget('admin.two_factor_setup');
        $request->session()->regenerate(true);
        $request->session()->put('admin.session_version', $administrator->session_version);
    }
}
