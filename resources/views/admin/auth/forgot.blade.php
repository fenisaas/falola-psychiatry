@extends('admin.auth.layout')

@section('title', 'Reset your password')

@section('content')
    @if ($enabled)
        <p class="mb-4 text-sm leading-6 text-admin-muted">Enter your administrator email address to request a password reset link.</p>
        <form class="grid gap-4" method="POST" action="{{ route('admin.password.email') }}">
            @csrf
            <x-admin.field name="email" label="Email address" type="email" autocomplete="username" maxlength="254" required />
            <x-admin.button type="submit" class="min-h-11">Send reset link</x-admin.button>
        </form>
    @else
        <x-admin.alert>Email password reset is unavailable. Contact your website administrator for help restoring access.</x-admin.alert>
    @endif
@endsection

@section('footer')
    <a href="{{ route('admin.login') }}" class="text-sm font-semibold text-admin-forest hover:underline">Back to sign in</a>
@endsection
