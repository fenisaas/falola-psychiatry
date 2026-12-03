<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivity;
use App\Models\Administrator;
use App\Support\AdministratorAccounts;
use App\Support\Totp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function create(): View
    {
        return view('admin.auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:254'],
            'password' => ['required', 'string', 'max:72'],
        ]);

        $request->session()->forget('admin.challenge');
        $guard = Auth::guard('admin');
        $credentials = [
            'email' => Str::lower($data['email']),
            'password' => $data['password'],
            'active' => true,
        ];

        if (strlen($data['password']) > 72 || str_contains($data['password'], "\0") || ! $guard->validate($credentials)) {
            throw ValidationException::withMessages(['email' => 'The email or password is incorrect.']);
        }

        /** @var Administrator $administrator */
        $administrator = $guard->getLastAttempted();
        if (Hash::needsRehash($administrator->password)) {
            Administrator::query()->whereKey($administrator->getKey())
                ->where('password', $administrator->password)
                ->update(['password' => Hash::make($data['password'])]);
        }
        $request->session()->regenerate(true);

        if ($administrator->two_factor_secret !== null) {
            $request->session()->put('admin.challenge', [
                'id' => $administrator->getKey(),
                'version' => $administrator->session_version,
                'expires_at' => now()->addMinutes(5)->getTimestamp(),
            ]);

            return redirect()->route('admin.challenge');
        }

        return $this->login($request, $administrator);
    }

    public function challenge(Request $request): View|RedirectResponse
    {
        if ($this->pendingAdministrator($request) === null) {
            return redirect()->route('admin.login');
        }

        return view('admin.auth.challenge');
    }

    public function verify(Request $request, Totp $totp, AdministratorAccounts $accounts): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:30']]);

        $administrator = $accounts->synchronized(function () use ($request, $totp, $data): ?Administrator {
            $pending = $this->pendingAdministrator($request);

            if ($pending !== null && ! $totp->consume($pending, $data['code'])) {
                throw ValidationException::withMessages(['code' => 'Enter a valid authenticator or recovery code.']);
            }

            return $pending;
        });

        if ($administrator === null) {
            return redirect()->route('admin.login');
        }

        $request->session()->forget('admin.challenge');

        return $this->login($request, $administrator);
    }

    public function destroy(Request $request): RedirectResponse
    {
        $guard = Auth::guard('admin');
        AdminActivity::record('Signed out', 'Account Security', $guard->user());

        $guard->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }

    private function login(Request $request, Administrator $administrator): RedirectResponse
    {
        AdminActivity::record('Signed in', 'Account Security', $administrator);

        Auth::guard('admin')->login($administrator);
        $request->session()->regenerate(true);
        $request->session()->put('admin.session_version', $administrator->session_version);
        $request->session()->forget('url.intended');

        return redirect()->route($administrator->must_change_password ? 'admin.profile' : 'admin.dashboard');
    }

    private function pendingAdministrator(Request $request): ?Administrator
    {
        $challenge = $request->session()->get('admin.challenge');

        if ($challenge !== null && $challenge['expires_at'] > now()->getTimestamp()) {
            $administrator = Administrator::query()->find($challenge['id']);

            if ($administrator?->active && $administrator->session_version === $challenge['version'] && $administrator->two_factor_secret !== null) {
                return $administrator;
            }
        }

        $request->session()->forget('admin.challenge');

        return null;
    }
}
