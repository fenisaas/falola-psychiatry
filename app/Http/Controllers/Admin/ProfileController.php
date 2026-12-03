<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivity;
use App\Models\Administrator;
use App\Support\AdministratorAccounts;
use App\Support\AdminPassword;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        return view('admin.profile', ['administrator' => $request->user('admin')]);
    }

    public function update(Request $request, AdministratorAccounts $accounts): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:120']]);
        $administrator = $request->user('admin');

        $accounts->synchronized(function () use ($administrator, $data): void {
            $administrator->name = $data['name'];

            if ($administrator->isDirty('name')) {
                $administrator->save();
                AdminActivity::record('Updated profile name', 'Administrator Profile', $administrator);
            }
        });

        return redirect()->route('admin.profile')->with('status', 'Profile saved.');
    }

    public function password(Request $request, AdministratorAccounts $accounts): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string', 'max:72', 'current_password:admin'],
            'password' => [...AdminPassword::rules(), 'confirmed', 'different:current_password'],
        ]);

        $administrator = $request->user('admin');

        $accounts->synchronized(function () use ($administrator, $data, $accounts): void {
            $current = Administrator::query()->findOrFail($administrator->getKey());

            if (! $current->active || $current->session_version !== $administrator->session_version || ! Hash::check($data['current_password'], $current->password)) {
                throw ValidationException::withMessages(['current_password' => 'Enter your current password.']);
            }

            $administrator->refresh();
            $accounts->updatePassword($administrator, $data['password'], 'Changed password');
            Password::broker('administrators')->deleteToken($administrator);
        });

        $request->session()->forget('admin.two_factor_setup');
        $request->session()->regenerate(true);
        $request->session()->put('admin.session_version', $administrator->session_version);

        return redirect()->route('admin.profile')->with('status', 'Password changed. Other admin sessions have been signed out.');
    }
}
