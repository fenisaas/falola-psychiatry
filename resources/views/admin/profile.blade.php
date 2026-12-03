@extends('admin.layout')

@section('title', 'Administrator Profile')

@section('content')
    <x-admin.breadcrumbs :items="[['label' => 'Profile']]" />
    <x-admin.page-heading title="Administrator Profile" description="Manage your website administrator account and sign-in security." />

    <div class="grid max-w-5xl items-start gap-5 lg:grid-cols-2">
        @unless ($administrator->must_change_password)
            <x-admin.card title="Profile details">
                <dl class="mb-5 grid gap-2 text-sm text-admin-muted">
                    <div>
                        <dt class="font-bold text-admin-ink">Email address</dt>
                        <dd class="break-all">{{ $administrator->email }}</dd>
                    </div>
                    <div>
                        <dt class="font-bold text-admin-ink">Role</dt>
                        <dd>{{ $administrator->role->label() }}</dd>
                    </div>
                </dl>
                <form method="POST" action="{{ route('admin.profile.update') }}" class="grid gap-4">
                    @csrf
                    @method('PATCH')
                    <x-admin.field name="name" label="Display name" :value="$administrator->name" maxlength="120" autocomplete="name" required />
                    <div><x-admin.button type="submit">Save profile</x-admin.button></div>
                </form>
            </x-admin.card>
        @endunless

        <x-admin.card title="Change password" id="account-security">
            @if ($administrator->must_change_password)
                <x-admin.alert class="mb-4">Set a new password to activate your account.</x-admin.alert>
            @endif
            <form method="POST" action="{{ route('admin.profile.password') }}" class="grid gap-4">
                @csrf
                @method('PUT')
                <x-admin.field name="current_password" label="Current password" type="password" autocomplete="current-password" required />
                <x-admin.field name="password" label="New password" type="password" hint="Use at least 15 characters." minlength="15" autocomplete="new-password" required />
                <x-admin.field name="password_confirmation" label="Confirm new password" type="password" autocomplete="new-password" required />
                <div><x-admin.button type="submit">Change password</x-admin.button></div>
            </form>
        </x-admin.card>

        @unless ($administrator->must_change_password)
            <x-admin.card title="Two-factor authentication">
                <x-slot:action>
                    <x-admin.status :tone="$administrator->two_factor_secret !== null ? 'success' : 'pending'">
                        {{ $administrator->two_factor_secret !== null ? 'Enabled' : 'Off' }}
                    </x-admin.status>
                </x-slot:action>

                @if ($administrator->two_factor_secret !== null)
                    <p class="mb-4 text-sm leading-6 text-admin-muted">An authenticator or recovery code is required after your password. You have {{ count($administrator->two_factor_recovery_codes ?? []) }} unused recovery codes.</p>
                    <form id="disable-two-factor" method="POST" action="{{ route('admin.two-factor.destroy') }}" class="mb-4 grid gap-4">
                        @csrf
                        @method('DELETE')
                        <x-admin.field name="current_password" id="disable-current-password" label="Current password" type="password" bag="security" autocomplete="current-password" required />
                        <x-admin.field name="code" label="Authenticator or recovery code" bag="security" maxlength="30" autocomplete="one-time-code" required />
                    </form>
                    <x-admin.confirmation id="confirm-disable-two-factor" title="Disable two-factor authentication?" label="Disable two-factor authentication" form="disable-two-factor">
                        Your account will sign in with a password only. Any remaining recovery codes will expire.
                    </x-admin.confirmation>
                @else
                    <p class="mb-4 text-sm leading-6 text-admin-muted">Add a code from an authenticator app to protect your account when you sign in.</p>
                    <form method="POST" action="{{ route('admin.two-factor.start') }}" class="grid gap-4">
                        @csrf
                        <x-admin.field name="current_password" id="setup-current-password" label="Current password" type="password" bag="security" autocomplete="current-password" required />
                        <div><x-admin.button type="submit" variant="outline">Set up two-factor authentication</x-admin.button></div>
                    </form>
                @endif
            </x-admin.card>
        @endunless
    </div>
@endsection
