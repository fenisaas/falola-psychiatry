<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Administrator;
use App\Notifications\AdministratorPasswordReset;
use App\Support\AdministratorAccounts;
use App\Support\AdminPassword;
use App\Support\AdminResetDelivery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class PasswordResetController extends Controller
{
    public function create(AdminResetDelivery $delivery): View
    {
        return view('admin.auth.forgot', ['enabled' => $delivery->available()]);
    }

    public function store(Request $request, AdminResetDelivery $delivery): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:254']]);

        if (! $delivery->available()) {
            return redirect()->route('admin.password.request');
        }

        try {
            Password::broker('administrators')->sendResetLink(
                ['email' => Str::lower($data['email']), 'active' => true],
                function (Administrator $administrator, #[\SensitiveParameter] string $token): void {
                    try {
                        $administrator->notify(new AdministratorPasswordReset($token));
                    } catch (TransportExceptionInterface $exception) {
                        Password::broker('administrators')->deleteToken($administrator);

                        throw $exception;
                    }
                },
            );
        } catch (TransportExceptionInterface) {
            logger()->warning('Administrator password reset email could not be delivered.');
        }

        return redirect()->route('admin.password.request')
            ->with('status', 'If an active account matches that email address, a reset link will be sent.');
    }

    public function edit(Request $request, string $token): View
    {
        return view('admin.auth.reset', [
            'token' => $token,
            'email' => $request->query('email'),
        ]);
    }

    public function update(Request $request, AdministratorAccounts $accounts): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'max:128'],
            'email' => ['required', 'email', 'max:254'],
            'password' => [...AdminPassword::rules(), 'confirmed'],
        ]);

        $status = $accounts->synchronized(fn (): string => Password::broker('administrators')->reset(
            [
                'email' => Str::lower($data['email']),
                'password' => $data['password'],
                'token' => $data['token'],
                'active' => true,
            ],
            fn (Administrator $administrator, #[\SensitiveParameter] string $password) => $accounts->updatePassword(
                $administrator,
                $password,
                'Reset password',
            ),
        ));

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => 'This password reset link is invalid or has expired.']);
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')->with('status', 'Password reset. Sign in with your new password.');
    }
}
