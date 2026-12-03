@extends('admin.auth.layout')

@section('title', 'Verify your sign in')

@section('content')
    <p class="mb-4 text-sm leading-6 text-admin-muted">Enter the six-digit code from your authenticator app or one of your saved recovery codes.</p>
    <form method="POST" action="{{ route('admin.challenge.verify') }}" class="grid gap-4">
        @csrf
        <x-admin.field name="code" label="Authenticator or recovery code" autocomplete="one-time-code" autocapitalize="off" spellcheck="false" maxlength="30" required />
        <x-admin.button type="submit" class="min-h-11">Verify sign in</x-admin.button>
    </form>
@endsection

@section('footer')
    <a href="{{ route('admin.login') }}" class="text-sm font-semibold text-admin-forest hover:underline">Back to sign in</a>
@endsection
