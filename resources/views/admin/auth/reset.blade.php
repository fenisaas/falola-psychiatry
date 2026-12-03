@extends('admin.auth.layout')

@section('title', 'Choose a new password')

@section('content')
    <form method="POST" action="{{ route('admin.password.update') }}" class="grid gap-4">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <x-admin.field name="email" label="Email address" type="email" :value="$email" maxlength="254" autocomplete="username" required />
        <x-admin.field name="password" label="New password" type="password" hint="Use at least 15 characters." minlength="15" autocomplete="new-password" required />
        <x-admin.field name="password_confirmation" label="Confirm new password" type="password" autocomplete="new-password" required />
        <x-admin.button type="submit" class="min-h-11">Reset password</x-admin.button>
    </form>
@endsection

@section('footer')
    <a href="{{ route('admin.login') }}" class="text-sm font-semibold text-admin-forest hover:underline">Back to sign in</a>
@endsection
