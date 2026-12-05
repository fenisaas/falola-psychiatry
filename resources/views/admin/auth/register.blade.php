@extends('admin.auth.layout')

@section('title', 'Administrator setup')

@section('content')
    @if ($authorizedEmail === null)
        <p class="mb-4 text-sm leading-6 text-admin-muted">Enter the private setup token to start the one-time registration for the practice’s first Owner.</p>
        <form method="POST" action="{{ route('admin.register.verify') }}" class="grid gap-4">
            @csrf
            <x-admin.field name="setup_token" label="Setup token" type="password" autocomplete="off" autocapitalize="none" spellcheck="false" maxlength="64" required />
            <x-admin.button type="submit" class="min-h-11">Verify setup token</x-admin.button>
        </form>
    @else
        <p class="mb-4 text-sm leading-6 text-admin-muted">Your setup token is verified. Create your account using the authorized email address below.</p>
        <form method="POST" action="{{ route('admin.register.store') }}" class="grid gap-4">
            @csrf
            <x-admin.field name="name" label="Full name" autocomplete="name" maxlength="120" required />
            <x-admin.field name="authorized_email" label="Authorized email address" type="email" :value="$authorizedEmail" readonly disabled />
            <x-admin.field name="password" label="Password" type="password" hint="Use at least 15 characters." minlength="15" autocomplete="new-password" required />
            <x-admin.field name="password_confirmation" label="Confirm password" type="password" autocomplete="new-password" required />
            <x-admin.button type="submit" class="min-h-11">Create administrator account</x-admin.button>
        </form>
    @endif
@endsection

@section('footer')
    <a href="{{ route('admin.login') }}" class="text-sm font-semibold text-admin-forest hover:underline">Back to sign in</a>
@endsection
